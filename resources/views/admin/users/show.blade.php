<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3 min-w-0">
                <a href="{{ route('admin.users.index') }}" aria-label="Kembali ke Data Petani" class="p-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </a>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-extrabold text-xl sm:text-2xl text-gray-900 leading-tight break-words">
                            Detail Petani: {{ $user->name }}
                        </h2>
                        @if ($user->isActive())
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                Ditangguhkan
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-500 mt-0.5">Monitoring komprehensif data lahan, agenda, dan keuangan petani mitra.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form action="{{ route('admin.users.toggle-active', $user) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-4 py-2 {{ $user->isActive() ? 'bg-amber-50 hover:bg-amber-100 text-amber-800' : 'bg-emerald-700 hover:bg-emerald-800 text-white' }} font-bold text-xs rounded-xl transition">
                        {{ $user->isActive() ? 'Tangguhkan Akun' : 'Aktifkan Akun' }}
                    </button>
                </form>

                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" onsubmit="return confirm('Hapus seluruh akun petani ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs rounded-xl transition">
                        Hapus Akun Petani
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Edit Profil Petani (Admin) -->
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
                <h3 class="font-bold text-gray-900 text-base mb-1">Edit Profil Akun Petani</h3>
                <p class="text-xs text-gray-500 mb-4">Perbarui nama lengkap atau alamat email petani mitra secara langsung.</p>
                <form action="{{ route('admin.users.update', $user) }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="farmer_name" class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap</label>
                        <input type="text" id="farmer_name" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="farmer_email" class="block text-xs font-bold text-gray-700 mb-1">Alamat Email</label>
                        <input type="email" id="farmer_email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <button type="submit" class="w-full md:w-auto px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                            Simpan Profil Petani
                        </button>
                    </div>
                </form>
            </div>

            <!-- 3 Kartu Keuangan Petani -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <span class="text-xs uppercase font-bold text-gray-400">Total Pemasukan Panen</span>
                    <div class="text-xl font-black text-emerald-700 mt-1">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <span class="text-xs uppercase font-bold text-gray-400">Total Biaya Operasional</span>
                    <div class="text-xl font-black text-rose-600 mt-1">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <span class="text-xs uppercase font-bold text-gray-400">Saldo Kas Petani</span>
                    <div class="text-xl font-black {{ $netProfit >= 0 ? 'text-teal-700' : 'text-rose-600' }} mt-1">Rp {{ number_format($netProfit, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Lahan Petani Ini -->
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
                    <h3 class="font-bold text-gray-900 text-lg mb-4">Lahan Pertanian ({{ $user->lands->count() }} Petak)</h3>
                    @if ($user->lands->isEmpty())
                        <p class="text-sm text-gray-400 py-6 text-center">Petani ini belum mendaftarkan lahan.</p>
                    @else
                        <div class="divide-y divide-gray-100">
                            @foreach ($user->lands as $land)
                                <div class="py-3 flex items-center justify-between">
                                    <div>
                                        <h4 class="font-bold text-gray-900 text-sm">{{ $land->name }}</h4>
                                        <div class="text-xs text-gray-500 mt-0.5">Luas: {{ $land->formatted_area_size }} &bull; {{ $land->location }}</div>
                                    </div>
                                    <a href="{{ route('lands.show', $land) }}" class="px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-semibold rounded-lg shrink-0 transition">
                                        Lihat QR
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Agenda Tanam Petani Ini -->
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
                    <h3 class="font-bold text-gray-900 text-lg mb-4">Agenda Tanam Aktif ({{ $user->schedules->count() }})</h3>
                    @if ($user->schedules->isEmpty())
                        <p class="text-sm text-gray-400 py-6 text-center">Belum ada agenda tanam yang dibuat.</p>
                    @else
                        <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                            @foreach ($user->schedules as $sched)
                                <div class="py-3 flex items-center justify-between">
                                    <div>
                                        <h4 class="font-semibold text-gray-900 text-xs">{{ $sched->activity_name }}</h4>
                                        <div class="text-[11px] text-gray-400 mt-0.5">
                                            Komoditas: {{ $sched->crop?->name ?? 'Umum' }} &bull; Tgl: {{ $sched->scheduled_date->isoFormat('D MMM Y') }}
                                        </div>
                                    </div>
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold {{ $sched->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $sched->status === 'completed' ? 'Selesai' : 'Pending' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

            <!-- Riwayat Transaksi Keuangan Petani Ini -->
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-gray-900 text-lg">Riwayat Transaksi Keuangan ({{ $user->transactions->count() }})</h3>
                    <a href="{{ route('admin.transactions.index') }}" class="text-xs text-indigo-600 font-bold hover:underline">
                        Buka Master Kas Global &rarr;
                    </a>
                </div>

                @if ($user->transactions->isEmpty())
                    <p class="text-sm text-gray-400 py-6 text-center">Petani ini belum memiliki catatan transaksi keuangan.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-gray-200 text-gray-500 uppercase tracking-wider text-[11px]">
                                    <th class="py-3 px-3">Tanggal</th>
                                    <th class="py-3 px-3">Tipe</th>
                                    <th class="py-3 px-3">Kategori</th>
                                    <th class="py-3 px-3">Keterangan</th>
                                    <th class="py-3 px-3 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($user->transactions as $trx)
                                    <tr class="hover:bg-gray-50/70 transition">
                                        <td class="py-3 px-3 whitespace-nowrap text-gray-600">
                                            {{ $trx->transaction_date->isoFormat('D MMM Y') }}
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            @if ($trx->type === 'income')
                                                <span class="inline-flex px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800">
                                                    + Pemasukan
                                                </span>
                                            @else
                                                <span class="inline-flex px-2 py-0.5 rounded-full font-bold bg-rose-100 text-rose-800">
                                                    - Pengeluaran
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 font-semibold text-gray-800 whitespace-nowrap">
                                            {{ $trx->category }}
                                        </td>
                                        <td class="py-3 px-3 text-gray-500 max-w-xs truncate">
                                            {{ $trx->description ?: '-' }}
                                        </td>
                                        <td class="py-3 px-3 text-right font-bold whitespace-nowrap {{ $trx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $trx->type === 'income' ? '+' : '-' }} Rp {{ number_format($trx->amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>

