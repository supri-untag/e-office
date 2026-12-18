<?php

return [
    'required' => ':attribute wajib diisi.', 'required_if' => ':attribute wajib diisi untuk tindakan ini.',
    'required_with' => ':attribute wajib diisi.', 'array' => ':attribute harus berupa daftar.', 'boolean' => ':attribute tidak valid.',
    'string' => ':attribute harus berupa teks.', 'integer' => ':attribute harus berupa bilangan bulat.', 'email' => 'Format :attribute tidak valid.',
    'exists' => ':attribute tidak tersedia atau sudah tidak aktif.', 'unique' => ':attribute sudah digunakan.', 'in' => ':attribute tidak valid.',
    'not_in' => ':attribute tidak valid.', 'uuid' => 'Identitas permintaan tidak valid. Muat ulang halaman dan coba kembali.',
    'confirmed' => 'Konfirmasi :attribute tidak sesuai.', 'current_password' => 'Kata sandi saat ini tidak sesuai.', 'distinct' => ':attribute tidak boleh berulang.',
    'date' => 'Format :attribute tidak valid.', 'after_or_equal' => ':attribute harus pada atau setelah :date.', 'regex' => 'Format :attribute tidak sesuai.',
    'file' => ':attribute harus berupa berkas.', 'uploaded' => 'Berkas gagal diunggah. Periksa ukuran berkas dan coba kembali.',
    'mimes' => 'Jenis :attribute harus :values.', 'extensions' => 'Ekstensi :attribute harus :values.', 'present' => ':attribute harus disertakan.',
    'min' => ['string' => ':attribute minimal :min karakter.', 'numeric' => ':attribute minimal :min.', 'array' => 'Pilih minimal :min :attribute.', 'file' => ':attribute minimal :min KB.'],
    'max' => ['string' => ':attribute maksimal :max karakter.', 'numeric' => ':attribute maksimal :max.', 'array' => ':attribute maksimal :max pilihan.', 'file' => 'Ukuran :attribute maksimal :max KB.'],
    'between' => ['numeric' => ':attribute harus antara :min dan :max.'],
    'password' => ['letters' => 'Kata sandi harus mengandung huruf.', 'numbers' => 'Kata sandi harus mengandung angka.'],
    'attributes' => ['subject' => 'Perihal', 'body' => 'Isi pengantar / catatan', 'email' => 'Alamat email', 'name' => 'Nama', 'password' => 'Kata sandi', 'current_password' => 'Kata sandi saat ini', 'recipient_ids' => 'Penerima', 'recipient_ids.*' => 'Penerima', 'position_ids' => 'Jabatan', 'recipients' => 'Penerima disposisi', 'recipients.*.actions' => 'Tindakan', 'recipients.*.actions.*' => 'Tindakan', 'attachments.*' => 'Lampiran', 'attachments' => 'Lampiran', 'category' => 'Kategori', 'number' => 'Nomor surat', 'letter_date' => 'Tanggal surat', 'received_at' => 'Waktu terima', 'external_sender' => 'Asal surat', 'unit_id' => 'Unit', 'role_ids' => 'Peran', 'code' => 'Kode', 'instruction' => 'Instruksi', 'action' => 'Tindakan'],
];
