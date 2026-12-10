<?php
declare(strict_types=1);

return [
    'title' => 'Kategori Buku',
    'singular' => 'Kategori',
    'subtitle' => 'Kelola kategori pengelompokan buku.',
    'slug' => 'kategori',
    'menu' => 'kategori',
    'table' => 'kategori',
    'fk_column' => 'kategori_id',
    'permission' => 'kategori',
    'search_columns' => ['nama'],
    'search_placeholder' => 'Cari nama kategori...',
    'fields' => [
        'nama' => [
            'label' => 'Nama Kategori',
            'required' => true,
            'unique' => true,
            'max' => 100,
        ],
    ],
];
