<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Header -->
        <div class="pb-2 border-b border-gray-200">
            <h2 class="font-bold text-2xl {{ $isAdmin ? 'text-indigo-950' : 'text-emerald-900' }} leading-tight">
                <span aria-hidden="true">{{ $isAdmin ? '📅' : '🗓️' }}</span> {{ $isAdmin ? 'Supervisi & Monitoring Agenda Global' : 'Jadwal & Tracker Budidaya Tani' }}
            </h2>
            <p class="text-sm text-gray-600 mt-1">
                {{ $isAdmin ? 'Supervisi jadwal tanam dan aktivitas tani seluruh mitra serta deteksi tugas terlambat (overdue).' : 'Generator otomatis timeline tanam cerdas, peringatan keterlambatan (overdue), dan checklist tugas harian.' }}
            </p>
        </div>

        <!-- Flash Notification -->
        @if (session()->has('success'))
            <div class="rounded-xl bg-emerald-50 p-4 border border-emerald-200 flex items-center justify-between text-emerald-800 shadow-sm">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span class="text-sm font-semibold">{{ session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-emerald-600 hover:text-emerald-900 text-sm rounded p-1">
                    <span aria-hidden="true">✕</span>
                </button>
            </div>
        @endif

        @if (!$isAdmin)
            <!-- Form Generator Rekomendasi Jadwal Tanam Cerdas -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5 border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                            <span aria-hidden="true">🗓️</span> Buat Rencana &amp; Timeline Budidaya
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Sistem cerdas akan otomatis memetakan tanggal pemupukan, penyiraman rutin, hingga estimasi panen.
                        </p>
                    </div>
                    <div class="inline-flex p-1 rounded-xl bg-gray-100 text-xs font-semibold">
                        <button
                            type="button"
                            wire:click="$set('isAutoGenerator', true)"
                            class="px-3 py-1.5 rounded-lg transition {{ $isAutoGenerator ? 'bg-white text-emerald-700 shadow-sm' : 'text-gray-500' }}"
                        >
                            Auto Generator
                        </button>
                        <button
                            type="button"
                            wire:click="$set('isAutoGenerator', false)"
                            class="px-3 py-1.5 rounded-lg transition {{ !$isAutoGenerator ? 'bg-white text-emerald-700 shadow-sm' : 'text-gray-500' }}"
                        >
                            Input Manual
                        </button>
                    </div>
                </div>

                @if ($isAutoGenerator)
                    <form wire:submit="generateSchedules" class="space-y-5">
                        <!-- Pilih Komoditas Tanaman (Kartu Visual Katalog) -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-2">
                                1. Pilih Komoditas Tanaman dari Katalog <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach ($crops as $c)
                                    <label class="relative flex flex-col p-3.5 rounded-xl border-2 cursor-pointer transition hover:border-emerald-400 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/50 {{ $crop_id == $c->id ? 'border-emerald-600 bg-emerald-50/50' : 'border-gray-200 bg-white' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <span class="text-[11px] font-semibold uppercase text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md">
                                                    {{ $c->category }}
                                                </span>
                                                <h4 class="font-bold text-gray-900 text-sm mt-1.5">{{ $c->name }}</h4>
                                            </div>
                                            <input
                                                type="radio"
                                                name="crop_id"
                                                value="{{ $c->id }}"
                                                wire:model.live="crop_id"
                                                class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 mt-0.5 shrink-0"
                                            />
                                        </div>
                                        <div class="mt-2 flex items-center text-xs font-semibold text-gray-700">
                                            <svg class="h-3.5 w-3.5 text-amber-500 me-1 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Estimasi Panen: ~{{ $c->estimated_harvest_days }} Hari
                                        </div>
                                        @if ($c->planting_guide)
                                            <p class="mt-1.5 text-[11px] text-gray-500 line-clamp-2">
                                                {{ $c->planting_guide }}
                                            </p>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                            @error('crop_id') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Pilih Petak Lahan -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">2. Tautkan ke Petak Lahan (Opsional)</label>
                                <select
                                    wire:model="land_id"
                                    class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">-- Tanpa Tautan Lahan Spesifik --</option>
                                    @foreach ($lands as $l)
                                        <option value="{{ $l->id }}">{{ $l->name }} ({{ $l->formatted_area_size }})</option>
                                    @endforeach
                                </select>
                                @error('land_id') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                @if ($lands->isEmpty())
                                    <p class="mt-1 text-xs text-amber-600">
                                        <span aria-hidden="true">💡</span> Belum ada lahan terdaftar. Anda tetap dapat membuat jadwal, atau <a href="{{ route('lands.index', ['create' => 1]) }}" class="underline font-semibold">daftarkan lahan terlebih dahulu</a>.
                                    </p>
                                @endif
                            </div>

                            <!-- Tanggal Mulai Tanam -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">3. Tanggal Mulai Tanam / Semai</label>
                                <input
                                    type="date"
                                    wire:model.live="planting_date"
                                    class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                                />
                                @error('planting_date') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Live Dynamic Preview Info Box -->
                        @if ($selectedCrop && $estimatedHarvest)
                            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-emerald-900">
                                <div class="flex items-center gap-2">
                                    <span aria-hidden="true" class="text-xl">✨</span>
                                    <div>
                                        Estimasi Panen Raya: <strong>{{ $estimatedHarvest->isoFormat('D MMMM Y') }}</strong>
                                        <span class="text-emerald-700">({{ $selectedCrop->estimated_harvest_days }} hari dari tanggal tanam)</span>
                                    </div>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-200 text-emerald-800">
                                    Komoditas: {{ $selectedCrop->category }}
                                </span>
                            </div>
                        @endif

                        <div class="flex justify-end pt-2">
                            <button
                                type="submit"
                                class="inline-flex items-center px-6 py-2.5 text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-sm transition"
                            >
                                <span wire:loading.remove wire:target="generateSchedules"><span aria-hidden="true">⚡</span> Buat Rangkaian Jadwal Otomatis</span>
                                <span wire:loading wire:target="generateSchedules" class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    Mengenerate Jadwal...
                                </span>
                            </button>
                        </div>
                    </form>
                @else
                    <!-- Form Input Manual -->
                    <form wire:submit="addManualSchedule" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Aktivitas</label>
                                <input
                                    type="text"
                                    wire:model="activity_name"
                                    placeholder="Contoh: Penyemprotan Fungisida Nabati"
                                    class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                                />
                                @error('activity_name') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Pelaksanaan</label>
                                <input
                                    type="date"
                                    wire:model="custom_date"
                                    class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                                />
                                @error('custom_date') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Tanaman Terkait</label>
                                <select
                                    wire:model="crop_id"
                                    class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">-- Umum --</option>
                                    @foreach ($crops as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button
                                type="submit"
                                class="inline-flex items-center px-5 py-2 text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-sm transition"
                            >
                                + Tambah Aktivitas Manual
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        @endif

        <!-- Form Edit Jadwal -->
        @if ($editingScheduleId)
            <div class="bg-gradient-to-br from-amber-50/70 to-white border border-amber-200 rounded-2xl p-6 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 mb-1 flex items-center gap-2">
                    <span aria-hidden="true">✏️</span> Edit Jadwal Aktivitas Tani
                </h3>
                <p class="text-xs text-gray-500 mb-4">
                    Perbarui nama aktivitas, tanggal pelaksanaan, status, komoditas, atau petak lahan terkait.
                </p>

                <form wire:submit="updateSchedule" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Aktivitas</label>
                            <input
                                type="text"
                                wire:model="edit_activity_name"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                            />
                            @error('edit_activity_name') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Pelaksanaan</label>
                            <input
                                type="date"
                                wire:model="edit_scheduled_date"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                            />
                            @error('edit_scheduled_date') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Status</label>
                            <select
                                wire:model="edit_status"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="pending">Belum Selesai (Pending)</option>
                                <option value="completed">Selesai (Completed)</option>
                            </select>
                            @error('edit_status') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Komoditas Tanaman</label>
                            <select
                                wire:model="edit_crop_id"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="">-- Umum --</option>
                                @foreach ($crops as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                            @error('edit_crop_id') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Petak Lahan</label>
                            <select
                                wire:model="edit_land_id"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="">-- Tanpa Lahan Spesifik --</option>
                                @foreach ($lands as $l)
                                    <option value="{{ $l->id }}">{{ $l->name }}</option>
                                @endforeach
                            </select>
                            @error('edit_land_id') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            wire:click="cancelEdit"
                            class="px-4 py-2 text-sm font-medium text-gray-600 hover:text-gray-800 bg-white border border-gray-300 rounded-xl"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center px-5 py-2 text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-sm transition"
                        >
                            Simpan Perubahan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Tab Filter Bar -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs font-semibold">
            <button
                wire:click="$set('activeTab', 'all')"
                class="px-4 py-2 rounded-xl transition flex items-center gap-1.5 {{ $activeTab === 'all' ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}"
            >
                <span>Semua Agenda</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'all' ? 'bg-emerald-800 text-emerald-100' : 'bg-gray-100 text-gray-700' }}">{{ $counts['all'] }}</span>
            </button>

            <button
                wire:click="$set('activeTab', 'pending')"
                class="px-4 py-2 rounded-xl transition flex items-center gap-1.5 {{ $activeTab === 'pending' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}"
            >
                <span>Belum Selesai</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'pending' ? 'bg-amber-700 text-amber-100' : 'bg-gray-100 text-gray-700' }}">{{ $counts['pending'] }}</span>
            </button>

            <button
                wire:click="$set('activeTab', 'today')"
                class="px-4 py-2 rounded-xl transition flex items-center gap-1.5 {{ $activeTab === 'today' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}"
            >
                <span>Jadwal Hari Ini</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'today' ? 'bg-blue-700 text-blue-100' : 'bg-gray-100 text-gray-700' }}">{{ $counts['today'] }}</span>
            </button>

            <button
                wire:click="$set('activeTab', 'overdue')"
                class="px-4 py-2 rounded-xl transition flex items-center gap-1.5 {{ $activeTab === 'overdue' ? 'bg-rose-600 text-white shadow-sm' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}"
            >
                <span><span aria-hidden="true">⚠️</span> Terlambat (Overdue)</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'overdue' ? 'bg-rose-700 text-rose-100' : 'bg-gray-100 text-gray-700' }}">{{ $counts['overdue'] }}</span>
            </button>

            <button
                wire:click="$set('activeTab', 'completed')"
                class="px-4 py-2 rounded-xl transition flex items-center gap-1.5 {{ $activeTab === 'completed' ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}"
            >
                <span>Selesai</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'completed' ? 'bg-emerald-800 text-emerald-100' : 'bg-gray-100 text-gray-700' }}">{{ $counts['completed'] }}</span>
            </button>
        </div>

        <!-- Schedules List -->
        @if ($schedules->isEmpty())
            <div class="bg-white rounded-2xl p-12 text-center border border-dashed border-gray-300">
                <span aria-hidden="true" class="text-4xl block mb-3">📅</span>
                <h4 class="text-base font-bold text-gray-800">Tidak ada jadwal pada kategori ini</h4>
                <p class="text-sm text-gray-500 mt-1 max-w-md mx-auto">
                    Gunakan tombol auto generator di atas untuk membuat jadwal budidaya tanaman Anda secara otomatis.
                </p>
            </div>
        @else
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden divide-y divide-gray-100">
                @foreach ($schedules as $item)
                    @php
                        $isOverdue = $item->status === 'pending' && $item->scheduled_date->format('Y-m-d') < now()->format('Y-m-d');
                        $isToday = $item->scheduled_date->isToday();
                    @endphp
                    <div class="p-4 sm:p-5 flex items-center justify-between gap-4 transition hover:bg-gray-50 {{ $item->status === 'completed' ? 'bg-gray-50/60 opacity-75' : '' }}">
                        <div class="flex items-start gap-3.5">
                            <!-- Instant Toggle Checkbox via Livewire -->
                            <button
                                type="button"
                                wire:click="toggleStatus({{ $item->id }})"
                                aria-label="{{ $item->status === 'completed' ? 'Tandai belum selesai: ' : 'Tandai selesai: ' }}{{ $item->activity_name }}"
                                aria-pressed="{{ $item->status === 'completed' ? 'true' : 'false' }}"
                                class="mt-0.5 shrink-0 w-6 h-6 rounded-lg border flex items-center justify-center transition {{ $item->status === 'completed' ? 'bg-emerald-700 border-emerald-700 text-white' : 'border-gray-300 hover:border-emerald-500 bg-white' }}"
                                title="Klik untuk ubah status tugas"
                            >
                                @if ($item->status === 'completed')
                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </button>

                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h4 class="text-sm font-bold text-gray-900 {{ $item->status === 'completed' ? 'line-through text-gray-400' : '' }}">
                                        {{ $item->activity_name }}
                                    </h4>

                                    @if ($isOverdue)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                            <span aria-hidden="true" class="me-1">⚠️</span> Terlambat
                                        </span>
                                    @elseif ($isToday)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">
                                            Hari Ini
                                        </span>
                                    @endif

                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-emerald-50 text-emerald-800 border border-emerald-100">
                                        {{ $item->crop?->name ?? 'Umum' }}
                                    </span>

                                    @if ($item->land)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-amber-50 text-amber-800 border border-amber-100">
                                            <span aria-hidden="true" class="me-1">📍</span> {{ $item->land?->name ?? '-' }}
                                        </span>
                                    @endif
                                </div>

                                <div class="text-xs text-gray-500 mt-1 flex flex-wrap items-center gap-2 sm:gap-3">
                                    <span><span aria-hidden="true">🗓️</span> {{ $item->scheduled_date->isoFormat('dddd, D MMMM Y') }}</span>
                                    @if ($isAdmin && $item->user)
                                        <span>&bull; Petani: <strong>{{ $item->user?->name ?? '-' }}</strong></span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            @if (! $isAdmin && str_contains(strtolower($item->activity_name), 'panen'))
                                <a
                                    href="{{ route('transactions.index', [
                                        'create' => 1,
                                        'type' => 'income',
                                        'category' => 'Penjualan Hasil Panen',
                                        'description' => 'Hasil panen: '.$item->activity_name.($item->land?->name ? ' ('.$item->land?->name.')' : ''),
                                    ]) }}"
                                    class="px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition whitespace-nowrap"
                                >
                                    + Catat Kas Panen
                                </a>
                            @endif
                            <button
                                type="button"
                                wire:click="editSchedule({{ $item->id }})"
                                aria-label="Edit jadwal {{ $item->activity_name }}"
                                class="p-2 text-gray-400 hover:text-indigo-600 rounded-lg hover:bg-indigo-50 transition"
                                title="Edit Agenda"
                            >
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                wire:click="deleteSchedule({{ $item->id }})"
                                wire:confirm="Hapus aktivitas '{{ $item->activity_name }}' dari jadwal?"
                                aria-label="Hapus jadwal {{ $item->activity_name }}"
                                class="p-2 text-gray-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition"
                                title="Hapus Agenda"
                            >
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $schedules->links() }}
            </div>
        @endif
    </div>
</div>
