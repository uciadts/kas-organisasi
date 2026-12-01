<?php
// Menyajikan file bukti dari folder upload (di luar folder web).
$folder = getenv('UPLOAD_DIR') ?: '/var/www/uploads';
$nama = $_GET['f'] ?? '';

// Hanya nama acak buatan aplikasi yang diterima, sehingga path seperti ../ ditolak.
if (!is_string($nama) || !preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/D', $nama, $m)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$path = $folder . '/' . $nama;
if (!is_file($path)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$tipe = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'][$m[1]];
header('Content-Type: ' . $tipe);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="bukti-' . $nama . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
