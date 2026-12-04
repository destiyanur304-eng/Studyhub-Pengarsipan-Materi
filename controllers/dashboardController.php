<?php

class DashboardController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Statistik untuk dashboard admin sesuai program studi
    public function getAdminStats($prodiId)
    {
        $queryMahasiswa = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM mahasiswa
             WHERE prodi_id = ?"
        );
        $queryMahasiswa->execute([$prodiId]);

        $queryMataKuliah = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM mata_kuliah
             WHERE prodi_id = ?"
        );
        $queryMataKuliah->execute([$prodiId]);

        $queryMateri = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM materi m
             JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
             WHERE mk.prodi_id = ?"
        );
        $queryMateri->execute([$prodiId]);

        // Ulasan dihitung berdasarkan prodi pemilik materi
        $queryUlasan = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM ulasan_materi u
             JOIN materi m ON u.materi_id = m.id
             JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
             WHERE mk.prodi_id = ?"
        );
        $queryUlasan->execute([$prodiId]);

        // Statistik forum tetap mencakup seluruh program studi
        $postingan = $this->pdo->query(
            "SELECT COUNT(*) FROM forum_postingan"
        )->fetchColumn();

        $balasan = $this->pdo->query(
            "SELECT COUNT(*) FROM forum_balasan"
        )->fetchColumn();

        return [
            'mahasiswa' => $queryMahasiswa->fetchColumn(),
            'matakuliah' => $queryMataKuliah->fetchColumn(),
            'materi' => $queryMateri->fetchColumn(),
            'ulasan' => $queryUlasan->fetchColumn(),
            'postingan' => $postingan,
            'balasan' => $balasan
        ];
    }

    // Statistik dashboard mahasiswa
    public function getMahasiswaStats($prodiId, $semester)
    {
        $queryMK = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM mata_kuliah
             WHERE prodi_id = ?
             AND semester <= ?"
        );

        $queryMK->execute([$prodiId, $semester]);

        $queryMateri = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM materi
             JOIN mata_kuliah
                ON materi.mata_kuliah_id = mata_kuliah.id
             WHERE mata_kuliah.prodi_id = ?
             AND mata_kuliah.semester <= ?"
        );

        $queryMateri->execute([$prodiId, $semester]);

        return [
            'matakuliah' => $queryMK->fetchColumn(),
            'materi' => $queryMateri->fetchColumn()
        ];
    }

    // Mengambil mata kuliah terpopuler sesuai prodi dan semester
    public function getMataKuliahTerpopuler($prodiId, $semester, $limit = 5)
    {
        $limit = max(1, min((int) $limit, 10));

        $query = $this->pdo->prepare(
            "SELECT
                mata_kuliah.id,
                mata_kuliah.nama_mk,
                COUNT(riwayat_akses.id) AS jumlah_akses
             FROM mata_kuliah
             LEFT JOIN materi
                ON materi.mata_kuliah_id = mata_kuliah.id
             LEFT JOIN riwayat_akses
                ON riwayat_akses.materi_id = materi.id
             WHERE mata_kuliah.prodi_id = ?
               AND mata_kuliah.semester = ?
             GROUP BY
                mata_kuliah.id,
                mata_kuliah.nama_mk
             ORDER BY
                jumlah_akses DESC,
                mata_kuliah.nama_mk ASC
             LIMIT $limit"
        );

        $query->execute([
            $prodiId,
            $semester
        ]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}