<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-2 border-b border-gray-200">
            <div>
                <h2 class="font-bold text-2xl {{ $isAdmin ? 'text-indigo-950' : 'text-emerald-900' }} leading-tight">
                    <span aria-hidden="true">{{ $isAdmin ? '🏛️' : '💵' }}</span> {{ $isAdmin ? 'Audit & Master Kas Keuangan Global' : 'Buku Kas Keuangan Pertanian' }}
                </h2>
                <p class="text-sm text-gray-600 mt-1">
                    {{ $isAdmin ? 'Audit arus kas masuk/keluar seluruh petani, otorisasi koreksi transaksi, dan ekspor CSV global.' : 'Pencatatan real-time arus kas masuk/keluar, otomatisasi laba/rugi bersih, dan perlindungan audit integritas kas.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ $isAdmin ? route('admin.transactions.export', $exportParams) : route('transactions.export', $exportParams) }}" class="inline-flex items-center px-3.5 py-2 bg-white hover:bg-gray-50 border border-emerald-200 text-emerald-800 font-semibold text-xs rounded-xl shadow-sm transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 me-1.5 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    CSV
                </a>
                <a href="{{ $isAdmin ? route('admin.transactions.export.excel', $exportParams) : route('transactions.export.excel', $exportParams) }}" class="inline-flex items-center px-3.5 py-2 bg-white hover:bg-gray-50 border border-teal-200 text-teal-800 font-semibold text-xs rounded-xl shadow-sm transition">
                    Excel (.xlsx)
                </a>
                <a href="{{ $isAdmin ? route('admin.transactions.export.pdf', $exportParams) : route('transactions.export.pdf', $exportParams) }}" class="inline-flex items-center px-3.5 py-2 bg-white hover:bg-gray-50 border border-rose-200 text-rose-800 font-semibold text-xs rounded-xl shadow-sm transition">
                    Laporan PDF
                </a>
            </div>
        </div>

        <!-- Flash Notification -->
        @if ($isAdmin)
            <div class="rounded-xl bg-indigo-50 p-4 border border-indigo-200 text-indigo-900 text-xs flex items-start gap-3">
                <span aria-hidden="true" class="text-base leading-none mt-0.5">🛡️</span>
                <div>
                    <strong class="font-bold">Mode Audit Administrator:</strong>
                    Anda dapat memantau seluruh buku kas petani, mengekspor laporan CSV global, serta menghapus transaksi keliru (setiap penghapusan tercatat otomatis di log audit). Pencatatan transaksi kas baru hanya dilakukan melalui akun Petani.
                </div>
            </div>
        @endif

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

        <!-- 3 Real-Time KPI Cards (Dynamic Updates via Livewire) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- Pemasukan -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-emerald-100 flex items-center gap-4">
                <div class="p-3 bg-emerald-100 text-emerald-700 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12" />
                    </svg>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Pemasukan</p>
                    <h3 class="text-xl font-extrabold text-emerald-600 mt-0.5">
                        Rp {{ number_format($totalIncome, 0, ',', '.') }}
                    </h3>
                </div>
            </div>

            <!-- Pengeluaran -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-rose-100 flex items-center gap-4">
                <div class="p-3 bg-rose-100 text-rose-700 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6" />
                    </svg>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Pengeluaran</p>
                    <h3 class="text-xl font-extrabold text-rose-600 mt-0.5">
                        Rp {{ number_format($totalExpense, 0, ',', '.') }}
                    </h3>
                </div>
            </div>

            <!-- Saldo Bersih (Net Profit) -->
            <div class="bg-white rounded-2xl p-5 shadow-sm border {{ $netProfit >= 0 ? 'border-teal-100 bg-gradient-to-br from-teal-50/50 to-white' : 'border-amber-100 bg-gradient-to-br from-amber-50/50 to-white' }} flex items-center gap-4">
                <div class="p-3 {{ $netProfit >= 0 ? 'bg-teal-100 text-teal-700' : 'bg-amber-100 text-amber-700' }} rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Saldo Kas Bersih</p>
                    <h3 class="text-xl font-extrabold {{ $netProfit >= 0 ? 'text-teal-700' : 'text-amber-700' }} mt-0.5">
                        Rp {{ number_format($netProfit, 0, ',', '.') }}
                    </h3>
                </div>
            </div>
        </div>

        <!-- Action & Filter Bar -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Filter Pills -->
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        wire:click="$set('filterType', 'all')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filterType === 'all' ? 'bg-gray-900 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                    >
                        Semua Transaksi
                    </button>
                    <button
                        type="button"
                        wire:click="$set('filterType', 'income')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filterType === 'income' ? 'bg-emerald-700 text-white shadow-sm' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                    >
                        Pemasukan
                    </button>
                    <button
                        type="button"
                        wire:click="$set('filterType', 'expense')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filterType === 'expense' ? 'bg-rose-600 text-white shadow-sm' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}"
                    >
                        Pengeluaran
                    </button>
                </div>

                @if (!$isAdmin)
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            wire:click="toggleForm"
                            class="inline-flex items-center px-4 py-2 text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-sm transition"
                        >
                            <svg class="w-3.5 h-3.5 me-1.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            {{ $showForm ? 'Tutup Formulir' : '+ Catat Transaksi Baru' }}
                        </button>
                    </div>
                @endif
            </div>

            <!-- Date Range & Month Filters -->
            <div class="pt-4 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label for="filterMonth" class="block text-[11px] font-bold text-gray-600 mb-1">Filter Bulan</label>
                    <input
                        id="filterMonth"
                        type="month"
                        wire:model.live="filterMonth"
                        class="w-full rounded-xl border-gray-300 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <div>
                    <label for="dateFrom" class="block text-[11px] font-bold text-gray-600 mb-1">Dari Tanggal</label>
                    <input
                        id="dateFrom"
                        type="date"
                        wire:model.live="dateFrom"
                        class="w-full rounded-xl border-gray-300 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <div>
                    <label for="dateTo" class="block text-[11px] font-bold text-gray-600 mb-1">Sampai Tanggal</label>
                    <input
                        id="dateTo"
                        type="date"
                        wire:model.live="dateTo"
                        class="w-full rounded-xl border-gray-300 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <div>
                    <button
                        type="button"
                        wire:click="resetDateFilters"
                        class="w-full px-3.5 py-2 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition"
                    >
                        Reset Filter Tanggal
                    </button>
                </div>
            </div>
        </div>

        <!-- Simple Income vs Expense Monthly Bar Chart -->
        @if (count($chartSeries) > 0)
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Grafik Pemasukan vs Pengeluaran</h3>
                        <p class="text-xs text-gray-500">Perbandingan arus kas per bulan berdasarkan filter aktif.</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-semibold">
                        <span class="inline-flex items-center gap-1.5 text-emerald-700">
                            <span class="w-3 h-3 rounded bg-emerald-500 inline-block" aria-hidden="true"></span> Pemasukan
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-rose-700">
                            <span class="w-3 h-3 rounded bg-rose-500 inline-block" aria-hidden="true"></span> Pengeluaran
                        </span>
                    </div>
                </div>

                <div class="space-y-4">
                    @foreach ($chartSeries as $point)
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-gray-800">{{ $point['label'] }}</span>
                                <span class="text-[11px] text-gray-500">
                                    <strong class="text-emerald-700">+Rp {{ number_format($point['income'], 0, ',', '.') }}</strong>
                                    &bull;
                                    <strong class="text-rose-600">-Rp {{ number_format($point['expense'], 0, ',', '.') }}</strong>
                                </span>
                            </div>
                            <div class="space-y-1">
                                <div class="w-full bg-gray-100 rounded-full h-2.5 overflow-hidden">
                                    <div class="bg-emerald-500 h-2.5 rounded-full transition-all" style="width: {{ $point['incomePct'] }}%"></div>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-2.5 overflow-hidden">
                                    <div class="bg-rose-500 h-2.5 rounded-full transition-all" style="width: {{ $point['expensePct'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Livewire Form: Catat Transaksi -->
        @if ($showForm && !$isAdmin)
            <div class="bg-gradient-to-br from-emerald-50/60 to-white border border-emerald-200 rounded-2xl p-6 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 mb-1 flex items-center gap-2">
                    <span aria-hidden="true">💰</span> Catat Transaksi Keuangan Tani
                </h3>
                <p class="text-xs text-gray-500 mb-5">
                    Setiap pencatatan akan memperbarui total arus kas dan saldo bersih secara langsung.
                </p>

                <form wire:submit="saveTransaction" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <!-- Tipe Transaksi -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Jenis Transaksi</label>
                            <select
                                wire:model.live="type"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 font-semibold"
                            >
                                <option value="expense">Pengeluaran (Biaya / Beban)</option>
                                <option value="income">Pemasukan (Hasil Panen / dll)</option>
                            </select>
                        </div>

                        <!-- Kategori -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Kategori</label>
                            <select
                                wire:model="category"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                @foreach ($commonCategories[$type] ?? [] as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                            @error('category') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Nominal -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Jumlah Nominal (Rp)</label>
                            <input
                                type="number"
                                min="1"
                                step="any"
                                wire:model="amount"
                                placeholder="Contoh: 250000"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                            />
                            @error('amount') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Tanggal Transaksi -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Transaksi</label>
                            <input
                                type="date"
                                wire:model="transaction_date"
                                class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                            />
                            @error('transaction_date') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Keterangan Tambahan -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Keterangan / Catatan Tambahan (Opsional)</label>
                        <input
                            type="text"
                            wire:model="description"
                            placeholder="Contoh: Pembelian pupuk NPK 50kg di Kios Tani Berkah"
                            class="w-full text-sm rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                        />
                        @error('description') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            wire:click="toggleForm"
                            class="px-4 py-2 text-sm font-medium text-gray-600 hover:text-gray-800 bg-white border border-gray-300 rounded-xl"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center px-6 py-2 text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-sm transition"
                        >
                            <span wire:loading.remove wire:target="saveTransaction">Simpan Pembukuan Kas</span>
                            <span wire:loading wire:target="saveTransaction" class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Transactions Table -->
        @if ($transactions->isEmpty())
            <div class="bg-white rounded-2xl p-12 text-center border border-dashed border-gray-300">
                <span aria-hidden="true" class="text-4xl block mb-3">🧾</span>
                <h4 class="text-base font-bold text-gray-800">Belum ada catatan transaksi</h4>
                <p class="text-sm text-gray-500 mt-1 max-w-md mx-auto">
                    Catat setiap pengeluaran saprotan dan hasil penjualan panen Anda untuk memantau laba bersih secara real-time.
                </p>
            </div>
        @else
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-gray-50/80 border-b border-gray-200 text-gray-500 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-4">Tanggal</th>
                                @if ($isAdmin)
                                    <th class="py-3.5 px-4">Petani</th>
                                @endif
                                <th class="py-3.5 px-4">Jenis</th>
                                <th class="py-3.5 px-4">Kategori</th>
                                <th class="py-3.5 px-4">Keterangan</th>
                                <th class="py-3.5 px-4 text-right">Nominal (Rp)</th>
                                <th class="py-3.5 px-4 text-center">Hak Akses / Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($transactions as $tx)
                                <tr class="hover:bg-gray-50/70 transition">
                                    <td class="py-3 px-4 font-medium text-gray-700 whitespace-nowrap">
                                        {{ $tx->transaction_date->isoFormat('D MMM Y') }}
                                    </td>
                                    @if ($isAdmin)
                                        <td class="py-3 px-4 text-gray-900 font-semibold whitespace-nowrap">
                                            {{ $tx->user?->name ?? '-' }}
                                        </td>
                                    @endif
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if ($tx->type === 'income')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800">
                                                + Pemasukan
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold bg-rose-100 text-rose-800">
                                                - Pengeluaran
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 font-semibold text-gray-800 whitespace-nowrap">
                                        {{ $tx->category }}
                                    </td>
                                    <td class="py-3 px-4 text-gray-500 max-w-xs truncate">
                                        {{ $tx->description ?: '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold whitespace-nowrap {{ $tx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $tx->type === 'income' ? '+' : '-' }} Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        @if (Auth::user()?->isAdmin())
                                            <button
                                                wire:click="deleteTransaction({{ $tx->id }})"
                                                wire:confirm="Sebagai Administrator, Anda yakin ingin menghapus catatan pembukuan senilai Rp {{ number_format($tx->amount, 0) }}?"
                                                class="text-xs font-semibold text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 px-2.5 py-1 rounded-lg transition"
                                            >
                                                Hapus Transaksi
                                            </button>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-400 bg-gray-50 px-2 py-1 rounded-md border border-gray-100" title="Keamanan Audit: Petani biasa tidak diizinkan menghapus pembukuan">
                                                <span aria-hidden="true">🔒</span> Terkunci (Audit Admin)
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
