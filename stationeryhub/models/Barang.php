<?php

class Barang extends BaseModel
{
    protected string $table = 'barang';
    protected string $pk = 'idbarang';
    protected string $label = 'Barang';
    protected string $desc = 'Daftar Barang';
    protected array $fields = [
        'jenis'      => ['label' => 'Jenis', 'type' => 'select', 'options' => ['A' => 'A', 'B' => 'B']],
        'nama'       => ['label' => 'Nama barang', 'type' => 'text', 'max' => 45],
        'idsatuan'   => ['label' => 'Satuan', 'type' => 'fk', 'ref' => ['v_satuan', 'idsatuan', 'nama_satuan']],
        'status'     => ['label' => 'Status', 'type' => 'select', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        'harga'      => ['label' => 'Harga (Rp)', 'type' => 'number', 'step' => 1, 'fmt' => 'rp'],
        'harga_jual' => ['label' => 'Harga Jual', 'type' => 'number', 'step' => 1, 'fmt' => 'rp', 'readonly' => true],
    ];

    // SELECT Halaman Admin -> dari View v_barang + View v_satuan + Stored Function f_hitung_harga_jual
    public function all(string $q = ''): array
    {
        $rows = $this->db->query(
            "SELECT v.*, s.nama_satuan AS idsatuan__label, f_hitung_harga_jual(v.idbarang) AS harga_jual 
             FROM v_barang v 
             LEFT JOIN v_satuan s ON s.idsatuan = v.idsatuan 
             ORDER BY v.idbarang ASC"
        )->fetchAll();

        if ($q === '') return $rows;

        return array_values(array_filter($rows, function (array $r) use ($q) {
            foreach ($r as $v) {
                if (stripos((string) $v, $q) !== false) return true;
            }
            return false;
        }));
    }

    // SELECT 1 baris untuk form Ubah -> dari View v_barang
    public function find(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM v_barang WHERE idbarang = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    // SELECT untuk Kasir/Transaksi -> dari View v_barang_aktif + Stored Function
    public function getAktif(): array
    {
        $query = "SELECT id_barang, jenis, nama_barang, satuan, harga_rp,
                         f_hitung_harga_jual(id_barang) AS harga_jual_akhir
                  FROM v_barang_aktif";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}