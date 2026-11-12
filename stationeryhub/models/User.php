<?php
class User extends BaseModel
{
    protected string $table = 'user';
    protected string $pk = 'iduser';
    protected string $label = 'User';
    protected string $desc = 'Akun pengguna aplikasi';
    protected array $fields = [
        'username' => ['label' => 'Username', 'type' => 'text', 'max' => 45],
        'password' => ['label' => 'Password', 'type' => 'password', 'max' => 50],
        'idrole'   => ['label' => 'Role', 'type' => 'fk', 'ref' => ['role', 'idrole', 'nama_role']],
    ];

    public function validate(array $d, int $id = 0): array
    {
        $err = parent::validate($d, $id);
        if (!isset($err['username'])) {
            $st = $this->db->prepare('SELECT COUNT(*) FROM `user` WHERE username = ? AND iduser <> ?');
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
}
