@extends('errors.layout', [
    'statusCode' => 403,
    'heading' => 'Akses tidak diizinkan',
    'description' => 'Anda tidak memiliki izin untuk membuka halaman ini. Gunakan halaman yang tersedia untuk akun Anda, atau kembali ke beranda.',
])
