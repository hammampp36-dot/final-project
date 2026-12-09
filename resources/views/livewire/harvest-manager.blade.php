<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-2 border-b border-gray-200">
            <div>
                <h2 class="font-bold text-2xl {{ $isAdmin ? 'text-indigo-950' : 'text-emerald-900' }} leading-tight">
                    <span aria-hidden="true">🧺</span> {{ $isAdmin ? 'Supervisi Hasil Panen Aktual Petani' : 'Catatan Hasil Panen Aktual per Lahan' }}
                </h2>
                <p class="text-sm text-gray-600 mt-1">
                    {{ $isAdmin ? 'Pantau realisasi tonase panen aktual dan estimasi omzet dari seluruh petak lahan mitra.' : 'Catat hasil panen nyata setiap siklus per petak lahan dan hubungkan langsung ke buku kas.' }}
                </p>
            </div>
            @if (! $isAdmin)
                <button
                    type="button"
                    wire:click="toggleForm"
                    class="inline-flex items-center px-4 py-2 text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-sm transition shrink-0"
                >
                    {{ $showForm ? 'Tutup Formulir' : '+ Catat Panen Baru' }}
                </button>
            @endif
        </div>

        @if (session()->has('success'))
            <div class="rounded-xl bg-emerald-50 p-4 border border-emerald-200 flex items-center justify-between text-emerald-800 shadow-sm">
                <span class="text-sm font-semibold">{{ session('success') }}</span>
                <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-emerald-600 hover:text-emerald-900 text-sm rounded p-1">
                    <span aria-hidden="true">✕</span>
                </button>
            </div>
        @endif

        <!-- 3 KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-emerald-100">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Siklus Panen</p>
                <h3 class="text-2xl font-black text-emerald-900 mt-1">{{ $totalCycles }} Panen</h3>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-amber-100">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Akumulasi Hasil Aktual</p>
                <h3 class="text-2xl font-black text-amber-700 mt-1">{{ number_format($totalYieldKg, 1, ',', '.') }} Kg</h3>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-teal-100">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Nilai Penjualan Tercatat</p>
                <h3 class="text-2xl font-black text-teal-700 mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</h3>
            </div>
        </div>

        <!-- Form Catat / Edit Panen -->
        @if ($showForm && (! $isAdmin || $editingHarvestId !== null))
            <div class="bg-gradient-to-br from-emerald-50/70 to-white border border-emerald-200 rounded-2xl p-6 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 mb-1 flex items-center gap-2">
                    <span aria-hidden="true">{{ $editingHarvestId ? '✏️' : '🧺' }}</span>
                    {{ $editingHarvestId ? 'Edit Catatan Hasil Panen' : 'Catat Hasil Panen Aktual Baru' }}
                </h3>
                <p class="text-xs text-gray-500 mb-5">
                    Masukkan jumlah hasil panen nyata dan harga jual (opsional) untuk menghitung nilai penjualan secara otomatis.
                </p>

                <form wire:submit="saveHarvest" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Petak Lahan</label>
                            <select wire:model="land_id" class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">-- Pilih Lahan (Opsional) --</option>
                                @foreach ($lands as $l)
                                    <option value="{{ $l->id }}">{{ $l->name }} ({{ $l->formatted_area_size }})</option>
                                @endforeach
                            </select>
                            @error('land_id') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Komoditas Tanaman</label>
                            <select wire:model="crop_id" class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">-- Pilih Komoditas (Opsional) --</option>
                                @foreach ($crops as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                            @error('crop_id') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Panen</label>
                            <input type="date" wire:model="harvest_date" class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('harvest_date') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Hasil Panen Aktual (Kg)</label>
                            <input type="number" step="0.01" min="0.01" wire:model="actual_yield_kg" placeholder="Contoh: 1250" class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('actual_yield_kg') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Satuan</label>
                            <input type="text" wire:model="yield_unit" placeholder="Kg / Kg Buah / Kg Gabah" class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('yield_unit') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Harga Jual (Rp/Kg, Opsional)</label>
                            <input type="number" step="100" min="0" wire:model="selling_price_per_kg" placeholder="Contoh: 12000" class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('selling_price_per_kg') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Catatan Kualitas / Siklus (Opsional)</label>
                        <input type="text" wire:model="notes" placeholder="Contoh: Grade A 80%, panen siklus musim kemarau" class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500" />
                        @error('notes') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="cancelForm" class="px-4 py-2 text-sm font-medium text-gray-600 bg-white border border-gray-300 rounded-xl">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2 text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-sm transition">
                            {{ $editingHarvestId ? 'Simpan Perubahan' : 'Simpan Catatan Panen' }}
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Tabel Riwayat Panen -->
        @if ($harvests->isEmpty())
            <div class="bg-white rounded-2xl p-12 text-center border border-dashed border-gray-300">
                <span aria-hidden="true" class="text-4xl block mb-3">🧺</span>
                <h4 class="text-base font-bold text-gray-800">Belum ada catatan hasil panen aktual</h4>
                <p class="text-sm text-gray-500 mt-1 max-w-md mx-auto">
                    Catat realisasi hasil panen setiap siklus untuk mengevaluasi produktivitas lahan Anda.
                </p>
            </div>
        @else
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-4">Tanggal Panen</th>
                                @if ($isAdmin)
                                    <th class="py-3.5 px-4">Petani</th>
                                @endif
                                <th class="py-3.5 px-4">Lahan &amp; Komoditas</th>
                                <th class="py-3.5 px-4 text-right">Hasil Aktual</th>
                                <th class="py-3.5 px-4 text-right">Nilai Penjualan</th>
                                <th class="py-3.5 px-4">Catatan</th>
                                <th class="py-3.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($harvests as $harvest)
                                <tr class="hover:bg-gray-50/70 transition">
                                    <td class="py-3 px-4 whitespace-nowrap font-medium text-gray-700">
                                        {{ $harvest->harvest_date->isoFormat('D MMM Y') }}
                                    </td>
                                    @if ($isAdmin)
                                        <td class="py-3 px-4 whitespace-nowrap font-semibold text-gray-900">
                                            {{ $harvest->user?->name ?? '-' }}
                                        </td>
                                    @endif
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-gray-900">{{ $harvest->crop?->name ?? 'Komoditas Umum' }}</div>
                                        <div class="text-[11px] text-gray-500">{{ $harvest->land?->name ?? 'Tanpa tautan lahan' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-amber-700 whitespace-nowrap">
                                        {{ number_format((float) $harvest->actual_yield_kg, 1, ',', '.') }} {{ $harvest->yield_unit }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-emerald-700 whitespace-nowrap">
                                        @if ($harvest->total_revenue !== null)
                                            Rp {{ number_format((float) $harvest->total_revenue, 0, ',', '.') }}
                                        @else
                                            <span class="text-gray-400 font-normal">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-gray-500 max-w-xs truncate">
                                        {{ $harvest->notes ?: '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            @if (! $isAdmin)
                                                <a
                                                    href="{{ route('transactions.index', array_filter([
                                                        'create' => 1,
                                                        'type' => 'income',
                                                        'category' => 'Penjualan Hasil Panen',
                                                        'amount' => $harvest->total_revenue ? (int) round((float) $harvest->total_revenue) : null,
                                                        'description' => 'Panen '.($harvest->crop?->name ?? 'Umum').' ('.number_format((float) $harvest->actual_yield_kg, 1, ',', '.').' '.$harvest->yield_unit.')'.($harvest->land?->name ? ' - '.$harvest->land?->name : ''),
                                                    ])) }}"
                                                    class="text-emerald-700 hover:underline font-bold"
                                                >
                                                    + Kas
                                                </a>
                                            @endif
                                            <button type="button" wire:click="editHarvest({{ $harvest->id }})" class="text-indigo-600 hover:underline font-semibold">
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="deleteHarvest({{ $harvest->id }})"
                                                wire:confirm="Hapus catatan panen ini?"
                                                class="text-rose-600 hover:underline font-semibold"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                {{ $harvests->links() }}
            </div>
        @endif
    </div>
</div>
