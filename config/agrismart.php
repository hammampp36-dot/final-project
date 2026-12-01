<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Standardized Transaction Categories
    |--------------------------------------------------------------------------
    |
    | Single source of truth for income and expense categories used across both
    | Livewire TransactionManager and TransactionController forms.
    |
    */
    'transaction_categories' => [
        'income' => [
            'Penjualan Hasil Panen',
            'Subsidi / Bantuan Pertanian',
            'Sewa Alsintan / Alat Tani',
            'Penjualan Bibit / Benih',
            'Lain-lain (Pemasukan)',
        ],
        'expense' => [
            'Pembelian Pupuk & Obat',
            'Pembelian Bibit / Benih Unggul',
            'Upah Tenaga Kerja Tani',
            'Bahan Bakar Mesin & Irigasi',
            'Sewa Lahan / Alsintan',
            'Operasional & Transportasi',
            'Lain-lain (Pengeluaran)',
        ],
    ],
];
