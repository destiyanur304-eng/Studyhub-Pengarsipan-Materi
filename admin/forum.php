<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Proses penghapusan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        die('Permintaan tidak valid.');
    }

    // Menghapus postingan
    if (isset($_POST['hapus_postingan'])) {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id) {
            $stmt = $pdo->prepare(
                "DELETE FROM forum_postingan WHERE id = ?"
            );
            $stmt->execute([$id]);
        }

        header('Location: forum.php');
        exit;
    }

    // Menghapus balasan
    if (isset($_POST['hapus_balasan'])) {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id) {
            $stmt = $pdo->prepare(
                "DELETE FROM forum_balasan WHERE id = ?"
            );
            $stmt->execute([$id]);
        }

        header('Location: forum.php');
        exit;
    }
}

// Mengambil seluruh postingan
$stmt = $pdo->query("
    SELECT
        p.id,
        p.mahasiswa_id,
        p.judul,
        p.isi,
        p.kategori,
        p.status,
        p.dibuat_pada,
        mh.nama AS nama_penulis,
        mk.nama_mk,
        (
            SELECT COUNT(*)
            FROM forum_balasan b
            WHERE b.postingan_id = p.id
        ) AS jumlah_balasan
    FROM forum_postingan p
    JOIN mahasiswa mh ON p.mahasiswa_id = mh.id
    LEFT JOIN mata_kuliah mk ON p.mata_kuliah_id = mk.id
    ORDER BY p.dibuat_pada DESC
");

$postingan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil seluruh balasan
$stmt = $pdo->query("
    SELECT
        b.id,
        b.postingan_id,
        b.mahasiswa_id,
        b.isi,
        b.dibuat_pada,
        mh.nama AS nama_penulis
    FROM forum_balasan b
    JOIN mahasiswa mh ON b.mahasiswa_id = mh.id
    ORDER BY b.dibuat_pada ASC
");

$semuaBalasan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengelompokkan balasan berdasarkan postingan
$balasanPerPostingan = [];

foreach ($semuaBalasan as $balasan) {
    $balasanPerPostingan[$balasan['postingan_id']][] = $balasan;
}

// Menghitung total balasan
$totalBalasan = count($semuaBalasan);

$pageTitle = 'Kelola Forum Diskusi';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-container">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">

        <!-- Bagian Atas -->
        <div class="topbar">
            <div>
                <h1>Kelola Forum Diskusi</h1>
                <p>Lihat dan kelola postingan serta balasan mahasiswa.</p>
            </div>

            <div class="user-info">
                <?= e($_SESSION['user']['nama']); ?>
            </div>
        </div>

        <!-- Ringkasan Forum -->
        <section class="stats-container">

            <div class="stat-card">
                <div class="stat-icon">
                    <?= icon('chat'); ?>
                </div>
                <div class="stat-info">
                    <h3>Total Postingan</h3>
                    <p><?= count($postingan); ?></p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <?= icon('chat'); ?>
                </div>
                <div class="stat-info">
                    <h3>Total Balasan</h3>
                    <p><?= $totalBalasan; ?></p>
                </div>
            </div>

        </section>

        <!-- Daftar Postingan -->
        <section class="content-card">

            <div class="section-header">
                <div>
                    <h2>Daftar Postingan Forum</h2>
                    <p class="info-text">
                        Seluruh postingan diskusi mahasiswa.
                    </p>
                </div>
            </div>

            <?php if (empty($postingan)): ?>

                <p class="info-text">
                    Belum ada postingan forum diskusi.
                </p>

            <?php else: ?>

                <div style="display: flex; flex-direction: column; gap: 20px;">

                    <?php foreach ($postingan as $item): ?>

                        <?php
                        // Label kategori
                        $kategoriList = [
                            'tanya_jawab' => 'Tanya Jawab / Konsultasi Materi',
                            'request_materi' => 'Request Materi Baru',
                            'review_materi' => 'Review Materi'
                        ];

                        $labelKategori = $kategoriList[$item['kategori']]
                            ?? $item['kategori'];

                        // Label status
                        $statusList = [
                            'terbuka' => 'Terbuka',
                            'selesai' => 'Selesai'
                        ];

                        $labelStatus = $statusList[$item['status']]
                            ?? $item['status'];

                        $balasanItem = $balasanPerPostingan[$item['id']] ?? [];
                        ?>

                        <!-- mengubah kolom kedua menjadi garis -->
                        <article class="thread-post" style="border: 1px solid var(--border); border-radius: 10px; padding: 18px;"> 

                            <!-- Informasi Postingan -->
                            <div class="file-row" style="padding: 0; border: 0; align-items: flex-start;">

                                <div class="file-icon">
                                    <?= icon('chat'); ?>
                                </div>

                                <div class="file-name">

                                    <!-- Judul, Status, dan Tombol Hapus -->
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">

                                        <strong><?= e($item['judul']); ?></strong>

                                        <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">

                                            <span class="file-badge status-<?= e($item['status']); ?>">
                                                <?= e($labelStatus); ?>
                                            </span>

                                            <form method="POST" action="forum.php">
                                                <input type="hidden" name="csrf_token"
                                                    value="<?= e($_SESSION['csrf_token']); ?>">

                                                <input type="hidden" name="id"
                                                    value="<?= (int) $item['id']; ?>">

                                                <button
                                                    type="submit"
                                                    name="hapus_postingan"
                                                    value="1"
                                                    class="btn-danger"
                                                >
                                                    Hapus
                                                </button>
                                            </form>

                                        </div>

                                    </div>

                                    <small>
                                        <?= e($item['nama_penulis']); ?>
                                        &middot;
                                        <?= e(formatWaktu($item['dibuat_pada'])); ?>
                                        &middot;
                                        <?= e($item['nama_mk'] ?: 'Umum'); ?>
                                        &middot;
                                        <?= (int) $item['jumlah_balasan']; ?> tanggapan
                                    </small>

                                    <small>
                                        <?= e($labelKategori); ?>
                                    </small>

                                </div>

                            </div>

                            <!-- Isi Diskusi -->
                            <div style="margin-top: 16px;">

                                <h3>Isi Diskusi</h3>

                                <div class="thread-isi">
                                    <?= nl2br(e($item['isi'])); ?>
                                </div>

                            </div>

                            <hr style="border: 0; border-top: 1px solid var(--border); margin: 20px 0;">

                            <!-- Balasan Mahasiswa -->
                            <section>

                                <h2>Tanggapan (<?= count($balasanItem); ?>)</h2>

                                <?php if (!empty($balasanItem)): ?>

                                    <div class="review-list">

                                        <?php foreach ($balasanItem as $balasan): ?>

                                            <article class="review-item">

                                                <div class="review-avatar">
                                                    <?= e(mb_strtoupper(
                                                        mb_substr($balasan['nama_penulis'], 0, 1, 'UTF-8')
                                                    )); ?>
                                                </div>

                                                <div class="review-body">

                                                    <div class="review-head">

                                                        <strong>
                                                            <?= e($balasan['nama_penulis']); ?>
                                                        </strong>

                                                        <?php if (
                                                            (int) $balasan['mahasiswa_id'] ===
                                                            (int) $item['mahasiswa_id']
                                                        ): ?>
                                                            <small>Penanya</small>
                                                        <?php endif; ?>

                                                    </div>

                                                    <p>
                                                        <?= nl2br(e($balasan['isi'])); ?>
                                                    </p>

                                                    <small>
                                                        <?= e(formatWaktu($balasan['dibuat_pada'])); ?>
                                                    </small>

                                                    <!-- Tombol Hapus Balasan -->
                                                    <form method="POST" action="forum.php"
                                                        class="review-aksi">

                                                        <input type="hidden" name="csrf_token"
                                                            value="<?= e($_SESSION['csrf_token']); ?>">

                                                        <input type="hidden" name="id"
                                                            value="<?= (int) $balasan['id']; ?>">

                                                        <button
                                                            type="submit"
                                                            name="hapus_balasan"
                                                            value="1"
                                                            class="btn-danger"
                                                        >
                                                            Hapus Balasan
                                                        </button>

                                                    </form>

                                                </div>

                                            </article>

                                        <?php endforeach; ?>

                                    </div>

                                <?php else: ?>

                                    <p class="info-text">
                                        Belum ada tanggapan.
                                    </p>

                                <?php endif; ?>

                            </section>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>