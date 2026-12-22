<?php
class User extends BaseModel
{
    protected string $table = 'user';
    protected string $pk    = 'iduser';
    protected string $label = 'User';
    protected string $desc  = 'Akun Pengguna Aplikasi';
    protected array $fields = [
        'username' => ['label' => 'Username', 'type' => 'text', 'max' => 45],
        'password' => ['label' => 'Password', 'type' => 'password', 'max' => 50],
        'idrole'   => ['label' => 'Role', 'type' => 'fk', 'ref' => ['role', 'idrole', 'nama_role']],
    ];

    public function all(string $q = ''): array
    {
        $rows = $this->db->query("SELECT *, role AS idrole__label FROM v_user")->fetchAll();
        if ($q === '') return $rows;

        return array_values(array_filter($rows, function (array $r) use ($q) {
            foreach ($r as $v) if (stripos((string) $v, $q) !== false) return true;
            return false;
        }));
    }

    public function options(string $col): array
    {
        if ($col === 'idrole') {
            return $this->db->query("SELECT idrole, nama_role FROM v_role ORDER BY nama_role")->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        return parent::options($col);
    }

    // Ambil pilihan Role Admin & Kasir dari View v_role untuk dropdown Login & Register
    public function getSelectableRoles(): array
    {
        return $this->db->query("
            SELECT idrole, nama_role 
            FROM v_role 
            WHERE LOWER(nama_role) LIKE '%admin%' OR LOWER(nama_role) LIKE '%kasir%'
            ORDER BY idrole ASC
        ")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function validate(array $d, int $id = 0): array
    {
        $err = parent::validate($d, $id);
        if (!isset($err['username'])) {
            $st = $this->db->prepare('SELECT COUNT(*) FROM v_user WHERE username = ? AND iduser <> ?');
            $st->execute([trim($d['username']), $id]);
            if ($st->fetchColumn() > 0) $err['username'] = 'Username sudah dipakai.';
        }
        return $err;
    }

    /** Password disimpan dalam bentuk hash; kosong saat ubah = tidak diganti. */
    protected function prepare(array $d, int $id): array
    {
        $out = parent::prepare($d, $id);
        if ($out['password'] === '') unset($out['password']);
        else $out['password'] = password_hash($out['password'], PASSWORD_DEFAULT);
        return $out;
    }

    // Cari user beserta nama rolenya untuk proses Login (dari View)
    public function findByUsername(string $username): ?array
    {
        $st = $this->db->prepare(
            "SELECT iduser, username, password, idrole, role AS nama_role 
             FROM v_user 
             WHERE username = ? 
             LIMIT 1"
        );
        $st->execute([$username]);
        return $st->fetch() ?: null;
    }

    // Daftarkan user baru (Register) dengan password ter-hash
    public function register(string $username, string $password, int $idrole): bool
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $st = $this->db->prepare("INSERT INTO user (username, password, idrole) VALUES (?, ?, ?)");
        return $st->execute([$username, $hash, $idrole]);
    }
}