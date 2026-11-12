<?php
class Satuan extends BaseModel
{
    protected string $table = 'v_satuan';
    protected string $pk = 'idsatuan';
    protected string $label = 'Satuan';
    protected string $desc = 'Satuan barang (Pcs, Box, Kg)';
    protected array $fields = [
        'nama_satuan' => ['label' => 'Nama satuan', 'type' => 'text', 'max' => 45],
        'status'      => ['label' => 'Status', 'type' => 'select', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
    ];
// Master View (Halaman Kelola Data Satuan)
public function getAll() {
    $query = "SELECT * FROM v_satuan";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// View Aktif (Dipakai untuk Dropdown pilihan Satuan saat tambah barang baru)
public function getAktif() {
    $query = "SELECT * FROM v_satuan_aktif";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}
