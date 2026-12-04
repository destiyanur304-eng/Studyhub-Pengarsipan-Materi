<?php

function processLogin($pdo)
{
    // Memproses login hanya ketika formulir dikirim
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return null;
    }

    // 1. Validasi CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'] ?? '',
            $_POST['csrf_token']
        )
    ) {
        return "Permintaan tidak valid. Silakan coba lagi.";
    }

    // 2. Mengambil input login
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        return "Username dan password wajib diisi.";
    }

    // 3. Memeriksa akun Admin dari tabel users
    $queryAdmin = $pdo->prepare(
        "SELECT id, nama, username, password, role, prodi_id
         FROM users
         WHERE username = ?
         LIMIT 1"
    );

    $queryAdmin->execute([$username]);
    $admin = $queryAdmin->fetch(PDO::FETCH_ASSOC);

    if ($admin) {

        // Memastikan akun memiliki role Admin
        if ($admin['role'] !== 'admin') {
            return "Akun tidak memiliki hak akses Admin.";
        }

        // Memeriksa password Admin
        if (!password_verify($password, $admin['password'])) {
            return "Username atau password salah.";
        }

        // Memastikan Admin memiliki program studi
        if (empty($admin['prodi_id'])) {
            return "Akun Admin belum terhubung dengan program studi.";
        }

        // Membuat session Admin
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $admin['id'],
            'nama' => $admin['nama'],
            'username' => $admin['username'],
            'role' => 'admin',
            'npm' => null,
            'prodi_id' => (int) $admin['prodi_id'],
            'semester' => null
        ];

        unset($_SESSION['csrf_token']);

        redirect('/index.php');
    }

    // 4. Memeriksa akun Mahasiswa dari tabel mahasiswa
    $queryMahasiswa = $pdo->prepare(
        "SELECT id, nama, npm, username, password,
                prodi_id, semester
         FROM mahasiswa
         WHERE username = ?
         LIMIT 1"
    );

    $queryMahasiswa->execute([$username]);
    $mahasiswa = $queryMahasiswa->fetch(PDO::FETCH_ASSOC);

    if ($mahasiswa) {

        // Memeriksa password Mahasiswa
        if (!password_verify($password, $mahasiswa['password'])) {
            return "Username atau password salah.";
        }

        // Membuat session Mahasiswa
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $mahasiswa['id'],
            'nama' => $mahasiswa['nama'],
            'username' => $mahasiswa['username'],
            'role' => 'mahasiswa',
            'npm' => $mahasiswa['npm'],
            'prodi_id' => (int) $mahasiswa['prodi_id'],
            'semester' => (int) $mahasiswa['semester']
        ];

        unset($_SESSION['csrf_token']);

        redirect('/index.php');
    }

    // 5. Jika username tidak ditemukan
    return "Username atau password salah.";
}