<?php

require_once __DIR__ . '/../models/mataKuliah.php';

class MataKuliahController
{
    private $model;

    // Menghubungkan model dengan prodi Admin yang sedang login
    public function __construct($pdo, $prodiId)
    {
        $this->model = new MataKuliah($pdo, $prodiId);
    }

    // Mengambil daftar mata kuliah milik Admin
    public function index()
    {
        return $this->model->getAll();
    }

    // Mengambil detail mata kuliah milik Admin
    public function getById($id)
    {
        return $this->model->getById($id);
    }

    // Mengambil identitas prodi Admin
    public function getProgramStudi()
    {
        return $this->model->getProgramStudi();
    }

    // Memvalidasi input mata kuliah
    private function validasi($data)
    {
        $nama = trim($data['nama_mk'] ?? '');
        $semester = filter_var(
            $data['semester'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($nama === '' || $semester === false) {
            return [
                'success' => false,
                'message' => 'Nama mata kuliah dan semester wajib diisi dengan benar.'
            ];
        }

        if (mb_strlen($nama) > 150) {
            return [
                'success' => false,
                'message' => 'Nama mata kuliah maksimal 150 karakter.'
            ];
        }

        if ($semester < 1) {
            return [
                'success' => false,
                'message' => 'Semester tidak valid.'
            ];
        }

        // Memeriksa batas semester prodi Admin
        $maksSemester = $this->model->getJumlahSemesterProdi();

        if (
            $maksSemester === false ||
            $maksSemester === null
        ) {
            return [
                'success' => false,
                'message' => 'Program studi Admin tidak ditemukan.'
            ];
        }

        if ($semester > (int) $maksSemester) {
            return [
                'success' => false,
                'message' => 'Semester melebihi batas program studi.'
            ];
        }

        return [
            'success' => true,
            'message' => 'Data valid.'
        ];
    }

    // Menambahkan mata kuliah
    public function store($data)
    {
        $hasil = $this->validasi($data);

        if (!$hasil['success']) {
            return $hasil;
        }

        try {
            $this->model->create($data);
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Mata kuliah gagal ditambahkan. Periksa kemungkinan data duplikat.'
            ];
        }

        return [
            'success' => true,
            'message' => 'Mata kuliah berhasil ditambahkan.'
        ];
    }

    // Memperbarui mata kuliah milik Admin
    public function update($id, $data)
    {
        if (
            !filter_var($id, FILTER_VALIDATE_INT) ||
            $id <= 0 ||
            !$this->model->getById($id)
        ) {
            return [
                'success' => false,
                'message' => 'Data mata kuliah tidak ditemukan.'
            ];
        }

        $hasil = $this->validasi($data);

        if (!$hasil['success']) {
            return $hasil;
        }

        try {
            $this->model->update($id, $data);
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Mata kuliah gagal diperbarui. Periksa kemungkinan data duplikat.'
            ];
        }

        return [
            'success' => true,
            'message' => 'Mata kuliah berhasil diperbarui.'
        ];
    }

    // Menghapus mata kuliah milik Admin
    public function destroy($id)
    {
        if (
            !filter_var($id, FILTER_VALIDATE_INT) ||
            $id <= 0 ||
            !$this->model->getById($id)
        ) {
            return [
                'success' => false,
                'message' => 'Data mata kuliah tidak ditemukan.'
            ];
        }

        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Mata kuliah gagal dihapus.'
            ];
        }

        return [
            'success' => true,
            'message' => 'Mata kuliah berhasil dihapus.'
        ];
    }
}