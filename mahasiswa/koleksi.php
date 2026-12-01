<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../controllers/arsipController.php';
require_once __DIR__ . '/../controllers/koleksiPribadiController.php';

requireRole('mahasiswa');

$arsipCtrl = new ArsipController($pdo);
$koleksiCtrl = new KoleksiPribadiController($pdo);

// Mengambil profil mahasiswa
$profil = $arsipCtrl->profil($_SESSION['user']['id']);

if (!$profil) {
    die('Data mahasiswa tidak ditemukan.');
}

$mahasiswaId = (int) $profil['id'];

// Menyiapkan token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Memproses upload dan penghapusan file
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'upload') {

        $hasil = $koleksiCtrl->uploadFile(
            $mahasiswaId,
            $_FILES['file'] ?? []
        );

        setFlash(
            $hasil['pesan'],
            $hasil['status'] ? 'success' : 'error'
        );

    } elseif ($aksi === 'hapus') {

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id <= 0) {

            setFlash('ID file tidak valid.', 'error');

        } else {

            $berhasil = $koleksiCtrl->hapusFile($id, $mahasiswaId);

            setFlash(
                $berhasil ? 'File berhasil dihapus.' : 'File gagal dihapus.',
                $berhasil ? 'success' : 'error'
            );
        }
    }

    redirect('/mahasiswa/koleksi.php');
}

// Mengambil daftar koleksi mahasiswa
$koleksi = $koleksiCtrl->daftarKoleksi($mahasiswaId);

$flash = getFlash();

$pageTitle = 'Koleksi Pribadi';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="app-container">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">

        <!-- Topbar -->
        <div class="topbar">
            <div>
                <h1>Koleksi Pribadi</h1>
                <p>
                    Simpan dokumen perkuliahan milikmu agar lebih mudah
                    dikelola dan diakses kembali.
                </p>
            </div>
        </div>

        <!-- Notifikasi -->
        <?php if ($flash): ?>
            <div class="alert <?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <!-- Upload File Pribadi -->
        <section class="content-card">

            <h2>Upload File Pribadi</h2>

            <p class="info-text">
                Format yang didukung: PDF, Word, PowerPoint,
                Excel, dan TXT. Maksimal ukuran file 10 MB.
            </p>

            <form method="POST"
                enctype="multipart/form-data"
                class="upload-form">

                <input type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']); ?>">

                <input type="hidden"
                    name="aksi"
                    value="upload">

                <div class="form-group">

                    <label for="file">Pilih File</label>

                    <div class="upload-input-row">

                        <input
                            type="file"
                            name="file"
                            id="file"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt"
                            required
                        >

                        <button type="submit" class="btn-primary">
                            Upload File
                        </button>

                    </div>

                </div>

            </form>

        </section>

        <!-- Daftar File Tersimpan -->
        <section class="content-card">

            <h2><?= count($koleksi); ?> File Tersimpan</h2>

            <p class="info-text">
                Daftar dokumen pribadi yang kamu unggah.
            </p>

            <?php if (count($koleksi) > 0): ?>

                <div class="file-list">

                    <?php foreach ($koleksi as $k): ?>

                        <div class="file-row">

                            <div class="file-icon">
                                <?= icon('file'); ?>
                            </div>

                            <div class="file-name">

                                <strong>
                                    <?= e($k['nama_file_asli']); ?>
                                </strong>

                                <small>
                                    <?= e(strtoupper($k['jenis_berkas'])); ?>
                                    &middot;
                                    <?= number_format(
                                        $k['ukuran_file'] / 1024,
                                        1,
                                        ',',
                                        '.'
                                    ); ?> KB
                                </small>

                                <small>
                                    Diunggah:
                                    <?= formatWaktu($k['diunggah_pada']); ?>
                                </small>

                            </div>

                            <a class="btn-secondary"
                               href="unduh_koleksi.php?id=<?= (int) $k['id']; ?>">
                                Unduh
                            </a>

                            <form method="POST"
                                  onsubmit="return confirm('Yakin ingin menghapus file ini?');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e($_SESSION['csrf_token']); ?>">

                                <input type="hidden"
                                       name="aksi"
                                       value="hapus">

                                <input type="hidden"
                                       name="id"
                                       value="<?= (int) $k['id']; ?>">

                                <button type="submit" class="btn-danger">
                                    Hapus
                                </button>

                            </form>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <div>
                        <?= icon('folder'); ?>
                    </div>

                    <strong>Belum Ada Koleksi Pribadi</strong>

                    <p>
                        File yang kamu unggah akan muncul di halaman ini.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>