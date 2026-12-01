<x-app-layout>
    <x-slot name="header">
        <div class="flex items-start sm:items-center gap-3">
            <a href="{{ route('admin.crops.index') }}" aria-label="Kembali ke Master Tanaman" class="p-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <h2 class="font-extrabold text-2xl text-gray-900 leading-tight">
                    Tambah Komoditas Baru ke Master Katalog
                </h2>
                <p class="text-sm text-gray-500 mt-0.5">Komoditas yang ditambahkan di sini akan langsung tersedia untuk dipilih seluruh petani.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <form action="{{ route('admin.crops.store') }}" method="POST" class="space-y-6">
                    @csrf

                    <div>
                        <label for="name" class="block text-sm font-semibold text-gray-800 mb-1">
                            Nama Komoditas Tanaman <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name') }}"
                               placeholder="Contoh: Semangka Merah Non-Biji"
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm @error('name') border-rose-500 @enderror"
                               required autofocus>
                        @error('name')
                            <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-semibold text-gray-800 mb-1">
                            Kategori Komoditas <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="category"
                               name="category"
                               value="{{ old('category') }}"
                               placeholder="Contoh: Sayuran Buah, Palawija, Pangan Pokok, Perkebunan"
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm @error('category') border-rose-500 @enderror"
                               required>
                        @error('category')
                            <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="estimated_harvest_days" class="block text-sm font-semibold text-gray-800 mb-1">
                            Estimasi Waktu Panen (Hari) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               id="estimated_harvest_days"
                               name="estimated_harvest_days"
                               min="1"
                               value="{{ old('estimated_harvest_days', 60) }}"
                               class="w-full sm:w-48 rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm @error('estimated_harvest_days') border-rose-500 @enderror"
                               required>
                        @error('estimated_harvest_days')
                            <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500">Digunakan untuk menghitung otomatis tanggal-tanggal pemupukan dan estimasi panen pada jadwal petani.</p>
                    </div>

                    <div>
                        <label for="planting_guide" class="block text-sm font-semibold text-gray-800 mb-1">
                            SOP Panduan Budidaya & Pemeliharaan
                        </label>
                        <textarea id="planting_guide"
                                  name="planting_guide"
                                  rows="4"
                                  placeholder="Tuliskan petunjuk penyiraman, pemupukan dasar, dosis, dan pencegahan hama..."
                                  class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">{{ old('planting_guide') }}</textarea>
                        @error('planting_guide')
                            <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-4 border-t border-gray-100">
                        <h3 class="text-sm font-bold text-gray-900 mb-1">Parameter Agronomi Kalkulator (Per Hektar / 10.000 m²)</h3>
                        <p class="text-xs text-gray-500 mb-4">Opsional. Jika dikosongkan, kalkulator tani menggunakan standar generik.</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="seeds_per_hectare" class="block text-xs font-semibold text-gray-700 mb-1">Kebutuhan Bibit / Ha</label>
                                <input type="number" step="0.01" min="0" id="seeds_per_hectare" name="seeds_per_hectare" value="{{ old('seeds_per_hectare') }}" placeholder="Contoh: 20000" class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label for="seed_unit" class="block text-xs font-semibold text-gray-700 mb-1">Satuan Bibit</label>
                                <input type="text" id="seed_unit" name="seed_unit" value="{{ old('seed_unit') }}" placeholder="Contoh: Batang / Kg / Kg Umbi" class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label for="urea_kg_per_hectare" class="block text-xs font-semibold text-gray-700 mb-1">Dosis Urea (Kg/Ha)</label>
                                <input type="number" step="0.01" min="0" id="urea_kg_per_hectare" name="urea_kg_per_hectare" value="{{ old('urea_kg_per_hectare') }}" placeholder="Contoh: 200" class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label for="npk_kg_per_hectare" class="block text-xs font-semibold text-gray-700 mb-1">Dosis NPK (Kg/Ha)</label>
                                <input type="number" step="0.01" min="0" id="npk_kg_per_hectare" name="npk_kg_per_hectare" value="{{ old('npk_kg_per_hectare') }}" placeholder="Contoh: 300" class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label for="organic_kg_per_hectare" class="block text-xs font-semibold text-gray-700 mb-1">Pupuk Organik (Kg/Ha)</label>
                                <input type="number" step="0.01" min="0" id="organic_kg_per_hectare" name="organic_kg_per_hectare" value="{{ old('organic_kg_per_hectare') }}" placeholder="Contoh: 1500" class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label for="expected_yield_kg_per_hectare" class="block text-xs font-semibold text-gray-700 mb-1">Estimasi Panen (Kg/Ha)</label>
                                <input type="number" step="0.01" min="0" id="expected_yield_kg_per_hectare" name="expected_yield_kg_per_hectare" value="{{ old('expected_yield_kg_per_hectare') }}" placeholder="Contoh: 25000" class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label for="yield_unit" class="block text-xs font-semibold text-gray-700 mb-1">Label Satuan Panen</label>
                                <input type="text" id="yield_unit" name="yield_unit" value="{{ old('yield_unit') }}" placeholder="Contoh: Kg Buah / Kg Gabah" class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label for="estimated_price_per_kg" class="block text-xs font-semibold text-gray-700 mb-1">Referensi Harga Pasar (Rp/Kg)</label>
                                <input type="number" step="100" min="0" id="estimated_price_per_kg" name="estimated_price_per_kg" value="{{ old('estimated_price_per_kg') }}" placeholder="Contoh: 10000" class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-gray-100 flex items-center justify-end gap-3">
                        <a href="{{ route('admin.crops.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold transition">
                            Batal
                        </a>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                            Simpan ke Master Katalog
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

