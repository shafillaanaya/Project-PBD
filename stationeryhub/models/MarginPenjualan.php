<?php
class MarginPenjualan extends BaseModel
{
    protected string $table = 'margin_penjualan';
    protected string $view  = 'v_margin_penjualan';
    protected string $pk = 'idmargin_penjualan';
    protected string $label = 'Margin penjualan';
    protected string $desc = 'Persentase Margin Harga Jual Barang';
    protected array $timestamps = ['created_at', 'updated_at'];
    protected array $fields = [
        'persen' => ['label' => 'Persen (%)', 'type' => 'number', 'step' => 0.1, 'fmt' => 'pct'],
        'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        'iduser' => ['label' => 'Dibuat oleh', 'type' => 'fk', 'ref' => ['v_user', 'iduser', 'username']],
    ];

    // Master View
    public function getAll() {
        $query = "SELECT * FROM v_margin_penjualan";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // View Aktif
    public function getAktif() {
        $query = "SELECT * FROM v_margin_penjualan_aktif";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Override save() untuk memanggil Stored Procedure sp_insert_margin & sp_update_margin
    public function save(array $post, int $id = 0): void
    {
        $persen = (float) ($post['persen'] ?? 0);
        $status = (int) ($post['status'] ?? 0);
        $iduser = (int) ($post['iduser'] ?? ($_SESSION['auth']['iduser'] ?? 1));

        if ($id === 0) {
            $stmt = $this->db->prepare("CALL sp_insert_margin(?, ?, ?)");
            $stmt->execute([$persen, $status, $iduser]);
        } else {
            $stmt = $this->db->prepare("CALL sp_update_margin(?, ?, ?, ?)");
            $stmt->execute([$id, $persen, $status, $iduser]);
        }
    }
}