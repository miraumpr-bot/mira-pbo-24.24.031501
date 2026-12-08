<?php
class Pegawai
{
    protected string $nama;
    protected float $gajiPokok;

    public function __construct(string $nama, float $gajiPokok)
    {
        $this->nama = $nama;
        $this->gajiPokok = $gajiPokok;
    }

    
    public function hitungGaji(): float
    {
        return $this->gajiPokok;
    }

    
    final public function info(): string
    {
        return "Nama: {$this->nama}, Total Gaji: Rp " . number_format($this->hitungGaji(), 0, ',', '.');
    }
}


class Guru extends Pegawai
{
    private int $jamMengajar;

    public function __construct(string $nama, float $gajiPokok, int $jamMengajar)
    {
        
        parent::__construct($nama, $gajiPokok);
        $this->jamMengajar = $jamMengajar;
    }

    public function hitungGaji(): float
    {
        return parent::hitungGaji() + ($this->jamMengajar * 50000);
    }

    
}


class Staf extends Pegawai
{
    private float $tunjangan;

    public function __construct(string $nama, float $gajiPokok, float $tunjangan)
    {
        parent::__construct($nama, $gajiPokok);
        $this->tunjangan = $tunjangan;
    }

    public function hitungGaji(): float
    {
        return parent::hitungGaji() + $this->tunjangan;
    }
}


class Honorer extends Pegawai
{
    private float $gajiPerJam;
    private int $jamKerja;

    public function __construct(string $nama, float $gajiPerJam, int $jamKerja)
    {
        parent::__construct($nama, 0);
        $this->gajiPerJam = $gajiPerJam;
        $this->jamKerja = $jamKerja;
    }

    public function hitungGaji(): float
    {
        return $this->gajiPerJam * $this->jamKerja;
    }
}


class Sekolah
{
   
    private array $daftarPegawai = [];

    public function tambahPegawai(Pegawai $p): void
    {
        $this->daftarPegawai[] = $p;
    }

    public function totalGaji(): float
    {
        $total = 0;
        foreach ($this->daftarPegawai as $pegawai) {
            $total += $pegawai->hitungGaji();
        }
        return $total;
    }

    public function tampilkanSemuaPegawai(): void
    {
        foreach ($this->daftarPegawai as $pegawai) {
            echo $pegawai->info() . "\n";
        }
    }
}


$sekolah = new Sekolah();

// 1. Guru: gajiPokok 4.000.000 + (24 jam * 50.000) = 5.200.000
$guru = new Guru("Budi Santoso", 4000000, 24);

// 2. Staf: gajiPokok 3.500.000 + tunjangan 500.000 = 4.000.000
$staf = new Staf("Siti Aminah", 3500000, 500000);

// 3. Honorer: 25.000 * 80 jam = 2.000.000
$honorer = new Honorer("Andi Wijaya", 25000, 80);

// Menambahkan pegawai ke objek Sekolah
$sekolah->tambahPegawai($guru);
$sekolah->tambahPegawai($staf);
$sekolah->tambahPegawai($honorer);

// Menampilkan rincian dan total gaji
$sekolah->tampilkanSemuaPegawai();
echo "--------------------------------------------------\n";
echo "Total Pengeluaran Gaji Sekolah: Rp " . number_format($sekolah->totalGaji(), 0, ',', '.') . "\n";