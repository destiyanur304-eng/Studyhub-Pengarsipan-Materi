<?php

class KoleksiPribadi
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Mengambil seluruh koleksi milik mahasiswa
    public function getByMahasiswa($mahasiswaId)
    {
        $sql = "SELECT *
                FROM koleksi_pribadi
                WHERE mahasiswa_id = ?
                ORDER BY diunggah_pada DESC";

        $query = $this->pdo->prepare($sql);
        $query->execute([$mahasiswaId]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Menambahkan data file ke koleksi pribadi
    public function create($data)
    {
        $sql = "INSERT INTO koleksi_pribadi
                    (mahasiswa_id, nama_file_asli, nama_file_simpan,
                     jenis_berkas, mime_type, ukuran_file)
                VALUES (?, ?, ?, ?, ?, ?)";

        $query = $this->pdo->prepare($sql);

        return $query->execute([
            $data['mahasiswa_id'],
            $data['nama_file_asli'],
            $data['nama_file_simpan'],
            $data['jenis_berkas'],
            $data['mime_type'],
            $data['ukuran_file']
        ]);
    }

    // Mengambil detail file berdasarkan ID dan pemiliknya
    public function getById($id, $mahasiswaId)
    {
        $sql = "SELECT *
                FROM koleksi_pribadi
                WHERE id = ?
                  AND mahasiswa_id = ?
                LIMIT 1";

        $query = $this->pdo->prepare($sql);
        $query->execute([$id, $mahasiswaId]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Menghapus data file milik mahasiswa
    public function delete($id, $mahasiswaId)
    {
        $sql = "DELETE FROM koleksi_pribadi
                WHERE id = ?
                  AND mahasiswa_id = ?";

        $query = $this->pdo->prepare($sql);

        return $query->execute([
            $id,
            $mahasiswaId
        ]);
    }

    // Menghitung jumlah koleksi milik mahasiswa
    public function countByMahasiswa($mahasiswaId)
    {
        $query = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM koleksi_pribadi
             WHERE mahasiswa_id = ?"
        );

        $query->execute([$mahasiswaId]);

        return (int) $query->fetchColumn();
    }
}