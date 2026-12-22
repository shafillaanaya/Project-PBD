<?php

class Satuan extends BaseModel
{
    protected string $table = 'satuan'; // Tabel fisik untuk INSERT, UPDATE, DELETE
    protected string $pk = 'idsatuan';
    protected string $label = 'Satuan';
    protected string $desc = 'Satuan Barang';
    protected array $fields = [
        'nama_satuan' => ['label' => 'Nama Satuan', 'type' => 'text', 'max' => 45],
        'status'      => ['label' => 'Status', 'type' => 'select', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
    ];

    // SELECT untuk tabel utama -> dari View v_satuan
    public function all(string $q = ''): array
    {
        $rows = $this->db->query("SELECT * FROM v_satuan ORDER BY idsatuan ASC")->fetchAll();
        if ($q === '') return $rows;
        return array_values(array_filter($rows, function (array $r) use ($q) {
            foreach ($r as $v) {
                if (stripos((string) $v, $q) !== false) return true;
            }
            return false;
        }));
    }

    // SELECT 1 baris untuk form Ubah -> dari View v_satuan
    public function find(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM v_satuan WHERE idsatuan = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    // SELECT jumlah baris untuk badge menu -> dari View v_satuan
    public function count(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM v_satuan")->fetchColumn();
    }
}