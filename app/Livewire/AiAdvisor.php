<?php

namespace App\Livewire;

use App\Models\Land;
use App\Models\User;
use App\Services\AiAgronomyService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class AiAdvisor extends Component
{
    /**
     * Optional selected land ID to focus AI recommendations on a single plot.
     */
    public ?int $selectedLandId = null;

    /**
     * Farmer's custom agronomy question.
     */
    public string $question = '';

    /**
     * Conversation entries for the current session.
     *
     * @var list<array{role: string, text: string, source: ?string, time: string}>
     */
    public array $messages = [];

    /**
     * Optional status notice (e.g., rate limit or local fallback mode).
     */
    public ?string $statusNotice = null;

    /**
     * Quick-action preset prompts tailored to Indonesian farmers.
     *
     * @var array<string, array{label: string, prompt: string}>
     */
    public const PRESETS = [
        'analyze_farm' => [
            'label' => 'Analisis Kebun Saya',
            'prompt' => 'Berikan analisis menyeluruh kondisi kebun saya saat ini berdasarkan data lahan, jadwal perawatan, hasil panen, dan arus kas. Susun 3 prioritas tindakan paling penting minggu ini.',
        ],
        'schedule_priority' => [
            'label' => 'Prioritas Perawatan Minggu Ini',
            'prompt' => 'Berdasarkan jadwal perawatan dan lahan saya, kegiatan perawatan apa yang paling mendesak dilakukan minggu ini agar tanaman tumbuh optimal?',
        ],
        'cost_efficiency' => [
            'label' => 'Tips Hemat Biaya & Pupuk',
            'prompt' => 'Berikan rekomendasi praktis untuk mengefisienkan biaya operasional, dosis pupuk, dan meningkatkan saldo kas bersih pertanian saya.',
        ],
        'yield_boost' => [
            'label' => 'Strategi Tingkatkan Panen',
            'prompt' => 'Apa langkah agronomi terbaik untuk meningkatkan bobot panen dan mencegah serangan hama pada lahan pertanian saya?',
        ],
    ];

    /**
     * Initialize component and honor optional ?land_id= query parameter safely.
     */
    public function mount(): void
    {
        $requestedLandId = request()->query('land_id');

        if ($requestedLandId !== null && is_numeric($requestedLandId)) {
            $land = $this->resolveAccessibleLand((int) $requestedLandId);
            $this->selectedLandId = $land?->id;
        }
    }

    /**
     * Run a one-click comprehensive analysis of the farmer's real database snapshot.
     */
    public function analyzeFarm(AiAgronomyService $aiService): void
    {
        $this->executePrompt(self::PRESETS['analyze_farm']['prompt'], $aiService);
    }

    /**
     * Run a predefined agronomy prompt preset.
     */
    public function askPreset(string $presetKey, AiAgronomyService $aiService): void
    {
        if (! isset(self::PRESETS[$presetKey])) {
            return;
        }

        $this->executePrompt(self::PRESETS[$presetKey]['prompt'], $aiService);
    }

    /**
     * Submit the farmer's custom question to the AI agronomy consultant.
     */
    public function sendMessage(AiAgronomyService $aiService): void
    {
        $validated = $this->validate([
            'question' => ['required', 'string', 'min:5', 'max:600'],
        ], [
            'question.required' => 'Tuliskan pertanyaan agronomi Anda terlebih dahulu.',
            'question.min' => 'Pertanyaan minimal 5 karakter agar AI dapat memberi saran yang tepat.',
            'question.max' => 'Pertanyaan maksimal 600 karakter.',
        ]);

        $prompt = trim($validated['question']);
        $this->question = '';

        $this->executePrompt($prompt, $aiService);
    }

    /**
     * Clear the current chat conversation.
     */
    public function clearHistory(): void
    {
        $this->messages = [];
        $this->statusNotice = null;
        $this->resetValidation();
    }

    /**
     * Execute a rate-limited, tenant-scoped prompt against AiAgronomyService.
     */
    private function executePrompt(string $prompt, AiAgronomyService $aiService): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return;
        }

        $rateLimitKey = 'ai-advisor:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 15)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->statusNotice = "Terlalu banyak permintaan konsultasi AI. Silakan coba lagi dalam {$seconds} detik.";

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);
        $this->statusNotice = null;

        $focusLand = $this->selectedLandId !== null
            ? $this->resolveAccessibleLand($this->selectedLandId)
            : null;

        if ($this->selectedLandId !== null && $focusLand === null) {
            $this->selectedLandId = null;
        }

        $historyForApi = array_map(
            fn (array $item): array => [
                'role' => $item['role'],
                'text' => $item['text'],
            ],
            $this->messages
        );

        $this->messages[] = [
            'role' => 'user',
            'text' => $prompt,
            'source' => null,
            'time' => now()->format('H:i'),
        ];

        $result = $aiService->advise($user, $prompt, $focusLand, $historyForApi);

        $this->messages[] = [
            'role' => 'assistant',
            'text' => $result['reply'],
            'source' => $result['source'],
            'time' => now()->format('H:i'),
        ];

        $this->statusNotice = $result['notice'];
    }

    /**
     * Resolve a land record only if owned by the authenticated user (or admin).
     */
    private function resolveAccessibleLand(int $landId): ?Land
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        return $user->isAdmin()
            ? Land::query()->find($landId)
            : Land::query()->where('user_id', $user->id)->find($landId);
    }

    public function render(AiAgronomyService $aiService): View
    {
        /** @var User $user */
        $user = Auth::user();

        $userLands = Land::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        $focusLand = $this->selectedLandId !== null
            ? $this->resolveAccessibleLand($this->selectedLandId)
            : null;

        $snapshot = $aiService->buildFarmSnapshot($user, $focusLand);

        return view('livewire.ai-advisor', [
            'userLands' => $userLands,
            'snapshot' => $snapshot,
            'presets' => self::PRESETS,
        ]);
    }
}
