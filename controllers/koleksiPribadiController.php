<?php

require_once __DIR__ . '/../models/KoleksiPribadi.php';

class KoleksiPribadiController
{
    private $pdo;
    private $koleksi;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->koleksi = new KoleksiPribadi($pdo);
    }

    // Mengambil seluruh koleksi mahasiswa
    public function daftarKoleksi($mahasiswaId)
    {
        return $this->koleksi->getByMahasiswa($mahasiswaId);
    }

    // Menyimpan informasi file yang diunggah
    public function tambahKoleksi($data)
    {
        return $this->koleksi->create($data);
    }

    // Mengambil detail koleksi berdasarkan pemilik
    public function detailKoleksi($id, $mahasiswaId)
    {
        return $this->koleksi->getById($id, $mahasiswaId);
    }

    // Menghapus data koleksi mahasiswa
    public function hapusKoleksi($id, $mahasiswaId)
    {
        return $this->koleksi->delete($id, $mahasiswaId);
    }

    // Menghitung jumlah koleksi mahasiswa
    public function jumlahKoleksi($mahasiswaId)
    {
        return $this->koleksi->countByMahasiswa($mahasiswaId);
    }

    // Memproses upload file koleksi pribadi
    public function uploadFile($mahasiswaId, $file)
    {
        $folderPenyimpanan = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'studyhub_storage'
            . DIRECTORY_SEPARATOR . 'koleksi_pribadi';

        $formatDiizinkan = [
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'ppt'  => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt'  => 'text/plain'
        ];

        if (!isset($file['error']) || is_array($file['error'])) {
            return ['status' => false, 'pesan' => 'Data file tidak valid.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['status' => false, 'pesan' => 'Upload file gagal.'];
        }

        if ($file['size'] <= 0 || $file['size'] > 10 * 1024 * 1024) {
            return ['status' => false, 'pesan' => 'Ukuran file maksimal 10 MB.'];
        }

        $namaAsli = basename($file['name']);
        $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

        if (!isset($formatDiizinkan[$ekstensi])) {
            return ['status' => false, 'pesan' => 'Format file tidak diizinkan.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if ($mimeType !== $formatDiizinkan[$ekstensi]) {
            return ['status' => false, 'pesan' => 'Jenis file tidak sesuai dengan formatnya.'];
        }

        if (!is_dir($folderPenyimpanan)) {
            return ['status' => false, 'pesan' => 'Folder penyimpanan tidak ditemukan.'];
        }

        $namaSimpan = bin2hex(random_bytes(24)) . '.' . $ekstensi;
        $tujuan = $folderPenyimpanan . DIRECTORY_SEPARATOR . $namaSimpan;

        if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
            return ['status' => false, 'pesan' => 'File gagal disimpan.'];
        }

        $data = [
            'mahasiswa_id' => $mahasiswaId,
            'nama_file_asli' => $namaAsli,
            'nama_file_simpan' => $namaSimpan,
            'jenis_berkas' => $ekstensi,
            'mime_type' => $mimeType,
            'ukuran_file' => $file['size']
        ];

        try {
            if ($this->koleksi->create($data)) {
                return ['status' => true, 'pesan' => 'File berhasil diunggah.'];
            }
        } catch (Throwable $e) {
            // Jika database gagal, hapus file yang sudah tersimpan.
        }

        if (is_file($tujuan)) {
            unlink($tujuan);
        }

        return ['status' => false, 'pesan' => 'Data file gagal disimpan.'];
    }

    // Mengambil file untuk diunduh oleh pemiliknya
    public function fileUntukUnduh($id, $mahasiswaId)
    {
        $data = $this->koleksi->getById($id, $mahasiswaId);

        if (!$data) {
            return null;
        }

        $folderPenyimpanan = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'studyhub_storage'
            . DIRECTORY_SEPARATOR . 'koleksi_pribadi';

        $namaSimpan = basename($data['nama_file_simpan']);
        $path = $folderPenyimpanan . DIRECTORY_SEPARATOR . $namaSimpan;

        if (!is_file($path)) {
            return null;
        }

        return [
            'data' => $data,
            'path' => $path
        ];
    }

    // Menghapus file milik mahasiswa
    public function hapusFile($id, $mahasiswaId)
    {
        $data = $this->koleksi->getById($id, $mahasiswaId);

        if (!$data) {
            return false;
        }

        $folderPenyimpanan = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'studyhub_storage'
            . DIRECTORY_SEPARATOR . 'koleksi_pribadi';

        $namaSimpan = basename($data['nama_file_simpan']);
        $path = $folderPenyimpanan . DIRECTORY_SEPARATOR . $namaSimpan;

        // Menghapus data dari database
        $berhasil = $this->koleksi->delete($id, $mahasiswaId);

        if (!$berhasil) {
            return false;
        }

        // Menghapus file fisik jika masih tersedia
        if (is_file($path)) {
            unlink($path);
        }
        return true;
    }
}