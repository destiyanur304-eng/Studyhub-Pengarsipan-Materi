<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../controllers/dashboardController.php';

requireRole('admin');

// Mengambil ID program studi berdasarkan akun Admin yang sedang login
$prodiId = (int) ($_SESSION['user']['prodi_id'] ?? 0);

// Memastikan akun Admin sudah terhubung dengan program studi
if ($prodiId <= 0) {
    die('Akun Admin belum terhubung dengan program studi.');
}

// Membuat objek DashboardController
$controller = new DashboardController($pdo);

// Mengambil statistik dashboard sesuai program studi Admin
$stats = $controller->getAdminStats($prodiId);

$pageTitle = 'Dashboard Admin';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="app-container">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Dashboard Admin</h1>
                <p>Selamat datang di halaman pengelolaan StudyHub.</p>
            </div>

            <div class="user-info">
                <?= e($_SESSION['user']['nama']); ?>
            </div>
        </div>

        <!-- Sambutan Admin -->
        <section class="welcome-card">
            <h2>Selamat Datang, Admin!</h2>

            <p>
                Kelola data mahasiswa, mata kuliah, materi,
                dan kategori perkuliahan melalui sistem StudyHub.
            </p>
        </section>

        <!-- Statistik Utama -->
        <section class="stats-container">

            <div class="stat-card">
                <div class="stat-icon">
                    <?= icon('users'); ?>
                </div>

                <div class="stat-info">
                    <h3>Data Mahasiswa</h3>
                    <p><?= e($stats['mahasiswa']); ?></p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <?= icon('book'); ?>
                </div>

                <div class="stat-info">
                    <h3>Mata Kuliah</h3>
                    <p><?= e($stats['matakuliah']); ?></p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">
                    <?= icon('file'); ?>
                </div>

                <div class="stat-info">
                    <h3>Materi Perkuliahan</h3>
                    <p><?= e($stats['materi']); ?></p>
                </div>
            </div>

        </section>

        <!-- Ringkasan Ulasan -->
        <section class="content-card">
            <h2>Ulasan Mahasiswa</h2>

            <p class="info-text">
                Pantau ulasan dan penilaian mahasiswa terhadap
                materi perkuliahan yang tersedia di StudyHub.
            </p>

            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <?= icon('file'); ?>
                    </div>

                    <div class="stat-info">
                        <h3>Total Ulasan</h3>
                        <p><?= e($stats['ulasan']); ?></p>
                    </div>
                </div>
            </div>

            <a href="ulasan.php" class="btn-primary">
                Lihat dan Kelola Ulasan &rarr;
            </a>
        </section>

        <!-- Ringkasan Forum Diskusi -->
        <section class="content-card">
            <h2>Forum Diskusi</h2>

            <p class="info-text">
                Pantau aktivitas diskusi mahasiswa, termasuk
                postingan dan tanggapan dalam forum.
            </p>

            <div class="stats-container">

                <div class="stat-card">
                    <div class="stat-icon green">
                        <?= icon('chat'); ?>
                    </div>

                    <div class="stat-info">
                        <h3>Total Postingan</h3>
                        <p><?= e($stats['postingan']); ?></p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <?= icon('chat'); ?>
                    </div>

                    <div class="stat-info">
                        <h3>Total Tanggapan</h3>
                        <p><?= e($stats['balasan']); ?></p>
                    </div>
                </div>

            </div>

            <a href="forum.php" class="btn-primary">
                Lihat dan Kelola Forum &rarr;
            </a>
        </section>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>