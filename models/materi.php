<?php

class Materi
{
    private $pdo;
    private $prodiId;

    // Admin dapat dibatasi berdasarkan prodi, sedangkan pemanggilan lama tetap didukung.
    public function __construct($pdo, $prodiId = null)
    {
        $this->pdo = $pdo;
        $this->prodiId = $prodiId !== null
            ? (int) $prodiId
            : null;
    }

    // Mengambil seluruh materi sesuai prodi Admin.
    public function getAll()
    {
        $sql = "SELECT m.*, mk.nama_mk, mk.prodi_id,
                       mk.semester, ps.nama_prodi,
                       k.nama_kategori AS kategori
                FROM materi m
                JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
                JOIN program_studi ps ON mk.prodi_id = ps.id
                JOIN kategori k ON m.kategori_id = k.id";

        if ($this->prodiId !== null) {
            $sql .= " WHERE mk.prodi_id = ?";
            $sql .= " ORDER BY m.tahun_arsip DESC, m.judul ASC";

            $query = $this->pdo->prepare($sql);
            $query->execute([$this->prodiId]);

            return $query->fetchAll(PDO::FETCH_ASSOC);
        }

        $sql .= " ORDER BY m.tahun_arsip DESC, m.judul ASC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil materi berdasarkan ID dan prodi Admin.
    public function getById($id)
    {
        $sql = "SELECT m.*, mk.nama_mk, mk.prodi_id,
                       mk.semester, ps.nama_prodi,
                       k.nama_kategori AS kategori
                FROM materi m
                JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
                JOIN program_studi ps ON mk.prodi_id = ps.id
                JOIN kategori k ON m.kategori_id = k.id
                WHERE m.id = ?";

        $params = [$id];

        if ($this->prodiId !== null) {
            $sql .= " AND mk.prodi_id = ?";
            $params[] = $this->prodiId;
        }

        $sql .= " LIMIT 1";

        $query = $this->pdo->prepare($sql);
        $query->execute($params);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil daftar kategori beserta ID.
    public function getKategori()
    {
        return $this->pdo->query(
            "SELECT id, nama_kategori
             FROM kategori
             ORDER BY nama_kategori ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil daftar nama kategori.
    public function getNamaKategori()
    {
        return array_column($this->getKategori(), 'nama_kategori');
    }

    // Mengecek apakah kategori tersedia.
    public function kategoriAda($kategoriId)
    {
        $query = $this->pdo->prepare(
            "SELECT COUNT(*) FROM kategori WHERE id = ?"
        );

        $query->execute([$kategoriId]);

        return (int) $query->fetchColumn() > 0;
    }

    // Memeriksa kepemilikan mata kuliah oleh prodi Admin.
    public function mataKuliahMilikProdi($mkId)
    {
        if ($this->prodiId === null) {
            return true;
        }

        $query = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM mata_kuliah
             WHERE id = ? AND prodi_id = ?"
        );

        $query->execute([
            $mkId,
            $this->prodiId
        ]);

        return (int) $query->fetchColumn() > 0;
    }

    // Menambahkan materi.
    public function create($data)
    {
        // Memastikan mata kuliah berasal dari prodi Admin.
        if (
            $this->prodiId !== null &&
            !$this->mataKuliahMilikProdi($data['mata_kuliah_id'])
        ) {
            throw new Exception(
                'Mata kuliah bukan milik program studi Admin.'
            );
        }

        $sql = "INSERT INTO materi
                (judul, mata_kuliah_id, tahun_arsip, kategori_id,
                 jenis_berkas, link_drive, deskripsi)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $query = $this->pdo->prepare($sql);

        return $query->execute([
            $data['judul'],
            $data['mata_kuliah_id'],
            $data['tahun_arsip'],
            $data['kategori_id'],
            $data['jenis_berkas'],
            $data['link_drive'],
            $data['deskripsi'] ?? ''
        ]);
    }

    // Mengubah materi sesuai prodi Admin.
    public function update($id, $data)
    {
        // Memeriksa kepemilikan materi dan mata kuliah tujuan.
        if (
            $this->prodiId !== null &&
            (
                !$this->getById($id) ||
                !$this->mataKuliahMilikProdi($data['mata_kuliah_id'])
            )
        ) {
            throw new Exception('Akses materi tidak diizinkan.');
        }

        $sql = "UPDATE materi
                SET judul = ?,
                    mata_kuliah_id = ?,
                    tahun_arsip = ?,
                    kategori_id = ?,
                    jenis_berkas = ?,
                    link_drive = ?,
                    deskripsi = ?
                WHERE id = ?";

        $params = [
            $data['judul'],
            $data['mata_kuliah_id'],
            $data['tahun_arsip'],
            $data['kategori_id'],
            $data['jenis_berkas'],
            $data['link_drive'],
            $data['deskripsi'] ?? '',
            $id
        ];

        // Membatasi perubahan hanya pada materi milik prodi Admin.
        if ($this->prodiId !== null) {
            $sql .= " AND EXISTS (
                SELECT 1 FROM mata_kuliah mk
                WHERE mk.id = materi.mata_kuliah_id
                AND mk.prodi_id = ?
            )";

            $params[] = $this->prodiId;
        }

        $query = $this->pdo->prepare($sql);

        return $query->execute($params);
    }

    // Menghapus materi sesuai prodi Admin.
    public function delete($id)
    {
        $sql = "DELETE FROM materi WHERE id = ?";
        $params = [$id];

        // Mencegah Admin menghapus materi milik prodi lain.
        if ($this->prodiId !== null) {
            $sql .= " AND EXISTS (
                SELECT 1 FROM mata_kuliah mk
                WHERE mk.id = materi.mata_kuliah_id
                AND mk.prodi_id = ?
            )";

            $params[] = $this->prodiId;
        }

        $query = $this->pdo->prepare($sql);

        return $query->execute($params);
    }

    // Mengambil mata kuliah sesuai prodi Admin.
    public function getMataKuliah()
    {
        $sql = "SELECT mk.*, ps.nama_prodi
                FROM mata_kuliah mk
                JOIN program_studi ps ON mk.prodi_id = ps.id";

        if ($this->prodiId !== null) {
            $sql .= " WHERE mk.prodi_id = ?";
            $sql .= " ORDER BY mk.semester, mk.nama_mk";

            $query = $this->pdo->prepare($sql);
            $query->execute([$this->prodiId]);

            return $query->fetchAll(PDO::FETCH_ASSOC);
        }

        $sql .= " ORDER BY ps.nama_prodi, mk.semester, mk.nama_mk";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil seluruh program studi.
    public function getProgramStudi()
    {
        return $this->pdo->query(
            "SELECT * FROM program_studi ORDER BY nama_prodi ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengecek judul materi yang sudah ada.
    public function judulAda($mkId, $tahun, $kategori, $judul)
    {
        $query = $this->pdo->prepare(
            "SELECT COUNT(*) FROM materi
             WHERE mata_kuliah_id = ?
               AND tahun_arsip = ?
               AND kategori_id = ?
               AND LOWER(judul) = LOWER(?)"
        );

        $query->execute([
            $mkId,
            $tahun,
            $kategori,
            $judul
        ]);

        return (int) $query->fetchColumn() > 0;
    }

    // Pencarian dan filter Admin sesuai prodi.
    public function search(
        $keyword = '',
        $tahun = '',
        $prodi = '',
        $semester = '',
        $kategori = ''
    ) {
        $sql = "SELECT m.*, mk.nama_mk, mk.prodi_id,
                       mk.semester, ps.nama_prodi,
                       k.nama_kategori AS kategori
                FROM materi m
                JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
                JOIN program_studi ps ON mk.prodi_id = ps.id
                JOIN kategori k ON m.kategori_id = k.id
                WHERE 1=1";

        $params = [];

        // Admin hanya dapat mencari materi dari prodinya sendiri.
        if ($this->prodiId !== null) {
            $sql .= " AND mk.prodi_id = ?";
            $params[] = $this->prodiId;
        }

        if ($keyword !== '') {
            $sql .= " AND (m.judul LIKE ? OR mk.nama_mk LIKE ?)";
            $params[] = "%$keyword%";
            $params[] = "%$keyword%";
        }

        if ($tahun !== '') {
            $sql .= " AND m.tahun_arsip = ?";
            $params[] = $tahun;
        }

        // Filter prodi hanya digunakan jika model tidak dibatasi.
        if ($this->prodiId === null && $prodi !== '') {
            $sql .= " AND mk.prodi_id = ?";
            $params[] = $prodi;
        }

        if ($semester !== '') {
            $sql .= " AND mk.semester = ?";
            $params[] = $semester;
        }

        if ($kategori !== '') {
            $sql .= " AND k.nama_kategori = ?";
            $params[] = $kategori;
        }

        $sql .= " ORDER BY m.tahun_arsip DESC, m.judul ASC";

        $query = $this->pdo->prepare($sql);
        $query->execute($params);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil jumlah semester berdasarkan program studi.
    public function getJumlahSemester($prodiId)
    {
        $query = $this->pdo->prepare(
            "SELECT jumlah_semester
             FROM program_studi
             WHERE id = ?"
        );

        $query->execute([$prodiId]);

        $jumlah = $query->fetchColumn();

        return $jumlah === false ? 0 : (int) $jumlah;
    }

    // Ringkasan materi berdasarkan tahun.
    public function getRingkasanTahun($prodiId)
    {
        $sql = "SELECT m.tahun_arsip,
                       COUNT(m.id) AS jumlah_materi
                FROM materi m
                JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
                WHERE mk.prodi_id = ?
                GROUP BY m.tahun_arsip
                ORDER BY m.tahun_arsip DESC";

        $query = $this->pdo->prepare($sql);
        $query->execute([$prodiId]);

        $hasil = [];

        foreach ($query->fetchAll() as $baris) {
            $hasil[(string) $baris['tahun_arsip']] = $baris;
        }

        return $hasil;
    }

    // Ringkasan materi berdasarkan semester dan tahun.
    public function getRingkasanSemesterTahun($prodiId, $tahun)
    {
        $sql = "SELECT mk.semester,
                       COUNT(DISTINCT mk.id) AS jumlah_mk,
                       COUNT(m.id) AS jumlah_materi
                FROM materi m
                JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
                WHERE mk.prodi_id = ?
                  AND m.tahun_arsip = ?
                GROUP BY mk.semester
                ORDER BY mk.semester ASC";

        $query = $this->pdo->prepare($sql);
        $query->execute([$prodiId, $tahun]);

        $hasil = [];

        foreach ($query->fetchAll() as $baris) {
            $hasil[(int) $baris['semester']] = $baris;
        }

        return $hasil;
    }

    // Daftar mata kuliah pada tahun dan semester tertentu.
    public function getMataKuliahTahunSemester(
        $prodiId,
        $tahun,
        $semester
    ) {
        $sql = "SELECT mk.id, mk.nama_mk,
                       COUNT(m.id) AS jumlah_materi
                FROM mata_kuliah mk
                JOIN materi m ON m.mata_kuliah_id = mk.id
                WHERE mk.prodi_id = ?
                  AND mk.semester = ?
                  AND m.tahun_arsip = ?
                GROUP BY mk.id, mk.nama_mk
                ORDER BY mk.nama_mk ASC";

        $query = $this->pdo->prepare($sql);
        $query->execute([$prodiId, $semester, $tahun]);

        return $query->fetchAll();
    }

    // Validasi kepemilikan mata kuliah berdasarkan prodi dan semester.
    public function getMataKuliahValid($mkId, $prodiId, $semester)
    {
        $query = $this->pdo->prepare(
            "SELECT * FROM mata_kuliah
             WHERE id = ? AND prodi_id = ? AND semester = ?"
        );

        $query->execute([$mkId, $prodiId, $semester]);

        return $query->fetch();
    }

    // Mengambil materi di dalam folder mata kuliah.
    public function getBerkasMataKuliah($mkId, $tahun, $filters)
    {
        $sql = "SELECT m.*, k.nama_kategori AS kategori,
                       ur.rata_rating, ur.jumlah_ulasan
                FROM materi m
                JOIN kategori k ON m.kategori_id = k.id
                LEFT JOIN (
                    SELECT materi_id,
                           AVG(rating) AS rata_rating,
                           COUNT(*) AS jumlah_ulasan
                    FROM ulasan_materi
                    GROUP BY materi_id
                ) ur ON ur.materi_id = m.id
                WHERE m.mata_kuliah_id = ?
                  AND m.tahun_arsip = ?";

        $params = [$mkId, $tahun];

        if (!empty($filters['keyword'])) {
            $sql .= " AND m.judul LIKE ?";
            $params[] = '%' . $filters['keyword'] . '%';
        }

        if (!empty($filters['kategori'])) {
            $sql .= " AND k.nama_kategori = ?";
            $params[] = $filters['kategori'];
        }

        $sql .= " ORDER BY k.nama_kategori ASC, m.judul ASC";

        $query = $this->pdo->prepare($sql);
        $query->execute($params);

        return $query->fetchAll();
    }

    // Pencarian materi mahasiswa berdasarkan prodi.
    public function cariMahasiswa($prodiId, $filters)
    {
        $sql = "SELECT m.*, mk.nama_mk, mk.semester,
                       k.nama_kategori AS kategori,
                       ur.rata_rating, ur.jumlah_ulasan
                FROM materi m
                JOIN mata_kuliah mk ON m.mata_kuliah_id = mk.id
                JOIN kategori k ON m.kategori_id = k.id
                LEFT JOIN (
                    SELECT materi_id,
                           AVG(rating) AS rata_rating,
                           COUNT(*) AS jumlah_ulasan
                    FROM ulasan_materi
                    GROUP BY materi_id
                ) ur ON ur.materi_id = m.id
                WHERE mk.prodi_id = ?";

        $params = [$prodiId];

        if (!empty($filters['keyword'])) {
            $sql .= " AND (m.judul LIKE ? OR mk.nama_mk LIKE ?)";
            $params[] = '%' . $filters['keyword'] . '%';
            $params[] = '%' . $filters['keyword'] . '%';
        }

        if (!empty($filters['tahun'])) {
            $sql .= " AND m.tahun_arsip = ?";
            $params[] = $filters['tahun'];
        }

        if (!empty($filters['semester'])) {
            $sql .= " AND mk.semester = ?";
            $params[] = $filters['semester'];
        }

        if (!empty($filters['kategori'])) {
            $sql .= " AND k.nama_kategori = ?";
            $params[] = $filters['kategori'];
        }

        $sql .= " ORDER BY m.tahun_arsip DESC,
                           mk.semester ASC,
                           mk.nama_mk ASC,
                           m.judul ASC";

        $query = $this->pdo->prepare($sql);
        $query->execute($params);

        return $query->fetchAll();
    }

    // Menambahkan materi ke daftar favorit mahasiswa.
    public function tambahFavorit($mahasiswaId, $materiId, $prodiId)
    {
        $sql = "INSERT INTO materi_favorit
                    (mahasiswa_id, materi_id)
                SELECT ?, m.id
                FROM materi m
                JOIN mata_kuliah mk
                    ON m.mata_kuliah_id = mk.id
                WHERE m.id = ?
                  AND mk.prodi_id = ?
                ON DUPLICATE KEY UPDATE
                    ditambahkan_pada = ditambahkan_pada";

        $query = $this->pdo->prepare($sql);

        return $query->execute([
            $mahasiswaId,
            $materiId,
            $prodiId
        ]);
    }

    // Menghapus materi dari daftar favorit mahasiswa.
    public function hapusFavorit($mahasiswaId, $materiId)
    {
        $query = $this->pdo->prepare(
            "DELETE FROM materi_favorit
             WHERE mahasiswa_id = ?
               AND materi_id = ?"
        );

        return $query->execute([
            $mahasiswaId,
            $materiId
        ]);
    }

    // Mengambil ID materi favorit mahasiswa.
    public function getIdFavorit($mahasiswaId)
    {
        $query = $this->pdo->prepare(
            "SELECT materi_id
             FROM materi_favorit
             WHERE mahasiswa_id = ?"
        );

        $query->execute([$mahasiswaId]);

        return array_map(
            'intval',
            $query->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    // Mengambil seluruh materi favorit mahasiswa.
    public function getFavoritMahasiswa($mahasiswaId, $prodiId)
    {
        $sql = "SELECT
                    m.*,
                    mk.nama_mk,
                    mk.semester,
                    k.nama_kategori AS kategori,
                    ur.rata_rating,
                    ur.jumlah_ulasan,
                    mf.ditambahkan_pada
                FROM materi_favorit mf
                JOIN materi m
                    ON mf.materi_id = m.id
                JOIN mata_kuliah mk
                    ON m.mata_kuliah_id = mk.id
                JOIN kategori k
                    ON m.kategori_id = k.id
                LEFT JOIN (
                    SELECT
                        materi_id,
                        AVG(rating) AS rata_rating,
                        COUNT(*) AS jumlah_ulasan
                    FROM ulasan_materi
                    GROUP BY materi_id
                ) ur ON ur.materi_id = m.id
                WHERE mf.mahasiswa_id = ?
                  AND mk.prodi_id = ?
                ORDER BY mf.ditambahkan_pada DESC";

        $query = $this->pdo->prepare($sql);

        $query->execute([
            $mahasiswaId,
            $prodiId
        ]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}