<?php

class Barang extends BaseModel
{
    protected string $table = 'v_barang';
    protected string $pk = 'idbarang';
    protected string $label = 'Barang';
    protected string $desc = 'Daftar barang dagang';
    protected array $fields = [
        'jenis'      => ['label' => 'Jenis', 'type' => 'select', 'options' => ['A' => 'A', 'B' => 'B']],
        'nama'       => ['label' => 'Nama barang', 'type' => 'text', 'max' => 45],
        'idsatuan'   => ['label' => 'Satuan', 'type' => 'fk', 'ref' => ['satuan', 'idsatuan', 'nama_satuan']],
        'status'     => ['label' => 'Status', 'type' => 'select', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        'harga'      => ['label' => 'Harga (Rp)', 'type' => 'number', 'step' => 1, 'fmt' => 'rp'],
        'harga_jual' => ['label' => 'Harga Jual', 'type' => 'number', 'step' => 1, 'fmt' => 'rp'],
    ];

    // Dipakai untuk Halaman Admin (Master View - menampilkan semua barang & statusnya)
    public function getAll() {
        $query = "SELECT * FROM v_barang";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Dipakai untuk Halaman Kasir/Transaksi (View Aktif + Stored Function harga jual)
    public function getAktif() {
        $query = "SELECT id_barang, jenis, nama_barang, satuan, harga_rp,
                         f_hitung_harga_jual(id_barang) AS harga_jual_akhir
                  FROM v_barang_aktif";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
