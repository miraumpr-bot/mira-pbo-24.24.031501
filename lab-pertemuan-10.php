<?php

class Siswa
{
    private string $nis;
    private string $nama;

    public function __construct(string $nis, string $nama)
    {
        $this->nis = $nis;
        $this->nama = $nama;
    }

    public function getNis(): string
    {
        return $this->nis;
    }

    public function getNama(): string
    {
        return $this->nama;
    }
}


class Kelas
{
    private string $nama;

    
    private array $daftarSiswa = [];

    public function __construct(string $nama)
    {
        $this->nama = $nama;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

   
    public function tambahSiswa(Siswa $s): void
    {
        $this->daftarSiswa[] = $s;
    }

   
    public function jumlahSiswa(): int
    {
        return count($this->daftarSiswa);
    }

    
    public function daftarNama(): array
    {
        $namaSiswa = [];
        foreach ($this->daftarSiswa as $siswa) {
            $namaSiswa[] = $siswa->getNama();
        }
        return $namaSiswa;
    }
}



$siswa1 = new Siswa("1001", "Andi");
$siswa2 = new Siswa("1002", "Budi");

$kelas = new Kelas("XII IPA 1");
$kelas->tambahSiswa($siswa1);
$kelas->tambahSiswa($siswa2);

echo "Nama Kelas   : " . $kelas->getNama() . "\n";
echo "Jumlah Siswa : " . $kelas->jumlahSiswa() . "\n";
echo "Daftar Nama  : " . implode(", ", $kelas->daftarNama()) . "\n";