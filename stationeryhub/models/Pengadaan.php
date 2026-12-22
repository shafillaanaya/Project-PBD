<?php
class Pengadaan extends BaseModel
{
    protected string $table = 'pengadaan';
    protected string $pk = 'idpengadaan';
    protected string $label = 'Pengadaan';
    protected string $desc = 'Transaksi pengadaan barang dari vendor';
    
    public function getActiveVendors(): array
    {
    return $this->db->query("SELECT idvendor, nama_vendor FROM v_vendor_aktif")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function getActiveBarangs(): array
    {
    return $this->db->query("SELECT idbarang, nama, harga FROM v_barang_aktif")->fetchAll();
    }

    public function getActiveUsers(): array
    {
        return $this->db->query("SELECT iduser, username FROM v_user ORDER BY iduser")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Ambil semua daftar pengadaan dari View (mendukung pencarian $q)
    public function all(string $q = ''): array
    {
        $rows = $this->db->query("SELECT * FROM v_pengadaan")->fetchAll();
        if ($q === '') return $rows;

        return array_values(array_filter($rows, function (array $r) use ($q) {
            foreach ($r as $v) {
                if (stripos((string) $v, $q) !== false) return true;
            }
            return false;
        }));
    }

    // Step 1: Buat Header Pengadaan (PPN otomatis 11, subtotal & total = 0)
    public function createHeader(int $iduser, int $idvendor): int
    {
        $st = $this->db->prepare(
            "INSERT INTO pengadaan (timestamp, user_iduser, status, vendor_idvendor, subtotal_nilai, ppn, total_nilai) 
             VALUES (NOW(), ?, 'P', ?, 0, 11, 0)"
        );
        $st->execute([$iduser, $idvendor]);
        return (int) $this->db->lastInsertId();
    }

    // Step 2: Tambah Item Detail Pengadaan (Subtotal dihitung pakai SQL Function)
    public function addDetail(int $idpengadaan, int $idbarang, int $harga_satuan, int $jumlah): bool
    {
        $st = $this->db->prepare(
            "INSERT INTO detail_pengadaan (harga_satuan, jumlah, sub_total, idbarang, idpengadaan) 
             VALUES (?, ?, f_hitung_subtotal(?, ?), ?, ?)"
        );
        return $st->execute([$harga_satuan, $jumlah, $harga_satuan, $jumlah, $idbarang, $idpengadaan]);
    }

    // Ambil rincian barang per ID Pengadaan (dari View)
    public function getDetails(int $idpengadaan): array
    {
        $st = $this->db->prepare(
            "SELECT * FROM v_detail_pengadaan WHERE idpengadaan = ?"
        );
        $st->execute([$idpengadaan]);
        return $st->fetchAll();
    }
}