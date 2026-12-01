<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../controllers/arsipController.php';
require_once __DIR__ . '/../controllers/koleksiPribadiController.php';

// Memastikan pengguna yang mengakses adalah mahasiswa
requireRole('mahasiswa');

$arsipCtrl = new ArsipController($pdo);
$koleksiCtrl = new KoleksiPribadiController($pdo);

// Mengambil profil mahasiswa yang sedang login
$profil = $arsipCtrl->profil($_SESSION['user']['id']);

if (!$profil) {
    http_response_code(404);
    exit('Data mahasiswa tidak ditemukan.');
}

$mahasiswaId = (int) $profil['id'];

// Memeriksa ID file
$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if ($id === false || $id === null || $id <= 0) {
    http_response_code(400);
    exit('ID file tidak valid.');
}

// Mengambil file berdasarkan ID dan pemiliknya
$file = $koleksiCtrl->fileUntukUnduh($id, $mahasiswaId);

if (!$file) {
    http_response_code(404);
    exit('File tidak ditemukan atau kamu tidak memiliki akses.');
}

$data = $file['data'];
$path = $file['path'];

// Memastikan file masih tersedia
if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('File tidak tersedia.');
}

// Menyiapkan nama file untuk proses unduhan
$namaFile = basename($data['nama_file_asli']);

// Mengirim file sebagai unduhan
header('Content-Description: File Transfer');
header('Content-Type: ' . $data['mime_type']);
header(
    'Content-Disposition: attachment; filename="'
    . addcslashes($namaFile, '"\\')
    . '"; filename*=UTF-8\'\''
    . rawurlencode($namaFile)
);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($path);
exit;