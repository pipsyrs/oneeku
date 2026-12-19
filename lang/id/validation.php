<?php

return [
    'required' => ':Attribute wajib diisi.',
    'required_with' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'integer' => ':Attribute harus berupa angka.',
    'boolean' => ':Attribute tidak valid.',
    'email' => ':Attribute harus berupa alamat email yang benar.',
    'unique' => ':Attribute sudah dipakai.',
    'confirmed' => 'Pengulangan :attribute tidak sama.',
    'current_password' => 'Password saat ini salah.',
    'enum' => 'Pilihan :attribute tidak tersedia.',
    'in' => 'Pilihan :attribute tidak tersedia.',
    'regex' => 'Format :attribute tidak benar.',
    'between' => [
        'numeric' => ':Attribute harus antara :min dan :max.',
    ],
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
    ],
    'attributes' => [
        'name' => 'nama',
        'current_password' => 'password saat ini',
        'number' => 'nomor episode',
        'title' => 'judul',
        'provider' => 'sumber video',
        'source' => 'URL video',
        'credit' => 'pemilik video',
        'synopsis' => 'sinopsis',
        'imdb_id' => 'ID IMDb',
        'q' => 'kata kunci',
    ],
];
