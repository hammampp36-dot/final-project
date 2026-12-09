<x-app-layout>
    <x-slot name="header">
        <div class="flex items-start sm:items-center gap-3">
            <a href="{{ route('lands.index') }}" aria-label="Kembali ke Daftar Lahan" class="p-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <h2 class="font-bold text-xl sm:text-2xl text-emerald-900 leading-tight break-words">
                    <span aria-hidden="true">📷</span> Scan QR Kamera &amp; Cari Lahan
                </h2>
                <p class="text-sm text-gray-600 mt-0.5">Pindai QR Code fisik lahan menggunakan kamera atau cari manual berdasarkan tautan QR, nama lahan, maupun ID.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Pemindai Kamera QR (html5-qrcode dengan fallback manual) -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Pemindai QR Code Kamera</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Arahkan kamera ke kartu QR lahan untuk membuka detail lahan secara otomatis.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                id="qr-start-btn"
                                class="w-full sm:w-auto justify-center px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs rounded-xl transition inline-flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Aktifkan Kamera QR
                        </button>
                        <button type="button"
                                id="qr-stop-btn"
                                class="hidden w-full sm:w-auto justify-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-xl transition inline-flex items-center gap-2">
                            Hentikan Kamera
                        </button>
                    </div>
                </div>

                <div id="qr-reader" class="hidden mt-4 max-w-sm mx-auto rounded-xl overflow-hidden border border-emerald-200"></div>
                <div id="qr-camera-status" class="hidden"></div>
            </div>

            <!-- Pencarian Manual Lahan -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <form id="qr-search-form" action="{{ route('lands.scan') }}" method="GET" class="space-y-4">
                    <div>
                        <label for="code" class="block text-sm font-semibold text-gray-800 mb-1">
                            Pencarian Manual (Kode / URL QR, Nama Lahan, atau ID)
                        </label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text"
                                   id="code"
                                   name="code"
                                   value="{{ $searchCode }}"
                                   placeholder="Contoh: Blok A, URL QR lahan, atau ID lahan"
                                   class="w-full rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 shadow-sm text-sm"
                                   required autofocus>
                            <button type="submit" class="w-full sm:w-auto justify-center px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm rounded-xl transition shrink-0 flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                Cari Lahan
                            </button>
                        </div>
                    </div>
                </form>

                @if ($searchCode)
                    <div class="mt-8 pt-6 border-t border-gray-100 space-y-4">
                        @if ($landsFound->isNotEmpty())
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">
                                    Ditemukan {{ $landsFound->count() }} Lahan Cocok
                                </span>
                            </div>

                            @foreach ($landsFound as $item)
                                <div class="p-5 rounded-2xl bg-emerald-50 border border-emerald-200">
                                    <div class="flex flex-col sm:flex-row items-start justify-between gap-4">
                                        <div>
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-200 text-emerald-900 mb-2">
                                                Lahan #{{ $item->id }}
                                            </span>
                                            <h3 class="text-xl font-bold text-gray-900">{{ $item->name }}</h3>
                                            <div class="text-sm text-gray-600 mt-1">
                                                Luas: <strong>{{ $item->formatted_area_size }}</strong> &bull; Lokasi: {{ $item->location }}
                                            </div>
                                            @if (Auth::user()?->isAdmin() && $item->user)
                                                <div class="text-xs text-gray-500 mt-1">
                                                    Pemilik: <strong>{{ $item->user?->name ?? '-' }}</strong>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="p-1 bg-white rounded-lg border border-gray-200 shrink-0">
                                            <img src="data:image/svg+xml;base64,{{ base64_encode((string) SimpleSoftwareIO\QrCode\Facades\QrCode::size(80)->generate($item->qr_code_text)) }}"
                                                 alt="QR Code Lahan {{ $item->name }}"
                                                 width="80"
                                                 height="80"
                                                 class="w-20 h-20 block">
                                        </div>
                                    </div>
                                    <div class="mt-4 pt-4 border-t border-emerald-200 flex items-center gap-3">
                                        <a href="{{ route('lands.show', $item) }}" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs rounded-xl transition">
                                            Buka Detail Lengkap &rarr;
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="p-6 rounded-2xl bg-rose-50 border border-rose-200 text-center">
                                <p class="text-sm font-semibold text-rose-800">Lahan dengan kata kunci "{{ $searchCode }}" tidak ditemukan pada akun Anda.</p>
                                <p class="text-xs text-rose-600 mt-1">Pastikan nama lahan, ID, atau tautan QR yang dimasukkan sesuai dengan lahan terdaftar.</p>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Panduan Penggunaan QR di Lahan -->
            <div class="bg-gradient-to-r from-emerald-50 to-teal-50 rounded-2xl border border-emerald-100 p-6 flex items-start gap-4">
                <div class="p-3 bg-emerald-700 text-white rounded-xl shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                </div>
                <div class="text-sm text-emerald-950">
                    <h4 class="font-bold text-base mb-1">Tips Pemasangan QR Code di Kebun</h4>
                    <p class="leading-relaxed text-emerald-800">
                        Cetak QR Code menggunakan kertas laminasi atau plat akrilik tahan cuaca, pasang pada tiang penanda di ujung bedengan/blok lahan Anda. Memindai QR Code akan langsung membuka halaman detail lahan di Agrismart.
                    </p>
                </div>
            </div>

        </div>
    </div>

    @vite(['resources/js/qr-scanner.js'])
</x-app-layout>
