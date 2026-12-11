<?php

namespace App\Services;

use App\Models\Harvest;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiAgronomyService
{
    public function __construct(
        public TransactionService $transactionService,
    ) {}

    /**
     * Gather a concise, tenant-scoped farm snapshot for the authenticated user.
     *
     * @return array{
     *     lands_count: int,
     *     pending_schedules: int,
     *     overdue_schedules: int,
     *     harvests_count: int,
     *     total_income: float,
     *     total_expense: float,
     *     net_profit: float,
     *     focus_land: array{id: int, name: string, area: string, location: string}|null,
     *     lands_summary: list<string>,
     *     schedules_summary: list<string>,
     *     harvests_summary: list<string>
     * }
     */
    public function buildFarmSnapshot(User $user, ?Land $focusLand = null): array
    {
        if ($focusLand !== null && ! $user->isAdmin() && $focusLand->user_id !== $user->id) {
            $focusLand = null;
        }

        $landsQuery = Land::query()->where('user_id', $user->id);
        $landsCount = (clone $landsQuery)->count();
        $lands = (clone $landsQuery)->orderBy('name')->take(8)->get();

        $schedulesBase = Schedule::query()
            ->where('user_id', $user->id)
            ->when($focusLand !== null, fn ($q) => $q->where('land_id', $focusLand->id));

        $todayDate = today()->format('Y-m-d');
        $scheduleStats = (clone $schedulesBase)
            ->selectRaw(
                "SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'pending' AND DATE(scheduled_date) < ? THEN 1 ELSE 0 END) as overdue_count",
                [$todayDate]
            )
            ->first();

        $upcomingSchedules = (clone $schedulesBase)
            ->with(['crop:id,name', 'land:id,name'])
            ->where('status', 'pending')
            ->orderBy('scheduled_date', 'asc')
            ->take(6)
            ->get();

        $harvestsBase = Harvest::query()
            ->where('user_id', $user->id)
            ->when($focusLand !== null, fn ($q) => $q->where('land_id', $focusLand->id));

        $harvestsCount = (clone $harvestsBase)->count();
        $recentHarvests = (clone $harvestsBase)
            ->with(['crop:id,name', 'land:id,name'])
            ->latest('harvest_date')
            ->take(5)
            ->get();

        $cashSummary = $this->transactionService->summarize($user);

        return [
            'lands_count' => $landsCount,
            'pending_schedules' => (int) ($scheduleStats->pending_count ?? 0),
            'overdue_schedules' => (int) ($scheduleStats->overdue_count ?? 0),
            'harvests_count' => $harvestsCount,
            'total_income' => (float) $cashSummary['totalIncome'],
            'total_expense' => (float) $cashSummary['totalExpense'],
            'net_profit' => (float) $cashSummary['netProfit'],
            'focus_land' => $focusLand !== null ? [
                'id' => $focusLand->id,
                'name' => $focusLand->name,
                'area' => (string) ($focusLand->formatted_area_size ?? $focusLand->area_size),
                'location' => (string) ($focusLand->location ?: 'Tidak diisi'),
            ] : null,
            'lands_summary' => $lands->map(
                fn (Land $land): string => sprintf(
                    '%s (%s, lokasi: %s)',
                    $land->name,
                    (string) ($land->formatted_area_size ?? $land->area_size),
                    (string) ($land->location ?: '-')
                )
            )->all(),
            'schedules_summary' => $upcomingSchedules->map(
                fn (Schedule $schedule): string => sprintf(
                    '%s | Lahan: %s | Tanaman: %s | Tanggal: %s%s',
                    $schedule->activity_name,
                    $schedule->land?->name ?? '-',
                    $schedule->crop?->name ?? '-',
                    $schedule->scheduled_date?->format('Y-m-d') ?? '-',
                    ($schedule->scheduled_date && $schedule->scheduled_date->isBefore(today())) ? ' [TERLAMBAT]' : ''
                )
            )->all(),
            'harvests_summary' => $recentHarvests->map(
                fn (Harvest $harvest): string => sprintf(
                    '%s di %s (%s): %s kg, pendapatan Rp %s',
                    $harvest->crop?->name ?? 'Komoditas',
                    $harvest->land?->name ?? '-',
                    $harvest->harvest_date?->format('Y-m-d') ?? '-',
                    number_format((float) $harvest->actual_yield_kg, 1, ',', '.'),
                    number_format((float) $harvest->total_revenue, 0, ',', '.')
                )
            )->all(),
        ];
    }

    /**
     * Request context-aware agronomy advice from Google Gemini, with graceful fallback.
     *
     * @param  list<array{role: string, text: string}>  $history
     * @return array{ok: bool, reply: string, source: 'gemini'|'fallback', notice: ?string}
     */
    public function advise(User $user, string $question, ?Land $focusLand = null, array $history = []): array
    {
        $snapshot = $this->buildFarmSnapshot($user, $focusLand);
        $apiKey = (string) config('services.gemini.api_key', '');
        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = max(5, (int) config('services.gemini.timeout', 20));

        if ($apiKey === '') {
            return [
                'ok' => true,
                'reply' => $this->buildFallbackAdvice($snapshot, $question),
                'source' => 'fallback',
                'notice' => 'Mode rekomendasi lokal aktif karena GEMINI_API_KEY belum dikonfigurasi.',
            ];
        }

        $endpoint = sprintf('%s/models/%s:generateContent', $baseUrl, $model);
        $contents = $this->buildGeminiContents($snapshot, $question, $history);

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout($timeout)
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $this->systemInstruction()],
                        ],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 700,
                    ],
                ]);

            if ($response->successful()) {
                $text = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));

                if ($text !== '') {
                    return [
                        'ok' => true,
                        'reply' => $text,
                        'source' => 'gemini',
                        'notice' => null,
                    ];
                }
            }

            Log::warning('Gemini AI agronomy request returned non-success response.', [
                'status' => $response->status(),
                'model' => $model,
                'user_id' => $user->id,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('Gemini AI agronomy connection failed.', [
                'model' => $model,
                'user_id' => $user->id,
                'message' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Gemini AI agronomy unexpected error.', [
                'model' => $model,
                'user_id' => $user->id,
                'message' => $exception->getMessage(),
            ]);
        }

        return [
            'ok' => true,
            'reply' => $this->buildFallbackAdvice($snapshot, $question),
            'source' => 'fallback',
            'notice' => 'Layanan Gemini sedang sibuk atau tidak dapat dijangkau. Menampilkan analisis rekomendasi otomatis dari data kebun Anda.',
        ];
    }

    /**
     * System instruction constraining Gemini to practical Indonesian agronomy advice.
     */
    private function systemInstruction(): string
    {
        return implode("\n", [
            'Kamu adalah Agrismart AI, konsultan agronomi dan manajemen pertanian digital untuk petani Indonesia.',
            'Jawab selalu dalam Bahasa Indonesia yang ramah, ringkas, terstruktur (gunakan poin bernomor atau bullet singkat), dan langsung bisa dipraktikkan di lapangan.',
            'Gunakan data kebun aktual pengguna yang diberikan pada konteks agar rekomendasi spesifik sesuai kondisi lahan, jadwal terlambat, hasil panen, dan arus kas mereka.',
            'Jangan mengarang data angka yang tidak ada di konteks. Jika suatu data masih kosong (misalnya belum ada panen atau transaksi), beri saran langkah awal yang praktis.',
            'Batasi jawaban maksimal sekitar 200-280 kata agar mudah dibaca petani di layar ponsel.',
        ]);
    }

    /**
     * Build Gemini conversation contents with recent history and live farm context.
     *
     * @param  array<string, mixed>  $snapshot
     * @param  list<array{role: string, text: string}>  $history
     * @return list<array{role: string, parts: list<array{text: string}>}>
     */
    private function buildGeminiContents(array $snapshot, string $question, array $history): array
    {
        $contents = [];

        foreach (array_slice($history, -4) as $entry) {
            $role = ($entry['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
            $text = trim((string) ($entry['text'] ?? ''));

            if ($text !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => mb_substr($text, 0, 800)]],
                ];
            }
        }

        $contextBlock = $this->formatSnapshotForPrompt($snapshot);
        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => "DATA KEBUN AKTUAL PENGGUNA:\n{$contextBlock}\n\nPERMINTAAN PETANI:\n{$question}"],
            ],
        ];

        return $contents;
    }

    /**
     * Format farm snapshot into compact text for the LLM prompt.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function formatSnapshotForPrompt(array $snapshot): string
    {
        $lines = [
            sprintf('- Total Lahan: %d plot', $snapshot['lands_count']),
            sprintf('- Jadwal Menunggu: %d (Terlambat/Overdue: %d)', $snapshot['pending_schedules'], $snapshot['overdue_schedules']),
            sprintf('- Total Catatan Panen: %d', $snapshot['harvests_count']),
            sprintf(
                '- Arus Kas: Pemasukan Rp %s | Pengeluaran Rp %s | Saldo Bersih Rp %s',
                number_format((float) $snapshot['total_income'], 0, ',', '.'),
                number_format((float) $snapshot['total_expense'], 0, ',', '.'),
                number_format((float) $snapshot['net_profit'], 0, ',', '.')
            ),
        ];

        if ($snapshot['focus_land'] !== null) {
            $focus = $snapshot['focus_land'];
            $lines[] = sprintf('- Fokus Lahan Dipilih: %s (Luas: %s, Lokasi: %s)', $focus['name'], $focus['area'], $focus['location']);
        }

        if ($snapshot['lands_summary'] !== []) {
            $lines[] = '- Daftar Lahan: '.implode('; ', $snapshot['lands_summary']);
        }

        if ($snapshot['schedules_summary'] !== []) {
            $lines[] = '- Agenda Perawatan Terdekat: '.implode('; ', $snapshot['schedules_summary']);
        }

        if ($snapshot['harvests_summary'] !== []) {
            $lines[] = '- Riwayat Panen Terbaru: '.implode('; ', $snapshot['harvests_summary']);
        }

        return implode("\n", $lines);
    }

    /**
     * Rule-based local fallback recommendation using real database metrics.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function buildFallbackAdvice(array $snapshot, string $question): string
    {
        $tips = [];

        if ($snapshot['focus_land'] !== null) {
            $focus = $snapshot['focus_land'];
            $tips[] = sprintf(
                '1. Fokus Lahan "%s" (%s, %s): pastikan jadwal penyiraman dan pemupukan berkala tercatat agar pertumbuhan seragam.',
                $focus['name'],
                $focus['area'],
                $focus['location']
            );
        } elseif ($snapshot['lands_count'] === 0) {
            $tips[] = '1. Daftarkan Petak Lahan Pertama: tambahkan minimal satu lahan di menu Lahan & QR Saya agar sistem dapat menghasilkan QR Code dan rekomendasi budidaya spesifik.';
        } else {
            $tips[] = sprintf(
                '1. Monitoring %d Lahan Aktif: lakukan pengecekan lapangan rutin dan manfaatkan scan QR Code lahan untuk mempercepat pencatatan.',
                $snapshot['lands_count']
            );
        }

        if ($snapshot['overdue_schedules'] > 0) {
            $tips[] = sprintf(
                '2. Prioritas Mendesak: ada %d jadwal perawatan yang sudah terlambat (overdue). Segera selesaikan atau jadwalkan ulang agar hasil panen tidak terdampak.',
                $snapshot['overdue_schedules']
            );
        } elseif ($snapshot['pending_schedules'] > 0) {
            $tips[] = sprintf(
                '2. Agenda Berjalan: terdapat %d jadwal perawatan mendatang. Siapkan kebutuhan pupuk dan bibit H-1 menggunakan Kalkulator Tani Presisi.',
                $snapshot['pending_schedules']
            );
        } else {
            $tips[] = '2. Jadwal Budidaya: belum ada agenda tertunda. Gunakan fitur Generator Jadwal Cerdas di menu Jadwal Tanam untuk menyusun timeline musim tanam berikutnya.';
        }

        if ($snapshot['net_profit'] < 0) {
            $tips[] = sprintf(
                '3. Evaluasi Arus Kas: saldo kas bersih saat ini minus Rp %s. Tinjau pos pengeluaran terbesar di menu Keuangan Kas dan bandingkan dosis pupuk dengan Kalkulator Tani untuk efisiensi biaya.',
                number_format(abs((float) $snapshot['net_profit']), 0, ',', '.')
            );
        } else {
            $tips[] = sprintf(
                '3. Pengelolaan Keuangan & Panen: saldo kas bersih Rp %s (%d catatan panen). Catat setiap hasil panen aktual dan biaya operasional agar margin keuntungan tiap siklus terlihat akurat.',
                number_format((float) $snapshot['net_profit'], 0, ',', '.'),
                $snapshot['harvests_count']
            );
        }

        return "Ringkasan Rekomendasi Kebun Agrismart (berdasarkan pertanyaan: \"{$question}\"):\n\n".implode("\n\n", $tips);
    }
}
