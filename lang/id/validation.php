<?php

// Pesan validasi bahasa Indonesia. Hanya aturan yang dipakai di Pan Store;
// aturan lain otomatis memakai bahasa Inggris (APP_FALLBACK_LOCALE=en).

return [
    'accepted' => ':attribute harus disetujui.',
    'array' => ':attribute tidak valid.',
    'boolean' => ':attribute harus ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'email' => 'Format :attribute tidak valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'file' => ':attribute harus berupa file.',
    'gte' => [
        'numeric' => ':attribute tidak boleh lebih kecil dari :value.',
        'string' => ':attribute minimal :value karakter.',
    ],
    'image' => ':attribute harus berupa gambar.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'file' => 'Ukuran :attribute maksimal :max KB.',
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
        'array' => ':attribute maksimal :max item.',
    ],
    'mimes' => ':attribute harus berformat: :values.',
    'min' => [
        'file' => 'Ukuran :attribute minimal :min KB.',
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
        'array' => ':attribute minimal :min item.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi.',
    'string' => ':attribute tidak valid.',
    'unique' => ':attribute sudah dipakai.',
    'uploaded' => ':attribute gagal diunggah.',

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'password',
        'role' => 'peran',
        'image' => 'gambar',
        'game_id' => 'game',
        'sku' => 'kode produk',
        'cost_price' => 'harga modal',
        'price' => 'harga jual',
        'status' => 'status',
        'note' => 'catatan',
        'user_id' => 'User ID',
        'server_id' => 'Server ID',
        'product_id' => 'nominal',
        'customer_contact' => 'kontak',
    ],
];