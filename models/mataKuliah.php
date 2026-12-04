<?php

class MataKuliah
{
    private $pdo;
    private $prodiId;

    public function __construct($pdo, $prodiId)
    {
        $this->pdo = $pdo;
        $this->prodiId = (int) $prodiId;
    }

    // Mengambil seluruh mata kuliah milik prodi Admin yang login
    public function getAll()
    {
        $query = $this->pdo->prepare(
            "SELECT
                mata_kuliah.*,
                program_studi.nama_prodi,
                program_studi.jumlah_semester
             FROM mata_kuliah
             JOIN program_studi
                ON mata_kuliah.prodi_id = program_studi.id
             WHERE mata_kuliah.prodi_id = ?
             ORDER BY mata_kuliah.semester ASC,
                      mata_kuliah.nama_mk ASC"
        );

        $query->execute([$this->prodiId]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil satu mata kuliah berdasarkan ID dan prodi Admin
    public function getById($id)
    {
        $query = $this->pdo->prepare(
            "SELECT *
             FROM mata_kuliah
             WHERE id = ? AND prodi_id = ?
             LIMIT 1"
        );

        $query->execute([
            (int) $id,
            $this->prodiId
        ]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Menambahkan mata kuliah ke prodi Admin yang login
    public function create($data)
    {
        $query = $this->pdo->prepare(
            "INSERT INTO mata_kuliah
                (nama_mk, prodi_id, semester)
             VALUES (?, ?, ?)"
        );

        return $query->execute([
            trim($data['nama_mk']),
            $this->prodiId,
            (int) $data['semester']
        ]);
    }

    // Memperbarui mata kuliah milik prodi Admin
    public function update($id, $data)
    {
        $query = $this->pdo->prepare(
            "UPDATE mata_kuliah
             SET nama_mk = ?,
                 semester = ?
             WHERE id = ? AND prodi_id = ?"
        );

        return $query->execute([
            trim($data['nama_mk']),
            (int) $data['semester'],
            (int) $id,
            $this->prodiId
        ]);
    }

    // Menghapus mata kuliah milik prodi Admin
    public function delete($id)
    {
        $query = $this->pdo->prepare(
            "DELETE FROM mata_kuliah
             WHERE id = ? AND prodi_id = ?"
        );

        return $query->execute([
            (int) $id,
            $this->prodiId
        ]);
    }

    // Mengambil identitas prodi Admin yang sedang login
    public function getProgramStudi()
    {
        $query = $this->pdo->prepare(
            "SELECT id, nama_prodi, jumlah_semester
             FROM program_studi
             WHERE id = ?
             LIMIT 1"
        );

        $query->execute([$this->prodiId]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil jumlah semester dari prodi Admin
    public function getJumlahSemesterProdi($prodiId = null)
    {
        $query = $this->pdo->prepare(
            "SELECT jumlah_semester
             FROM program_studi
             WHERE id = ?
             LIMIT 1"
        );

        $query->execute([$this->prodiId]);

        return $query->fetchColumn();
    }
}