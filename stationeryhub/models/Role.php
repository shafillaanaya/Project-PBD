<?php
class Role extends BaseModel
{
    protected string $table = 'role';
    protected string $pk = 'idrole';
    protected string $label = 'Role';
    protected string $desc = 'Hak Akses Pengguna';
    protected array $fields = [
        'nama_role' => ['label' => 'Nama role', 'type' => 'text', 'max' => 100],
    ];
}
