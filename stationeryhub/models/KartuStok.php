<?php
class KartuStok extends BaseModel
{
    protected string $table = 'kartu_stok';
    protected string $pk = 'idkartu_stok';
    protected string $label = 'Kartu Stok';
    protected string $desc = 'Riwayat mutasi stok barang masuk dan keluar';

    // Read-Only: Menampilkan riwayat mutasi dari View v_kartu_stok
    public function all(string $q = ''): array
    {
        $rows = $this->db->query("SELECT * FROM v_kartu_stok")->fetchAll();
        if ($q === '') return $rows;

        return array_values(array_filter($rows, function (array $r) use ($q) {
            foreach ($r as $v) {
                if (stripos((string) $v, $q) !== false) return true;
            }
            return false;
        }));
    }
    // Mengambil stok terakhir setiap barang aktif dari View
    public function ringkasanStok(): array
    {
        return $this->db->query(
            "SELECT b.idbarang, b.nama AS nama_barang, s.nama_satuan AS satuan,
                    COALESCE((
                        SELECT k.sisa_stok 
                        FROM v_kartu_stok k 
                        WHERE k.nama_barang = b.nama 
                        ORDER BY k.idkartu_stok DESC 
                        LIMIT 1
                    ), 0) AS stok_akhir
             FROM v_barang b
             LEFT JOIN v_satuan s ON s.idsatuan = b.idsatuan
             WHERE b.status = 1
             ORDER BY b.idbarang ASC"
        )->fetchAll();
    }
}