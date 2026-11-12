<?php
/** Mengatur alur: menerima request, memanggil model, menampilkan view. */
class Controller
{
    private array $models = [
        'satuan' => Satuan::class, 'barang' => Barang::class, 'vendor' => Vendor::class,
        'user' => User::class, 'role' => Role::class, 'margin_penjualan' => MarginPenjualan::class,
    ];

    public function __construct()
    {
        session_start();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    }

    public function run(): void
    {
        $t = $_GET['t'] ?? 'satuan';
        if (!isset($this->models[$t])) $t = 'satuan';
        $m = new $this->models[$t]();
        $a = $_GET['a'] ?? 'list';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(400); exit('Token tidak valid.'); }
            $a === 'delete' ? $this->delete($m, $t) : $this->store($m, $t);
            return;
        }
        $a === 'form' ? $this->form($m, $t) : $this->index($m, $t);
    }

    private function render(BaseModel $m, string $t, string $body): void
    {
        $menu = [];
        foreach ($this->models as $k => $cls) { $o = new $cls(); $menu[$k] = [$o->label(), $o->count()]; }
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        View::page($m->label(), $body, $menu, $t, $flash);
    }

    private function index(BaseModel $m, string $t): void
    {
        $q = trim($_GET['q'] ?? '');
        $this->render($m, $t, View::table($m, $t, $m->all($q), $q, $_SESSION['csrf']));
    }

    private function form(BaseModel $m, string $t, array $data = [], array $err = [], int $id = 0): void
    {
        if (!$data) {
            $id = (int) ($_GET['id'] ?? 0);
            $data = $id ? ($m->find($id) ?? []) : [];
            if ($id && !$data) $this->redirect($t, 'er', 'Data tidak ditemukan.');
        }
        $this->render($m, $t, View::form($m, $t, $id, $data, $err, $_SESSION['csrf']));
    }

    private function store(BaseModel $m, string $t): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $err = $m->validate($_POST, $id);
        if ($err) { $this->form($m, $t, $_POST, $err, $id); return; }
        try {
            $m->save($_POST, $id);
        } catch (PDOException $e) {
            $this->redirect($t, 'er', 'Gagal menyimpan: ' . $e->getMessage());
        }
        $this->redirect($t, 'ok', $id ? 'Data diubah.' : 'Data ditambahkan.');
    }

    private function delete(BaseModel $m, string $t): void
    {
        try {
            $m->delete((int) ($_POST['id'] ?? 0));
            $this->redirect($t, 'ok', 'Data dihapus.');
        } catch (PDOException $e) {
            $msg = ($e->errorInfo[1] ?? 0) == 1451
                ? 'Tidak bisa dihapus: data masih dipakai tabel lain (foreign key).'
                : 'Gagal menghapus data.';
            $this->redirect($t, 'er', $msg);
        }
    }

    private function redirect(string $t, string $type, string $msg): void
    {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
        header('Location: ?t=' . $t);
        exit;
    }
}
