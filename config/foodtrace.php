<?php

return [

    // Mode demo: halaman login menampilkan daftar akun simulasi per peran.
    'demo_mode' => env('FOODTRACE_DEMO', true),
    'demo_password' => env('FOODTRACE_DEMO_PASSWORD', 'Demo2026!'),

    // Token untuk API SAP (header: Authorization: Bearer <token>), per company code.
    'sap_tokens' => [
        '01-IGU' => env('SAP_TOKEN_01_IGU', 'demo-sap-token-igu'),
    ],

    // Peringatan kedaluwarsa (hari).
    'expiry_warning_days' => [30, 14, 7],

    'roles' => [
        'admin' => [
            'label' => 'Administrator Sistem',
            'desc' => 'Mengatur pengguna, master data, integrasi SAP, dan semua menu.',
            'permissions' => ['*'],
        ],
        'manajer' => [
            'label' => 'Manajer Gudang',
            'desc' => 'Memantau dasbor dan KPI, menyetujui opname, recall, dan perubahan status stok.',
            'permissions' => ['dashboard', 'master', 'inbound', 'outbound', 'stock', 'stock.status', 'count', 'count.approve', 'trace', 'sap', 'guide', 'impl.manage', 'hh'],
        ],
        'supervisor' => [
            'label' => 'Supervisor Gudang',
            'desc' => 'Mengatur tugas harian: alokasi picking, wave, putaway, dan opname.',
            'permissions' => ['dashboard', 'master', 'inbound', 'inbound.manage', 'outbound', 'outbound.manage', 'stock', 'stock.status', 'count', 'trace', 'guide', 'hh'],
        ],
        'inbound' => [
            'label' => 'Admin Inbound',
            'desc' => 'Mengelola dokumen penerimaan dari PO SAP sampai tutup dokumen.',
            'permissions' => ['dashboard', 'inbound', 'inbound.manage', 'stock', 'trace', 'guide'],
        ],
        'outbound' => [
            'label' => 'Admin Outbound',
            'desc' => 'Mengelola SO, alokasi FEFO, manifest, surat jalan, dan POD.',
            'permissions' => ['dashboard', 'outbound', 'outbound.manage', 'stock', 'trace', 'guide'],
        ],
        'qc' => [
            'label' => 'Petugas QC',
            'desc' => 'Memeriksa barang datang, mencatat suhu, dan mengubah status Hold atau Damage.',
            'permissions' => ['dashboard', 'inbound', 'stock', 'stock.status', 'trace', 'guide', 'hh'],
        ],
        'operator' => [
            'label' => 'Operator Handheld',
            'desc' => 'Tally, putaway, pindah lokasi, picking, dan opname lewat handheld (/hh).',
            'permissions' => ['hh', 'guide'],
        ],
        'checker' => [
            'label' => 'Checker',
            'desc' => 'Memeriksa hasil picking dan memuat barang ke kendaraan lewat handheld.',
            'permissions' => ['hh', 'guide', 'outbound'],
        ],
        'sopir' => [
            'label' => 'Sopir',
            'desc' => 'Mengonfirmasi serah terima (POD) di pelanggan lewat handheld.',
            'permissions' => ['hh', 'guide'],
        ],
        'viewer' => [
            'label' => 'Auditor (lihat saja)',
            'desc' => 'Melihat semua laporan tanpa bisa mengubah data.',
            'permissions' => ['dashboard', 'master', 'inbound', 'outbound', 'stock', 'count', 'trace', 'sap', 'guide'],
        ],
    ],

    // Menu samping. 'perm' = kunci izin yang dibutuhkan.
    'menu' => [
        ['label' => 'Dasbor', 'route' => 'dashboard', 'perm' => 'dashboard', 'icon' => '▦'],
        ['label' => 'Master Data', 'icon' => '◫', 'children' => [
            ['label' => 'Barang', 'route' => 'master.items', 'perm' => 'master'],
            ['label' => 'Lokasi', 'route' => 'master.locations', 'perm' => 'master'],
            ['label' => 'Pelanggan & Pemasok', 'route' => 'master.partners', 'perm' => 'master'],
            ['label' => 'Pengguna', 'route' => 'master.users', 'perm' => 'master'],
        ]],
        ['label' => 'Inbound', 'icon' => '⇩', 'children' => [
            ['label' => 'Dokumen Inbound', 'route' => 'inbound.index', 'perm' => 'inbound'],
            ['label' => 'Putaway Logs', 'route' => 'inbound.putaway-logs', 'perm' => 'inbound'],
        ]],
        ['label' => 'Outbound', 'icon' => '⇧', 'children' => [
            ['label' => 'Dokumen Outbound', 'route' => 'outbound.index', 'perm' => 'outbound'],
            ['label' => 'Daftar Picking', 'route' => 'outbound.picking', 'perm' => 'outbound'],
        ]],
        ['label' => 'Inventori', 'icon' => '▤', 'children' => [
            ['label' => 'Stok per LPN', 'route' => 'stock.lpns', 'perm' => 'stock'],
            ['label' => 'Ringkasan Stok', 'route' => 'stock.summary', 'perm' => 'stock'],
            ['label' => 'Stok per Lokasi', 'route' => 'stock.locations', 'perm' => 'stock', 'new' => true],
            ['label' => 'Mutasi Stok', 'route' => 'stock.movements', 'perm' => 'stock'],
            ['label' => 'Stock Opname', 'route' => 'counts.index', 'perm' => 'count'],
            ['label' => 'Lacak Lot & Recall', 'route' => 'trace.index', 'perm' => 'trace', 'new' => true],
        ]],
        ['label' => 'Integrasi SAP', 'route' => 'sap.index', 'perm' => 'sap', 'new' => true, 'icon' => '⇄'],
        ['label' => 'Panduan Pengguna', 'route' => 'guide.index', 'perm' => 'guide', 'new' => true, 'icon' => '?'],
        ['label' => 'Implementasi Cabang', 'route' => 'implementation.index', 'perm' => 'guide', 'new' => true, 'icon' => '✓'],
    ],
];
