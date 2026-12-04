<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

// Mengambil ID program studi berdasarkan akun Admin yang sedang login
$prodiId = (int) ($_SESSION['user']['prodi_id'] ?? 0);

// Memastikan akun Admin sudah terhubung dengan program studi
if ($prodiId <= 0) {
    die('Akun Admin belum terhubung dengan program studi.');
}

// Membuat token CSRF jika belum tersedia
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Proses hapus ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_ulasan'])) {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        die('Permintaan tidak valid.');
    }

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($id) {
        // Menghapus ulasan hanya jika materi tersebut berasal dari prodi Admin
        $stmt = $pdo->prepare("
            DELETE u
            FROM ulasan_materi u
            JOIN materi m ON u.materi_id = m.id
            JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
            WHERE u.id = ?
              AND mk.prodi_id = ?
        ");
        $stmt->execute([$id, $prodiId]);
    }

//mengarahkan kmbli ke ulasan.php
    header('Location: ulasan.php');
    exit;
}

// Mengambil seluruh data ulasan sesuai program studi Admin
$stmt = $pdo->prepare("
    SELECT
        u.id,
        u.rating,
        u.komentar,
        u.dibuat_pada,
        mh.nama AS nama_mahasiswa,
        m.judul AS judul_materi
    FROM ulasan_materi u
    JOIN mahasiswa mh ON u.mahasiswa_id = mh.id
    JOIN materi m ON u.materi_id = m.id
    JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
    WHERE mk.prodi_id = ?
    ORDER BY u.dibuat_pada DESC
");

$stmt->execute([$prodiId]);
$ulasan = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Kelola Ulasan Mahasiswa';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-container">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Kelola Ulasan Mahasiswa</h1>
                <p>Lihat dan kelola ulasan mahasiswa terhadap materi perkuliahan.</p>
            </div>

            <div class="user-info">
                <?= e($_SESSION['user']['nama']); ?>
            </div>
        </div>
<!--daftar ulasan mhs-->
        <section class="content-card">

            <div class="section-header">
                <div>
                    <h2>Daftar Ulasan</h2>
                    <p class="info-text">
                        Total <?= count($ulasan); ?> ulasan mahasiswa.
                    </p>
                </div>
            </div>

            <?php if (empty($ulasan)): ?>

                <p class="info-text">Belum ada ulasan dari mahasiswa.</p>

            <?php else: ?>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Mahasiswa</th>
                                <th>Materi</th>
                                <th>Rating</th>
                                <th>Komentar</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($ulasan as $index => $item): ?>
                                <tr>
                                    <td><?= $index + 1; ?></td>

                                    <td>
                                        <?= e($item['nama_mahasiswa']); ?>
                                    </td>

                                    <td>
                                        <?= e($item['judul_materi']); ?>
                                    </td>
                        <!--menmpilkan skor rating materi dlm skala per 5-->
                                    <td>
                                        <?= (int) $item['rating']; ?>/5
                                    </td>
                        <!--mnmpilkn komntr jika ada-->
                                    <td>
                                        <?= $item['komentar'] !== null && trim($item['komentar']) !== ''
                                            ? e($item['komentar'])
                                            : '<span class="info-text">Tidak ada komentar</span>'; ?>
                                    </td>

                                    <td>
                                        <?= e(formatWaktu($item['dibuat_pada'])); ?>
                                    </td>
                        <!--form hpus ulasan berdasarkan id-->
                                    <td>
                                        <form method="POST" action="ulasan.php">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $item['id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="hapus_ulasan"
                                                class="btn-danger"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </section>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>