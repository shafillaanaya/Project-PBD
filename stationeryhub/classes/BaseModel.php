<?php
/**
 * Class induk semua tabel master.
 * Class turunan cukup mengisi $table, $pk, $label, $desc, dan $fields (opsional: $view).
 * Aturan DB: Semua SELECT membaca dari VIEW (v_*), sedangkan INSERT/UPDATE/DELETE ke tabel fisik.
 */
abstract class BaseModel
{
    protected string $table;
    protected string $view = '';
    protected string $pk;
    protected string $label;
    protected string $desc = '';
    protected array $fields = [];
    protected array $timestamps = [];   // kolom otomatis (created_at, updated_at)
    protected PDO $db;

    public function __construct() { $this->db = Database::conn(); }

    public function table(): string { return $this->table; }
    public function view(): string
    {
        return $this->view !== '' ? $this->view : $this->toView($this->table);
    }
    public function pk(): string { return $this->pk; }
    public function label(): string { return $this->label; }
    public function desc(): string { return $this->desc; }
    public function fields(): array { return $this->fields; }
    public function timestamps(): array { return $this->timestamps; }

    /** Mengubah nama tabel referensi menjadi nama VIEW (v_*) untuk operasi SELECT/JOIN. */
    protected function toView(string $tbl): string
    {
        return str_starts_with($tbl, 'v_') ? $tbl : 'v_' . $tbl;
    }

    /** READ: hitung total baris lewat VIEW. */
    public function count(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM `{$this->view()}`")->fetchColumn();
    }

    /** READ: semua data lewat VIEW (relasi foreign key ikut di-JOIN lewat VIEW agar tampil namanya). */
    public function all(string $q = ''): array
    {
        $sel = ['t.*']; $join = []; $i = 0;
        foreach ($this->fields as $k => $f) {
            if ($f['type'] === 'fk') {
                $i++; [$rt, $rpk, $rcol] = $f['ref'];
                $rv = $this->toView($rt);
                $join[] = "LEFT JOIN `$rv` j$i ON j$i.`$rpk` = t.`$k`";
                $sel[] = "j$i.`$rcol` AS `{$k}__label`";
            }
        }
        $sql = 'SELECT ' . implode(',', $sel) . " FROM `{$this->view()}` t " . implode(' ', $join) . " ORDER BY t.`{$this->pk}`";
        $rows = $this->db->query($sql)->fetchAll();
        if ($q === '') return $rows;
        return array_values(array_filter($rows, function (array $r) use ($q) {
            foreach ($r as $k => $v) {
                if ($k !== 'password' && stripos((string) $v, $q) !== false) return true;
            }
            return false;
        }));
    }

    /** READ: ambil 1 baris berdasarkan primary key lewat VIEW. */
    public function find(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM `{$this->view()}` WHERE `{$this->pk}` = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** READ: pilihan dropdown untuk field bertipe fk lewat VIEW. */
    public function options(string $field): array
    {
        [$t, $pk, $col] = $this->fields[$field]['ref'];
        $v = $this->toView($t);
        return $this->db->query("SELECT `$pk`, `$col` FROM `$v` ORDER BY `$pk`")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Validasi input, mengembalikan array pesan error per field. */
    public function validate(array $d, int $id = 0): array
    {
        $err = [];
        foreach ($this->fields as $k => $f) {
            if (!empty($f['readonly'])) continue;
            $v = trim((string) ($d[$k] ?? ''));
            if ($v === '') {
                if (!($f['type'] === 'password' && $id)) $err[$k] = $f['label'] . ' wajib diisi.';
                continue;
            }
            if (isset($f['max']) && mb_strlen($v) > $f['max']) $err[$k] = $f['label'] . " maksimal {$f['max']} karakter.";
            if ($f['type'] === 'number' && (!is_numeric($v) || $v < 0)) $err[$k] = $f['label'] . ' harus berupa angka 0 atau lebih.';
            if ($f['type'] === 'select' && !array_key_exists($v, $f['options'])) $err[$k] = $f['label'] . ' tidak valid.';
            if ($f['type'] === 'fk' && !array_key_exists($v, $this->options($k))) $err[$k] = $f['label'] . ' tidak valid.';
        }
        return $err;
    }

    /** Hook untuk class turunan yang perlu mengolah data sebelum disimpan. */
    protected function prepare(array $d, int $id): array
    {
        $out = [];
        foreach ($this->fields as $k => $f) {
            if (!empty($f['readonly'])) continue;
            $out[$k] = trim((string) ($d[$k] ?? ''));
        }
        return $out;
    }

    /** CREATE (id = 0) atau UPDATE (id > 0) ke tabel fisik. */
    public function save(array $d, int $id = 0): void
    {
        $d = $this->prepare($d, $id);
        $cols = array_keys($d);
        if ($id) {
            $set = implode(',', array_map(fn($c) => "`$c` = :$c", $cols));
            $st = $this->db->prepare("UPDATE `{$this->table}` SET $set WHERE `{$this->pk}` = :__id");
            $d['__id'] = $id;
        } else {
            $names = implode(',', array_map(fn($c) => "`$c`", $cols));
            $vals = implode(',', array_map(fn($c) => ":$c", $cols));
            $st = $this->db->prepare("INSERT INTO `{$this->table}` ($names) VALUES ($vals)");
        }
        $st->execute($d);
    }

    /** DELETE ke tabel fisik. */
    public function delete(int $id): void
    {
        $this->db->prepare("DELETE FROM `{$this->table}` WHERE `{$this->pk}` = ?")->execute([$id]);
    }
}