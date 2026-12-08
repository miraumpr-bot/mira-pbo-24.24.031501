<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab 11 PBO - CRUD PDO & Uji SQL Injection</title>
    <style>
        :root {
            --bg: #f8fafc;
            --card: #ffffff;
            --text: #1e293b;
            --muted: #64748b;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --danger: #dc2626;
            --success: #16a34a;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background: var(--bg); color: var(--text); margin: 0; padding: 24px; line-height: 1.5; }
        .container { max-width: 1050px; margin: 0 auto; }
        header { margin-bottom: 24px; }
        header h1 { margin: 0 0 6px; font-size: 1.6rem; }
        header p { margin: 0; color: var(--muted); }
        .grid { display: grid; grid-template-columns: 1fr 1.6fr; gap: 20px; margin-bottom: 24px; }
        @media (max-width: 768px) { .grid { grid-template-columns: 1fr; } }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .card h2 { margin-top: 0; font-size: 1.15rem; border-bottom: 1px solid var(--border); padding-bottom: 10px; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 5px; }
        input[type="text"] { width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem; }
        input[type="text"]:focus { outline: none; border-color: var(--primary); }
        .btn { display: inline-block; padding: 9px 16px; border: none; border-radius: 8px; font-weight: 600; font-size: 0.9rem; cursor: pointer; text-decoration: none; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-secondary { background: #e2e8f0; color: var(--text); }
        .btn-sm { padding: 5px 10px; font-size: 0.8rem; }
        .btn-edit { background: #f59e0b; color: #fff; }
        .btn-del { background: var(--danger); color: #fff; }
        table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--border); }
        th { background: #f1f5f9; font-weight: 600; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .code-box { background: #0f172a; color: #38bdf8; padding: 10px 12px; border-radius: 8px; font-family: monospace; font-size: 0.85rem; overflow-x: auto; margin: 8px 0; }
        .badge-vuln { background: #fee2e2; color: #991b1b; padding: 3px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; }
        .badge-safe { background: #dcfce7; color: #166534; padding: 3px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1>Lab 11 PBO: Repository Pattern & PDO</h1>
        <p>Implementasi CRUD Berorientasi Objek dan Pembuktian Keamanan SQL Injection</p>
    </header>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipePesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- BAGIAN 1: FORM TAMBAH/EDIT & DAFTAR DATA (CRUD) -->
    <div class="grid">
        <div class="card">
            <h2><?= $editData ? 'Edit Data Mahasiswa' : 'Tambah Mahasiswa Baru' ?></h2>
            <form method="POST" action="index.php">
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id" value="<?= $editData ? htmlspecialchars($editData['id']) : '' ?>">

                <div class="form-group">
                    <label for="nim">NIM</label>
                    <input type="text" id="nim" name="nim" required placeholder="Contoh: 2424005"
                           value="<?= $editData ? htmlspecialchars($editData['nim']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" required placeholder="Contoh: Rina Marlina"
                           value="<?= $editData ? htmlspecialchars($editData['nama']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="jurusan">Program Studi / Jurusan</label>
                    <input type="text" id="jurusan" name="jurusan" required placeholder="Contoh: Teknik Informatika"
                           value="<?= $editData ? htmlspecialchars($editData['jurusan']) : '' ?>">
                </div>

                <button type="submit" class="btn btn-primary">
                    <?= $editData ? 'Simpan Perubahan' : 'Tambah Data' ?>
                </button>
                <?php if ($editData): ?>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h2>Daftar Mahasiswa (Read, Update, Delete)</h2>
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
                    <?php if (empty($daftarMahasiswa)): ?>
                        <tr><td colspan="4" style="text-align:center;color:var(--muted);">Belum ada data.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daftarMahasiswa as $mhs): ?>
                            <tr>
                                <td><?= htmlspecialchars($mhs['nim']) ?></td>
                                <td><?= htmlspecialchars($mhs['nama']) ?></td>
                                <td><?= htmlspecialchars($mhs['jurusan']) ?></td>
                                <td>
                                    <a href="?edit=<?= $mhs['id'] ?>" class="btn btn-sm btn-edit">Edit</a>
                                    <a href="?hapus=<?= $mhs['id'] ?>" class="btn btn-sm btn-del">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 2: PENGUJIAN SQL INJECTION (TUGAS POIN 3) -->
    <div class="card">
        <h2>Uji Serangan SQL Injection (Rentan vs PDO Prepared Statement)</h2>
        <p style="font-size:0.9rem;color:var(--muted);margin-top:0;">
            Masukkan payload serangan standar seperti <code>' OR '1'='1</code> pada kolom pencarian NIM di bawah untuk melihat perbedaan perilaku antara query string biasa dan PDO Prepared Statement.
        </p>

        <form method="GET" action="index.php" style="display:flex;gap:10px;margin-bottom:20px;">
            <input type="hidden" name="uji_keamanan" value="1">
            <input type="text" name="uji_nim" value="<?= htmlspecialchars($inputUji) ?>" placeholder="Masukkan NIM atau payload SQL injection...">
            <button type="submit" class="btn btn-primary" style="white-space:nowrap;">Jalankan Uji</button>
        </form>

        <?php if ($hasilUjiRentan !== null && $hasilUjiAman !== null): ?>
            <div class="grid" style="grid-template-columns: 1fr 1fr; margin-bottom:0;">
                <!-- Hasil Rentan -->
                <div style="border:1px solid #fecaca;border-radius:10px;padding:15px;background:#fffafb;">
                    <span class="badge-vuln">VERSI RENTAN (String Concatenation)</span>
                    <div class="code-box"><?= htmlspecialchars($hasilUjiRentan['query_tereksekusi']) ?></div>
                    <p style="font-size:0.85rem;">
                        <strong>Hasil:</strong> Ditemukan <strong><?= count($hasilUjiRentan['hasil']) ?></strong> baris data!
                        <?= count($hasilUjiRentan['hasil']) > 1 ? '(Serangan berhasil membocorkan seluruh data tabel!)' : '' ?>
                    </p>
                </div>

                <!-- Hasil Aman -->
                <div style="border:1px solid #bbf7d0;border-radius:10px;padding:15px;background:#f8fffb;">
                    <span class="badge-safe">VERSI AMAN (PDO Prepared Statement)</span>
                    <div class="code-box"><?= htmlspecialchars($hasilUjiAman['query_tereksekusi']) ?></div>
                    <p style="font-size:0.85rem;">
                        <strong>Hasil:</strong> Ditemukan <strong><?= count($hasilUjiAman['hasil']) ?></strong> baris data.
                        (Input dianggap literal string sehingga serangan gagal total).
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>