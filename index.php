<?php

// =========================================================================
// 1. KELAS DATABASE (Koneksi PDO + Auto-Setup Database & Tabel)
// =========================================================================
class Database
{
    private string $host = 'localhost';
    private string $dbName = 'db_pbo_lab11';
    private string $username = 'root';
    private string $password = '';
    private ?PDO $conn = null;

    public function getConnection(): PDO
    {
        if ($this->conn === null) {
            try {
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];

                // Koneksi ke MySQL server & otomatis siapkan database + tabel
                $pdo = new PDO("mysql:host={$this->host};charset=utf8mb4", $this->username, $this->password, $options);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$this->dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$this->dbName}`");

                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS mahasiswa (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        nim VARCHAR(20) NOT NULL UNIQUE,
                        nama VARCHAR(100) NOT NULL,
                        jurusan VARCHAR(100) NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ");

                // Isi 3 data contoh jika tabel masih kosong
                $count = (int) $pdo->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
                if ($count === 0) {
                    $pdo->exec("
                        INSERT INTO mahasiswa (nim, nama, jurusan) VALUES
                        ('2424001', 'Andi Wijaya', 'Teknik Informatika'),
                        ('2424002', 'Siti Aminah', 'Sistem Informasi'),
                        ('2424003', 'Budi Santoso', 'Teknik Informatika')
                    ");
                }

                $this->conn = $pdo;
            } catch (PDOException $e) {
                die("<div style='padding:16px;background:#fee2e2;color:#991b1b;font-family:sans-serif;border-radius:8px;margin:20px;'>
                        <strong>Koneksi Database Gagal:</strong> Pastikan service <b>MySQL</b> di Laragon/XAMPP sudah berjalan (Start).<br>
                        <small>Detail: " . htmlspecialchars($e->getMessage()) . "</small>
                     </div>");
            }
        }
        return $this->conn;
    }
}

// =========================================================================
// 2. KELAS REPOSITORY (CRUD Lengkap & Simulasi Uji SQL Injection)
// =========================================================================
class MahasiswaRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // READ: Ambil semua data
    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM mahasiswa ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    // READ (Single): Ambil satu data berdasarkan ID
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM mahasiswa WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // CREATE: Tambah data baru menggunakan Prepared Statement
    public function create(string $nim, string $nama, string $jurusan): bool
    {
        $stmt = $this->db->prepare("INSERT INTO mahasiswa (nim, nama, jurusan) VALUES (:nim, :nama, :jurusan)");
        return $stmt->execute([
            ':nim'     => trim($nim),
            ':nama'    => trim($nama),
            ':jurusan' => trim($jurusan)
        ]);
    }

    // UPDATE: Perbarui data menggunakan Prepared Statement
    public function update(int $id, string $nim, string $nama, string $jurusan): bool
    {
        $stmt = $this->db->prepare("UPDATE mahasiswa SET nim = :nim, nama = :nama, jurusan = :jurusan WHERE id = :id");
        return $stmt->execute([
            ':id'      => $id,
            ':nim'     => trim($nim),
            ':nama'    => trim($nama),
            ':jurusan' => trim($jurusan)
        ]);
    }

    // DELETE: Hapus data menggunakan Prepared Statement
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM mahasiswa WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    // UJI KEAMANAN 1: Versi RENTAN SQL Injection (Penggabungan string langsung)
    public function cariRentanSQLInjection(string $keywordNim): array
    {
        $unsafeQuery = "SELECT * FROM mahasiswa WHERE nim = '$keywordNim'";
        $stmt = $this->db->query($unsafeQuery);
        return [
            'query' => $unsafeQuery,
            'data'  => $stmt->fetchAll()
        ];
    }

    // UJI KEAMANAN 2: Versi AMAN dengan PDO Prepared Statement
    public function cariAmanPDO(string $keywordNim): array
    {
        $safeQuery = "SELECT * FROM mahasiswa WHERE nim = :nim";
        $stmt = $this->db->prepare($safeQuery);
        $stmt->execute([':nim' => $keywordNim]);
        return [
            'query' => $safeQuery . "  (Bound parameter :nim = \"" . $keywordNim . "\")",
            'data'  => $stmt->fetchAll()
        ];
    }
}

// =========================================================================
// 3. LOGIKA PROSES FORM (CREATE, UPDATE, DELETE, & UJI SQL INJECTION)
// =========================================================================
$database = new Database();
$repo     = new MahasiswaRepository($database->getConnection());

$pesan     = $_GET['msg'] ?? '';
$editData  = null;
$hasilUji  = null;
$modeUji   = $_POST['mode_uji'] ?? 'aman';
$inputUji  = $_POST['keyword_nim'] ?? "' OR '1'='1";

// Proses Tambah Data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    try {
        $repo->create($_POST['nim'], $_POST['nama'], $_POST['jurusan']);
        header("Location: index.php?msg=" . urlencode("Berhasil menambahkan data mahasiswa!"));
        exit;
    } catch (PDOException $e) {
        $pesan = "Gagal menyimpan: NIM sudah terdaftar.";
    }
}

// Proses Update Data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'update') {
    $repo->update((int) $_POST['id'], $_POST['nim'], $_POST['nama'], $_POST['jurusan']);
    header("Location: index.php?msg=" . urlencode("Berhasil memperbarui data mahasiswa!"));
    exit;
}

// Proses Hapus Data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'hapus') {
    $repo->delete((int) $_POST['id']);
    header("Location: index.php?msg=" . urlencode("Data mahasiswa berhasil dihapus!"));
    exit;
}

// Ambil Data untuk Mode Edit
if (isset($_GET['edit'])) {
    $editData = $repo->getById((int) $_GET['edit']);
}

// Proses Simulasi Uji Serangan SQL Injection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'uji_sqli') {
    try {
        if ($modeUji === 'rentan') {
            $hasilUji = $repo->cariRentanSQLInjection($inputUji);
        } else {
            $hasilUji = $repo->cariAmanPDO($inputUji);
        }
    } catch (PDOException $e) {
        $hasilUji = [
            'query' => "Error SQL: " . $e->getMessage(),
            'data'  => []
        ];
    }
}

$daftarMahasiswa = $repo->getAll();
function e(string $str): string { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab 11 PBO - CRUD PDO & Uji SQL Injection</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background: #f1f5f9; color: #1e293b; margin: 0; padding: 24px; }
        .container { max-width: 1000px; margin: 0 auto; display: grid; gap: 20px; }
        .card { background: #fff; padding: 22px; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        h1, h2 { margin-top: 0; color: #0f172a; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1.6fr; gap: 20px; }
        @media (max-width: 768px) { .grid-2 { grid-template-columns: 1fr; } }
        label { display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 5px; }
        input[type="text"], select { width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 12px; }
        .btn { padding: 9px 15px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; font-size: 0.9rem; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-warning { background: #d97706; color: #fff; }
        .btn-danger { background: #dc2626; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 0.92rem; }
        th { background: #f8fafc; }
        .alert { padding: 12px 16px; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; border-radius: 8px; }
        .code-box { background: #0f172a; color: #38bdf8; padding: 12px; border-radius: 6px; font-family: monospace; font-size: 0.88rem; overflow-x: auto; margin: 10px 0; }
        .badge-rentan { background: #fee2e2; color: #991b1b; padding: 3px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: 700; }
        .badge-aman { background: #dcfce7; color: #166534; padding: 3px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: 700; }
    </style>
</head>
<body>
<div class="container">
    <div class="card" style="background: #0f172a; color: #fff;">
        <h1 style="color: #fff; margin-bottom: 6px;">Lab Sheet Pertemuan 11: PDO &amp; Keamanan Basis Data</h1>
        <p style="margin: 0; color: #94a3b8;">Implementasi kelas <code>Database</code>, <code>MahasiswaRepository</code> (CRUD), dan pembuktian proteksi SQL Injection.</p>
    </div>

    <?php if ($pesan): ?>
        <div class="alert"><?= e($pesan) ?></div>
    <?php endif; ?>

    <!-- BAGIAN 1 & 2: FORM TAMBAH/EDIT + DAFTAR DATA (CRUD) -->
    <div class="grid-2">
        <div class="card">
            <h2><?= $editData ? 'Ubah Data Mahasiswa' : 'Form Tambah Data' ?></h2>
            <form method="POST" action="index.php">
                <input type="hidden" name="aksi" value="<?= $editData ? 'update' : 'tambah' ?>">
                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= e((string) $editData['id']) ?>">
                <?php endif; ?>

                <label>NIM</label>
                <input type="text" name="nim" required placeholder="Contoh: 2424004" value="<?= e($editData['nim'] ?? '') ?>">

                <label>Nama Lengkap</label>
                <input type="text" name="nama" required placeholder="Masukkan nama" value="<?= e($editData['nama'] ?? '') ?>">

                <label>Jurusan</label>
                <input type="text" name="jurusan" required placeholder="Contoh: Teknik Informatika" value="<?= e($editData['jurusan'] ?? '') ?>">

                <button type="submit" class="btn btn-primary"><?= $editData ? 'Simpan Perubahan' : '+ Tambah Data' ?></button>
                <?php if ($editData): ?>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h2>Daftar Mahasiswa (CRUD PDO)</h2>
            <table>
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Jurusan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarMahasiswa as $mhs): ?>
                        <tr>
                            <td><strong><?= e($mhs['nim']) ?></strong></td>
                            <td><?= e($mhs['nama']) ?></td>
                            <td><?= e($mhs['jurusan']) ?></td>
                            <td style="display:flex; gap:6px;">
                                <a href="index.php?edit=<?= e((string) $mhs['id']) ?>" class="btn btn-warning">Edit</a>
                                <form method="POST" action="index.php" style="margin:0;">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= e((string) $mhs['id']) ?>">
                                    <button type="submit" class="btn btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 3: UJI SERANGAN SQL INJECTION VS PDO AMAN -->
    <div class="card">
        <h2>Uji Serangan SQL Injection (Versi Rentan vs PDO Aman)</h2>
        <p style="color: #475569; font-size: 0.92rem;">
            Coba masukkan payload serangan <code>' OR '1'='1</code> pada kolom pencarian NIM di bawah ini, lalu bandingkan hasilnya antara mode <b>Rentan</b> dan mode <b>PDO Aman</b>.
        </p>

        <form method="POST" action="index.php" style="display: grid; grid-template-columns: 2fr 1.2fr auto; gap: 12px; align-items: end;">
            <input type="hidden" name="aksi" value="uji_sqli">
            <div>
                <label>Input NIM / Payload Serangan</label>
                <input type="text" name="keyword_nim" value="<?= e($inputUji) ?>" style="margin-bottom:0;">
            </div>
            <div>
                <label>Metode Query</label>
                <select name="mode_uji" style="margin-bottom:0;">
                    <option value="rentan" <?= $modeUji === 'rentan' ? 'selected' : '' ?>>1. Versi Rentan (String Concat)</option>
                    <option value="aman" <?= $modeUji === 'aman' ? 'selected' : '' ?>>2. Versi Aman (PDO Prepared)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Jalankan Uji</button>
        </form>

        <?php if ($hasilUji !== null): ?>
            <div style="margin-top: 18px; padding-top: 16px; border-top: 1px solid #e2e8f0;">
                <div>
                    Status Mode:
                    <?php if ($modeUji === 'rentan'): ?>
                        <span class="badge-rentan">RENTAN SQL INJECTION (Seluruh data bocor!)</span>
                    <?php else: ?>
                        <span class="badge-aman">AMAN DENGAN PDO PREPARED STATEMENT (Serangan diblokir!)</span>
                    <?php endif; ?>
                </div>
                <div class="code-box"><?= e($hasilUji['query']) ?></div>
                <strong>Jumlah Data Terambil: <?= count($hasilUji['data']) ?> baris</strong>
                <?php if (!empty($hasilUji['data'])): ?>
                    <table>
                        <thead>
                            <tr><th>ID</th><th>NIM</th><th>Nama</th><th>Jurusan</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hasilUji['data'] as $row): ?>
                                <tr>
                                    <td><?= e((string) $row['id']) ?></td>
                                    <td><?= e($row['nim']) ?></td>
                                    <td><?= e($row['nama']) ?></td>
                                    <td><?= e($row['jurusan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #166534; font-weight: 600;">0 data ditemukan — Payload <code><?= e($inputUji) ?></code> diperlakukan murni sebagai teks biasa, bukan perintah SQL.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>