<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-2 border-b border-gray-200">
            <div>
                <h2 class="font-bold text-2xl text-emerald-900 leading-tight flex items-center gap-2">
                    <span aria-hidden="true">🤖</span>
                    <span>{{ __('Konsultan AI Agronomi Agrismart') }}</span>
                </h2>
                <p class="text-sm text-gray-600 mt-1">
                    Rekomendasi budidaya cerdas berbasis data lahan, jadwal perawatan, panen, dan arus kas Anda secara real-time.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    wire:click="analyzeFarm"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-sm transition"
                >
                    <span aria-hidden="true" class="me-1.5">✨</span>
                    <span wire:loading.remove wire:target="analyzeFarm">Analisis Kebun Saya</span>
                    <span wire:loading wire:target="analyzeFarm">Menganalisis...</span>
                </button>
                @if (count($messages) > 0)
                    <button
                        type="button"
                        wire:click="clearHistory"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center px-3.5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs sm:text-sm rounded-xl transition"
                    >
                        Reset Chat
                    </button>
                @endif
            </div>
        </div>

        <!-- Ringkasan Konteks Data Kebun yang Dibaca AI -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Lahan Terdaftar</p>
                <p class="text-2xl font-extrabold text-emerald-900 mt-1">{{ $snapshot['lands_count'] }} <span class="text-sm font-semibold text-gray-500">Plot</span></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Agenda Perawatan</p>
                <p class="text-2xl font-extrabold {{ $snapshot['overdue_schedules'] > 0 ? 'text-rose-600' : 'text-amber-700' }} mt-1">
                    {{ $snapshot['pending_schedules'] }}
                    <span class="text-xs font-semibold text-gray-500">({{ $snapshot['overdue_schedules'] }} terlambat)</span>
                </p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Catatan Panen</p>
                <p class="text-2xl font-extrabold text-indigo-900 mt-1">{{ $snapshot['harvests_count'] }} <span class="text-sm font-semibold text-gray-500">Siklus</span></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Saldo Kas Bersih</p>
                <p class="text-xl sm:text-2xl font-extrabold {{ $snapshot['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }} mt-1 truncate">
                    Rp {{ number_format($snapshot['net_profit'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- Notice Banner (Fallback / Rate Limit) -->
        @if ($statusNotice)
            <div role="status" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm flex items-start gap-2.5">
                <span aria-hidden="true" class="text-base leading-none mt-0.5">ℹ️</span>
                <span>{{ $statusNotice }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Panel Kiri: Fokus Lahan & Pintasan Pertanyaan -->
            <div class="space-y-5">
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-sm text-emerald-950">Fokus Konteks Lahan</h3>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                            Context-Aware AI
                        </span>
                    </div>

                    <div>
                        <label for="selectedLandId" class="block text-xs font-semibold text-gray-600 mb-1.5">
                            Pilih cakupan analisis AI
                        </label>
                        <select
                            id="selectedLandId"
                            wire:model.live="selectedLandId"
                            class="w-full rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm shadow-sm"
                        >
                            <option value="">Semua Lahan Saya ({{ $userLands->count() }} plot)</option>
                            @foreach ($userLands as $land)
                                <option value="{{ $land->id }}">
                                    {{ $land->name }} — {{ $land->formatted_area_size }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-500 mt-1.5">
                            AI otomatis menyertakan data lahan, jadwal, panen, dan arus kas Anda agar saran lebih tepat sasaran.
                        </p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
                    <h3 class="font-bold text-sm text-emerald-950">Pintasan Rekomendasi Cepat</h3>
                    <div class="space-y-2">
                        @foreach ($presets as $key => $preset)
                            <button
                                type="button"
                                wire:click="askPreset('{{ $key }}')"
                                wire:loading.attr="disabled"
                                class="w-full text-left px-3.5 py-2.5 rounded-xl border border-emerald-100 bg-emerald-50/60 hover:bg-emerald-100/80 text-emerald-900 text-xs sm:text-sm font-semibold transition flex items-center justify-between gap-2 disabled:opacity-60"
                            >
                                <span>{{ $preset['label'] }}</span>
                                <span aria-hidden="true" class="text-emerald-600">→</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Panel Kanan: Area Percakapan & Input Pertanyaan -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm flex flex-col overflow-hidden min-h-[480px]">
                <div class="px-5 py-3.5 border-b border-gray-100 bg-emerald-50/40 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-sm font-bold text-emerald-950">Asisten Agrismart AI</span>
                        @if ($snapshot['focus_land'])
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                                Fokus: {{ $snapshot['focus_land']['name'] }}
                            </span>
                        @endif
                    </div>
                    <div wire:loading class="text-xs font-semibold text-emerald-700 flex items-center gap-1.5">
                        <svg class="animate-spin h-3.5 w-3.5 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Menyusun rekomendasi...
                    </div>
                </div>

                <!-- Daftar Pesan -->
                <div class="flex-1 p-5 space-y-4 overflow-y-auto max-h-[460px] bg-gray-50/40">
                    @forelse ($messages as $index => $message)
                        @if ($message['role'] === 'user')
                            <div wire:key="msg-{{ $index }}" class="flex justify-end">
                                <div class="max-w-[85%] rounded-2xl rounded-tr-sm bg-emerald-700 text-white px-4 py-3 shadow-sm">
                                    <p class="text-sm leading-relaxed whitespace-pre-line">{{ $message['text'] }}</p>
                                    <p class="text-[10px] text-emerald-200 mt-1.5 text-right">Anda • {{ $message['time'] }}</p>
                                </div>
                            </div>
                        @else
                            <div wire:key="msg-{{ $index }}" class="flex justify-start">
                                <div class="max-w-[92%] rounded-2xl rounded-tl-sm bg-white border border-gray-200 text-gray-800 px-4 py-3.5 shadow-sm">
                                    <div class="flex items-center justify-between gap-2 mb-2 pb-1.5 border-b border-gray-100">
                                        <span class="text-xs font-bold text-emerald-900">🤖 Agrismart AI</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ ($message['source'] ?? '') === 'gemini' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ ($message['source'] ?? '') === 'gemini' ? 'Google Gemini' : 'Analisis Lokal' }} • {{ $message['time'] }}
                                        </span>
                                    </div>
                                    <div class="text-sm leading-relaxed space-y-1.5 whitespace-pre-line">{{ $message['text'] }}</div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="h-full flex flex-col items-center justify-center text-center py-10 px-4">
                            <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl mb-3">
                                🌱
                            </div>
                            <h4 class="font-bold text-base text-gray-900">Siap Membantu Kebun Anda</h4>
                            <p class="text-xs sm:text-sm text-gray-500 max-w-md mt-1">
                                Klik <strong>"Analisis Kebun Saya"</strong> di atas untuk evaluasi otomatis dari data lahan, jadwal, dan kas Anda, atau ketik pertanyaan agronomi di bawah ini.
                            </p>
                        </div>
                    @endforelse
                </div>

                <!-- Form Input Pertanyaan -->
                <form wire:submit="sendMessage" class="p-4 border-t border-gray-100 bg-white space-y-2">
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <div class="flex-1">
                            <label for="ai-question" class="sr-only">Pertanyaan untuk Konsultan AI Agrismart</label>
                            <input
                                id="ai-question"
                                type="text"
                                wire:model="question"
                                maxlength="600"
                                placeholder="Contoh: Jadwal pemupukan terbaik untuk lahan saya minggu ini apa?"
                                class="w-full rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm shadow-sm"
                            >
                        </div>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 text-white font-semibold text-sm rounded-xl shadow-sm transition shrink-0"
                        >
                            <span wire:loading.remove wire:target="sendMessage">Kirim</span>
                            <span wire:loading wire:target="sendMessage">Mengirim...</span>
                        </button>
                    </div>
                    @error('question')
                        <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </form>
            </div>
        </div>
    </div>
</div>
