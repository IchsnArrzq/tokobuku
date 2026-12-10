<?php
declare(strict_types=1);

return [
    'title' => 'Data Penerbit',
    'singular' => 'Penerbit',
    'subtitle' => 'Kelola daftar penerbit buku beserta kotanya.',
    'slug' => 'penerbit',
    'menu' => 'penerbit',
    'table' => 'penerbit',
    'fk_column' => 'penerbit_id',
    'permission' => 'penerbit',
    'search_columns' => ['nama', 'kota'],
    'search_placeholder' => 'Cari nama penerbit atau kota...',
    'fields' => [
        'nama' => [
            'label' => 'Nama Penerbit',
            'required' => true,
            'unique' => false,
            'max' => 100,
        ],
        'kota' => [
            'label' => 'Kota',
            'required' => false,
            'unique' => false,
            'max' => 100,
        ],
    ],
];
