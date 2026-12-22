<?php
class Vendor extends BaseModel
{
    protected string $table = 'vendor';
    protected string $view  = 'v_vendor';
    protected string $pk = 'idvendor';
    protected string $label = 'Vendor';
    protected string $desc = 'Pemasok barang';
    protected array $fields = [
        'nama_vendor' => ['label' => 'Nama vendor', 'type' => 'text', 'max' => 100],
        'badan_hukum' => ['label' => 'Badan hukum', 'type' => 'select', 'options' => ['Y' => 'Berbadan hukum', 'N' => 'Tidak']],
        'status'      => ['label' => 'Status', 'type' => 'select', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
    ];

    // Master View (Halaman Kelola Vendor)
    public function getAll() {
        $query = "SELECT * FROM v_vendor";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // View Aktif (Dipakai untuk pilihan Vendor saat Form Pengadaan Barang)
    public function getAktif() {
        $query = "SELECT * FROM v_vendor_aktif";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}