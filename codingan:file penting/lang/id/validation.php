<?php

return [
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi untuk peran ini.',
    'email' => 'Format :attribute tidak valid.',
    'unique' => ':attribute sudah terdaftar.',
    'integer' => ':attribute harus berupa angka bulat.',
    'array' => 'Format :attribute tidak valid.',
    'in' => ':attribute tidak valid.',
    'date_format' => 'Format :attribute tidak valid.',
    'after_or_equal' => ':attribute tidak boleh sebelum hari ini.',
    'min' => ['numeric' => ':attribute minimal :min.', 'string' => ':attribute minimal :min karakter.'],
    'max' => ['numeric' => ':attribute maksimal :max.', 'string' => ':attribute maksimal :max karakter.'],
    'attributes' => [
        'nama' => 'Nama', 'email' => 'Email', 'no_telp' => 'Nomor telepon', 'password' => 'Kata sandi',
        'role' => 'Peran', 'kode_petugas' => 'Kode petugas', 'identitas' => 'Email atau nomor telepon',
        'tgl_kunjungan' => 'Tanggal kunjungan', 'jumlah_orang' => 'Jumlah pengunjung', 'produk' => 'Produk UMKM',
    ],
];
