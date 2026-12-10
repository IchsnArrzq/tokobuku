<?php
declare(strict_types=1);

return [
    'title' => 'Data Penulis',
    'singular' => 'Penulis',
    'subtitle' => 'Kelola daftar penulis buku.',
    'slug' => 'penulis',
    'menu' => 'penulis',
    'table' => 'penulis',
    'fk_column' => 'penulis_id',
    'permission' => 'penulis',
    'search_columns' => ['nama'],
    'search_placeholder' => 'Cari nama penulis...',
    'fields' => [
        'nama' => [
            'label' => 'Nama Penulis',
            'required' => true,
            'unique' => false,
            'max' => 100,
        ],
    ],
];
