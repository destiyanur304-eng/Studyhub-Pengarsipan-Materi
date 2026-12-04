<?php

require_once __DIR__ . '/database.php';

// Daftar akun Admin StudyHub
$daftarAdmin = [
    [
        'nama' => 'Admin MI',
        'username' => 'admin',
        'password' => 'admin123',
        'role' => 'admin',
        'prodi_id' => 1
    ],
    [
        'nama' => 'Admin IK',
        'username' => 'admin_ik',
        'password' => 'ik12345',
        'role' => 'admin',
        'prodi_id' => 2
    ],
    [
        'nama' => 'Admin SI',
        'username' => 'admin_si',
        'password' => 'si12345',
        'role' => 'admin',
        'prodi_id' => 3
    ]
];

try {

    $pdo->beginTransaction();

    // Memeriksa username yang sudah tersedia
    $cek = $pdo->prepare(
        "SELECT id FROM users
         WHERE username = ?
         LIMIT 1"
    );

    // Menambahkan akun Admin
    $tambah = $pdo->prepare(
        "INSERT INTO users
            (nama, username, password, role, prodi_id)
         VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($daftarAdmin as $admin) {

        $cek->execute([$admin['username']]);

        // Jika akun sudah ada, tidak dibuat ulang
        if ($cek->fetch()) {

            echo "Akun {$admin['username']} sudah tersedia.<br>";

            continue;
        }

        // Mengamankan password sebelum disimpan
        $passwordHash = password_hash(
            $admin['password'],
            PASSWORD_DEFAULT
        );

        $tambah->execute([
            $admin['nama'],
            $admin['username'],
            $passwordHash,
            $admin['role'],
            $admin['prodi_id']
        ]);

        echo "Akun {$admin['username']} berhasil dibuat.<br>";
    }

    $pdo->commit();

    echo "<br>Setup akun Admin StudyHub selesai.";

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Gagal membuat akun Admin: " . $e->getMessage());
}