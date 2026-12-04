<?php

class User
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Mengambil seluruh data mahasiswa
    public function getAllMahasiswa($prodiId)
    {
        $query = $this->pdo->prepare(
            "SELECT
                mahasiswa.*,
                program_studi.nama_prodi,
                program_studi.jumlah_semester
             FROM mahasiswa
             JOIN program_studi
                ON mahasiswa.prodi_id = program_studi.id
             WHERE mahasiswa.prodi_id = ?
             ORDER BY mahasiswa.nama ASC"
        );

        $query->execute([(int) $prodiId]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil mahasiswa berdasarkan ID
    public function getById($id, $prodiId)
    {
        $query = $this->pdo->prepare(
            "SELECT *
             FROM mahasiswa
             WHERE id = ? AND prodi_id = ?
             LIMIT 1"
        );

        $query->execute([
            (int) $id,
            (int) $prodiId
        ]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil seluruh prodi
    public function getProgramStudi()
    {
        $query = $this->pdo->prepare(
            "SELECT id, nama_prodi, jumlah_semester
             FROM program_studi
             ORDER BY nama_prodi ASC"
        );

        $query->execute();

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil batas semester berdasarkan prodi
    public function getJumlahSemesterProdi($prodiId)
    {
        $query = $this->pdo->prepare(
            "SELECT jumlah_semester
             FROM program_studi
             WHERE id = ?
             LIMIT 1"
        );

        $query->execute([(int) $prodiId]);

        $hasil = $query->fetchColumn();

        return $hasil === false ? false : (int) $hasil;
    }

    // Menambahkan mahasiswa
    public function create($data)
    {
        $password = password_hash(
            $data['password'],
            PASSWORD_DEFAULT
        );

        $query = $this->pdo->prepare(
            "INSERT INTO mahasiswa
                (nama, npm, username, password, prodi_id, semester)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        return $query->execute([
            trim($data['nama']),
            trim($data['npm']),
            trim($data['username']),
            $password,
            (int) $data['prodi_id'],
            (int) $data['semester']
        ]);
    }

    // Mengubah data mahasiswa
    public function update($id, $data, $prodiId)
    {
        if (trim($data['password'] ?? '') !== '') {

            $password = password_hash(
                $data['password'],
                PASSWORD_DEFAULT
            );

            $query = $this->pdo->prepare(
                "UPDATE mahasiswa
                 SET nama = ?,
                     npm = ?,
                     username = ?,
                     password = ?,
                     semester = ?
                 WHERE id = ? AND prodi_id = ?"
            );

            return $query->execute([
                trim($data['nama']),
                trim($data['npm']),
                trim($data['username']),
                $password,
                (int) $data['semester'],
                (int) $id,
                (int) $prodiId
            ]);
        }

        $query = $this->pdo->prepare(
            "UPDATE mahasiswa
             SET nama = ?,
                 npm = ?,
                 username = ?,
                 semester = ?
             WHERE id = ? AND prodi_id = ?"
        );

        return $query->execute([
            trim($data['nama']),
            trim($data['npm']),
            trim($data['username']),
            (int) $data['semester'],
            (int) $id,
            (int) $prodiId
        ]);
    }

    // Menghapus mahasiswa
    public function delete($id, $prodiId)
    {
        $query = $this->pdo->prepare(
            "DELETE FROM mahasiswa
             WHERE id = ? AND prodi_id = ?"
        );

        return $query->execute([
            (int) $id,
            (int) $prodiId
        ]);
    }
}