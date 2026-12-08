<?php

// =========================================================================
// 1. CORE: DATABASE (Koneksi PDO)
// =========================================================================
class Database
{
    private string $host = 'localhost';
    private string $dbName = 'db_pbo_lab11'; // Menggunakan database dari Lab 11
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

                // Koneksi ke MySQL server terlebih dahulu untuk memastikan database & tabel otomatis tersedia
                $serverPdo = new PDO("mysql:host={$this->host};charset=utf8mb4", $this->username, $this->password, $options);
                $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$this->dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $serverPdo->exec("USE `{$this->dbName}`");

                // Otomatis buat tabel jika belum ada agar bebas error 'Table doesn't exist'
                $serverPdo->exec("
                    CREATE TABLE IF NOT EXISTS mahasiswa (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        nim VARCHAR(20) NOT NULL UNIQUE,
                        nama VARCHAR(100) NOT NULL,
                        jurusan VARCHAR(100) NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ");

                // Isi data awal otomatis jika tabel masih kosong
                $count = (int) $serverPdo->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
                if ($count === 0) {
                    $serverPdo->exec("
                        INSERT INTO mahasiswa (nim, nama, jurusan) VALUES
                        ('2424001', 'Andi Wijaya', 'Teknik Informatika'),
                        ('2424002', 'Siti Aminah', 'Sistem Informasi'),
                        ('2424003', 'Budi Santoso', 'Teknik Informatika')
                    ");
                }

                $this->conn = $serverPdo;
            } catch (PDOException $e) {
                die("<div style='padding:16px;background:#fee2e2;color:#991b1b;font-family:sans-serif;border-radius:8px;margin:20px;'>
                        <strong>Koneksi MySQL Gagal:</strong> Pastikan service <b>MySQL</b> di Laragon / XAMPP sudah dijalankan (Start).<br>
                        <small>Detail teknis: " . htmlspecialchars($e->getMessage()) . "</small>
                     </div>");
            }
        }
        return $this->conn;
    }
}

// =========================================================================
// 2. CORE: ROUTER (Mendukung Route GET & POST)
// =========================================================================
class Router
{
    private array $routes = [
        'GET'  => [],
        'POST' => []
    ];

    /**
     * Mendaftarkan route untuk request GET
     */
    public function get(string $route, string $controller, string $action): void
    {
        $this->routes['GET'][$route] = ['controller' => $controller, 'action' => $action];
    }

    /**
     * Mendaftarkan route untuk request POST (proses form)
     */
    public function post(string $route, string $controller, string $action): void
    {
        $this->routes['POST'][$route] = ['controller' => $controller, 'action' => $action];
    }

    /**
     * Menjalankan controller dan method yang sesuai dengan URL & HTTP Method
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $route  = $_GET['route'] ?? 'home';

        if (isset($this->routes[$method][$route])) {
            $controllerName = $this->routes[$method][$route]['controller'];
            $actionName     = $this->routes[$method][$route]['action'];

            $controller = new $controllerName();
            $controller->$actionName();
        } else {
            http_response_code(404);
            echo "<div style='font-family:sans-serif;padding:40px;text-align:center;'>
                    <h2>404 - Halaman Tidak Ditemukan</h2>
                    <p>Route <strong>" . htmlspecialchars($route) . "</strong> (" . htmlspecialchars($method) . ") tidak terdaftar.</p>
                    <a href='?route=home'>Kembali ke Beranda</a>
                  </div>";
        }
    }
}

// =========================================================================
// 3. CORE: VIEW HELPER (Sanitasi Output dengan htmlspecialchars)
// =========================================================================
class View
{
    /**
     * Helper wajib untuk mengamankan setiap output dari serangan XSS
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Merender kerangka layout utama aplikasi
     */
    public static function renderLayout(string $title, string $activeNav, string $contentHtml): void
    {
        $safeTitle = self::e($title);
        $flashMsg  = $_GET['msg'] ?? null;
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $safeTitle ?> - MVC PBO Lab 12</title>
            <style>
                :root {
                    --bg: #f8fafc;
                    --card: #ffffff;
                    --primary: #2563eb;
                    --primary-hover: #1d4ed8;
                    --danger: #dc2626;
                    --warning: #d97706;
                    --text: #1e293b;
                    --muted: #64748b;
                    --border: #e2e8f0;
                }
                * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
                body { background: var(--bg); color: var(--text); margin: 0; padding: 0; }
                nav { background: #0f172a; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
                nav .brand { font-weight: 700; font-size: 1.1rem; letter-spacing: 0.3px; }
                nav .links a { color: #cbd5e1; text-decoration: none; margin-left: 18px; padding: 6px 12px; border-radius: 6px; font-size: 0.95rem; }
                nav .links a.active, nav .links a:hover { background: #1e293b; color: #fff; }
                .container { max-width: 960px; margin: 28px auto; padding: 0 20px; }
                .card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
                h1, h2 { margin-top: 0; }
                .btn { display: inline-block; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 0.9rem; font-weight: 500; border: none; cursor: pointer; }
                .btn-primary { background: var(--primary); color: #fff; }
                .btn-primary:hover { background: var(--primary-hover); }
                .btn-warning { background: var(--warning); color: #fff; }
                .btn-danger { background: var(--danger); color: #fff; }
                .btn-secondary { background: #e2e8f0; color: var(--text); }
                table { width: 100%; border-collapse: collapse; margin-top: 16px; }
                th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); }
                th { background: #f1f5f9; font-weight: 600; }
                .form-group { margin-bottom: 16px; }
                label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem; }
                input[type="text"] { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 0.95rem; }
                .alert { padding: 12px 16px; border-radius: 6px; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; margin-bottom: 18px; }
                .actions { display: flex; gap: 8px; align-items: center; }
            </style>
        </head>
        <body>
            <nav>
                <div class="brand">Sistem Akademik MVC (Lab 12)</div>
                <div class="links">
                    <a href="?route=home" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Beranda</a>
                    <a href="?route=mahasiswa" class="<?= $activeNav === 'mahasiswa' ? 'active' : '' ?>">Data Mahasiswa</a>
                </div>
            </nav>
            <div class="container">
                <?php if ($flashMsg): ?>
                    <div class="alert"><?= self::e($flashMsg) ?></div>
                <?php endif; ?>
                <div class="card">
                    <?= $contentHtml ?>
                </div>
            </div>
        </body>
        </html>
        <?php
    }
}

// =========================================================================
// 4. MODEL: MAHASISWA MODEL (Akses Data Entitas Utama)
// =========================================================================
class MahasiswaModel
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM mahasiswa ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM mahasiswa WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countAll(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) AS total FROM mahasiswa");
        return (int) $stmt->fetch()['total'];
    }

    public function insert(string $nim, string $nama, string $jurusan): bool
    {
        $stmt = $this->db->prepare("INSERT INTO mahasiswa (nim, nama, jurusan) VALUES (:nim, :nama, :jurusan)");
        return $stmt->execute([
            ':nim'     => trim($nim),
            ':nama'    => trim($nama),
            ':jurusan' => trim($jurusan)
        ]);
    }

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

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM mahasiswa WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}

// =========================================================================
// 5. CONTROLLER 1: HOME CONTROLLER
// =========================================================================
class HomeController
{
    public function index(): void
    {
        $model = new MahasiswaModel();
        $totalMahasiswa = $model->countAll();

        ob_start();
        ?>
        <h2>Selamat Datang di Aplikasi MVC Sederhana</h2>
        <p style="color: var(--muted); line-height: 1.6;">
            Aplikasi ini menerapkan pola arsitektur <strong>Model-View-Controller (MVC)</strong> berbasis OOP PHP
            dengan dukungan <code>Router</code> (GET &amp; POST), 2 Controller (<code>HomeController</code> &amp; <code>MahasiswaController</code>),
            serta sanitasi output <code>htmlspecialchars()</code>.
        </p>
        <div style="background: #f1f5f9; padding: 16px; border-radius: 8px; margin: 20px 0;">
            <strong>Ringkasan Data Saat Ini:</strong><br>
            Total Mahasiswa Terdaftar: <span style="font-size: 1.25rem; font-weight: 700; color: var(--primary);"><?= View::e((string) $totalMahasiswa) ?></span> orang
        </div>
        <a href="?route=mahasiswa" class="btn btn-primary">Kelola Data Mahasiswa &rarr;</a>
        <?php
        $content = ob_get_clean();
        View::renderLayout('Beranda', 'home', $content);
    }
}

// =========================================================================
// 6. CONTROLLER 2: MAHASISWA CONTROLLER (CRUD Lengkap)
// =========================================================================
class MahasiswaController
{
    private MahasiswaModel $model;

    public function __construct()
    {
        $this->model = new MahasiswaModel();
    }

    /**
     * Menampilkan daftar seluruh mahasiswa (READ)
     */
    public function index(): void
    {
        $daftarMahasiswa = $this->model->getAll();

        ob_start();
        ?>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h2 style="margin: 0;">Daftar Mahasiswa</h2>
            <a href="?route=mahasiswa-tambah" class="btn btn-primary">+ Tambah Mahasiswa</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th width="50">No</th>
                    <th>NIM</th>
                    <th>Nama Lengkap</th>
                    <th>Jurusan</th>
                    <th width="170">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarMahasiswa)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--muted);">Belum ada data mahasiswa.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarMahasiswa as $i => $mhs): ?>
                        <tr>
                            <td><?= View::e((string) ($i + 1)) ?></td>
                            <td><strong><?= View::e($mhs['nim']) ?></strong></td>
                            <td><?= View::e($mhs['nama']) ?></td>
                            <td><?= View::e($mhs['jurusan']) ?></td>
                            <td>
                                <div class="actions">
                                    <a href="?route=mahasiswa-edit&id=<?= View::e((string) $mhs['id']) ?>" class="btn btn-warning">Ubah</a>
                                    <form method="POST" action="?route=mahasiswa-hapus" style="margin:0;">
                                        <input type="hidden" name="id" value="<?= View::e((string) $mhs['id']) ?>">
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php
        $content = ob_get_clean();
        View::renderLayout('Daftar Mahasiswa', 'mahasiswa', $content);
    }

    /**
     * Menampilkan form tambah mahasiswa
     */
    public function create(): void
    {
        ob_start();
        ?>
        <h2>Tambah Data Mahasiswa</h2>
        <form method="POST" action="?route=mahasiswa-simpan">
            <div class="form-group">
                <label for="nim">NIM</label>
                <input type="text" id="nim" name="nim" required placeholder="Contoh: 2424005">
            </div>
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" required placeholder="Masukkan nama lengkap">
            </div>
            <div class="form-group">
                <label for="jurusan">Jurusan</label>
                <input type="text" id="jurusan" name="jurusan" required placeholder="Contoh: Teknik Informatika">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Data</button>
            <a href="?route=mahasiswa" class="btn btn-secondary">Batal</a>
        </form>
        <?php
        $content = ob_get_clean();
        View::renderLayout('Tambah Mahasiswa', 'mahasiswa', $content);
    }

    /**
     * Memproses penyimpanan data baru via POST (CREATE)
     */
    public function store(): void
    {
        $nim     = $_POST['nim'] ?? '';
        $nama    = $_POST['nama'] ?? '';
        $jurusan = $_POST['jurusan'] ?? '';

        if ($nim !== '' && $nama !== '' && $jurusan !== '') {
            try {
                $this->model->insert($nim, $nama, $jurusan);
                header('Location: ?route=mahasiswa&msg=' . urlencode('Data mahasiswa berhasil ditambahkan!'));
                exit;
            } catch (PDOException $e) {
                header('Location: ?route=mahasiswa&msg=' . urlencode('Gagal menyimpan: NIM sudah terdaftar.'));
                exit;
            }
        }
        header('Location: ?route=mahasiswa');
        exit;
    }

    /**
     * Menampilkan form ubah data mahasiswa
     */
    public function edit(): void
    {
        $id  = (int) ($_GET['id'] ?? 0);
        $mhs = $this->model->getById($id);

        if (!$mhs) {
            header('Location: ?route=mahasiswa&msg=' . urlencode('Data tidak ditemukan.'));
            exit;
        }

        ob_start();
        ?>
        <h2>Ubah Data Mahasiswa</h2>
        <form method="POST" action="?route=mahasiswa-update">
            <input type="hidden" name="id" value="<?= View::e((string) $mhs['id']) ?>">
            <div class="form-group">
                <label for="nim">NIM</label>
                <input type="text" id="nim" name="nim" value="<?= View::e($mhs['nim']) ?>" required>
            </div>
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" value="<?= View::e($mhs['nama']) ?>" required>
            </div>
            <div class="form-group">
                <label for="jurusan">Jurusan</label>
                <input type="text" id="jurusan" name="jurusan" value="<?= View::e($mhs['jurusan']) ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Perbarui Data</button>
            <a href="?route=mahasiswa" class="btn btn-secondary">Batal</a>
        </form>
        <?php
        $content = ob_get_clean();
        View::renderLayout('Ubah Mahasiswa', 'mahasiswa', $content);
    }

    /**
     * Memproses pembaruan data via POST (UPDATE)
     */
    public function update(): void
    {
        $id      = (int) ($_POST['id'] ?? 0);
        $nim     = $_POST['nim'] ?? '';
        $nama    = $_POST['nama'] ?? '';
        $jurusan = $_POST['jurusan'] ?? '';

        if ($id > 0 && $nim !== '' && $nama !== '' && $jurusan !== '') {
            $this->model->update($id, $nim, $nama, $jurusan);
            header('Location: ?route=mahasiswa&msg=' . urlencode('Data mahasiswa berhasil diperbarui!'));
            exit;
        }
        header('Location: ?route=mahasiswa');
        exit;
    }

    /**
     * Memproses penghapusan data via POST (DELETE)
     */
    public function delete(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->model->delete($id);
            header('Location: ?route=mahasiswa&msg=' . urlencode('Data mahasiswa berhasil dihapus!'));
            exit;
        }
        header('Location: ?route=mahasiswa');
        exit;
    }
}

// =========================================================================
// 7. ENTRY POINT & KONFIGURASI ROUTING
// =========================================================================
$router = new Router();

// Route GET
$router->get('home', 'HomeController', 'index');
$router->get('mahasiswa', 'MahasiswaController', 'index');
$router->get('mahasiswa-tambah', 'MahasiswaController', 'create');
$router->get('mahasiswa-edit', 'MahasiswaController', 'edit');

// Route POST (untuk proses form)
$router->post('mahasiswa-simpan', 'MahasiswaController', 'store');
$router->post('mahasiswa-update', 'MahasiswaController', 'update');
$router->post('mahasiswa-hapus', 'MahasiswaController', 'delete');

// Jalankan aplikasi
$router->dispatch();