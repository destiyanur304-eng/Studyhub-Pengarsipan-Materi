<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../controllers/arsipController.php';

requireRole('mahasiswa');

// Menghubungkan halaman dengan controller arsip.
$ctrl = new ArsipController($pdo);

// Mengambil profil mahasiswa yang sedang login.
$profil = $ctrl->profil($_SESSION['user']['id']);

if (!$profil) {
    die('Data mahasiswa tidak ditemukan.');
}

$mahasiswaId = (int) $profil['id'];
$prodiId = (int) $profil['prodi_id'];

// Menyiapkan token CSRF untuk keamanan form.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Memproses penghapusan materi dari daftar favorit.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_favorit'])) {

    // Memeriksa kesesuaian token CSRF.
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Permintaan tidak valid.');
    }

    $materiId = filter_var($_POST['materi_id'] ?? null, FILTER_VALIDATE_INT);

    if ($materiId === false || $materiId === null || $materiId <= 0) {
        die('ID materi tidak valid.');
    }

    // Menghapus materi dari daftar favorit.
    if ($_POST['aksi_favorit'] === 'hapus') {
        $ctrl->hapusFavorit($mahasiswaId, $materiId);
    }

    // Memuat ulang halaman setelah penghapusan.
    header('Location: favorit.php');
    exit;
}

// Mengambil seluruh materi favorit milik mahasiswa.
$favorit = $ctrl->favoritMahasiswa($mahasiswaId, $prodiId);

$pageTitle = 'Materi Favorit';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="app-container">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">

        <!-- Topbar -->
        <div class="topbar">
            <div>
                <h1>Materi Favorit</h1>
                <p><?= e($profil['nama_prodi']); ?></p>
            </div>
        </div>

        <!-- Konten Materi Favorit -->
        <div class="content-card">

            <h2><?= count($favorit); ?> Materi Tersimpan</h2>

            <p class="info-text">
                Berikut merupakan daftar materi perkuliahan yang
                kamu tandai sebagai favorit.
            </p>

            <?php if (count($favorit) > 0): ?>

                <div class="file-list">

                    <?php foreach ($favorit as $b): ?>

                        <div class="file-row">

                            <!-- Informasi materi dan tautan untuk membukanya. -->
                            <a class="file-row-link"
                               href="buka.php?id=<?= (int) $b['id']; ?>">

                                <div class="file-icon">
                                    <?= icon('file'); ?>
                                </div>

                                <div class="file-name">
                                    <strong><?= e($b['judul']); ?></strong>

                                    <small>
                                        <?= e($b['nama_mk']); ?> &middot;
                                        Semester <?= e($b['semester']); ?>
                                    </small>
                                </div>

                                <!-- Menampilkan rating materi. -->
                                <span class="file-rating">
                                    <?php if (!empty($b['jumlah_ulasan'])): ?>
                                        <span class="star on">&#9733;</span>
                                        <b><?= e(formatRating($b['rata_rating'])); ?></b>
                                        <small>(<?= (int) $b['jumlah_ulasan']; ?>)</small>
                                    <?php else: ?>
                                        <small>Belum ada rating</small>
                                    <?php endif; ?>
                                </span>

                                <span class="file-badge">
                                    <?= e($b['kategori']); ?>
                                </span>

                                <span class="file-badge">
                                    <?= e($b['jenis_berkas']); ?>
                                </span>

                            </a>

                            <!-- Tombol untuk menghapus materi dari Favorit. -->
                            <form method="POST" class="favorite-form">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($_SESSION['csrf_token']); ?>">

                                <input type="hidden" name="materi_id"
                                       value="<?= (int) $b['id']; ?>">

                                <button type="submit"
                                        name="aksi_favorit"
                                        value="hapus"
                                        class="favorite-button is-favorite"
                                        aria-label="Hapus dari favorit"
                                        title="Hapus dari favorit">
                                    &#9829;
                                </button>

                            </form>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <!-- Pesan ketika belum ada materi favorit. -->
                <div class="empty-state">
                    Belum ada materi favorit.

                    <p>
                        Silakan jelajahi arsip materi dan tekan ikon hati
                        untuk menyimpan materi favoritmu.
                    </p>

                    <a href="arsip.php" class="btn-secondary">
                        Jelajahi Arsip Materi
                    </a>
                </div>

            <?php endif; ?>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>