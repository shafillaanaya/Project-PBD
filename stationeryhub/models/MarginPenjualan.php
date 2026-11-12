<?php
class MarginPenjualan extends BaseModel
{
    protected string $table = 'v_margin_penjualan';
    protected string $pk = 'idmargin_penjualan';
    protected string $label = 'Margin penjualan';
    protected string $desc = 'Persentase margin harga jual';
    protected array $timestamps = ['created_at', 'updated_at'];
    protected array $fields = [
        'persen' => ['label' => 'Persen (%)', 'type' => 'number', 'step' => 0.1, 'fmt' => 'pct'],
        'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        'iduser' => ['label' => 'Dibuat oleh', 'type' => 'fk', 'ref' => ['user', 'iduser', 'username']],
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
}
