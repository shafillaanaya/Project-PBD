<?php
/** Mengatur alur: menerima request, memanggil model, menampilkan view. */
class Controller
{
    private array $models = [
        'satuan'           => Satuan::class,
        'barang'           => Barang::class,
        'vendor'           => Vendor::class,
        'user'             => User::class,
        'role'             => Role::class,
        'margin_penjualan' => MarginPenjualan::class,
        // Modul Transaksi & Stok:
        'pengadaan'        => Pengadaan::class,
        'penerimaan'       => Penerimaan::class,
        'kartu_stok'       => KartuStok::class,
        'penjualan'        => Penjualan::class,
    ];

    public function __construct()
    {
        session_start();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    }

    private function isAdmin(): bool
    {
        $role = strtolower($_SESSION['auth']['nama_role'] ?? '');
        return str_contains($role, 'admin');
    }

    private function allowedKeys(): array
    {
        if ($this->isAdmin()) {
            return array_keys($this->models);
        }
        return ['penjualan', 'kartu_stok'];
    }

    public function run(): void
    {
        $t = $_GET['t'] ?? '';

        // 1. Tangani Logout
        if ($t === 'logout') {
            unset($_SESSION['auth']);
            $_SESSION['flash'] = ['type' => 'ok', 'msg' => 'Anda telah keluar dari sistem.'];
            header('Location: ?t=login');
            exit;
        }

        // 2. Tangani Halaman Login & Register (jika belum login)
        if (!isset($_SESSION['auth'])) {
            $mode      = ($t === 'register') ? 'register' : 'login';
            $userModel = new User();
            $roles     = $userModel->getSelectableRoles();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
                    http_response_code(400);
                    exit('Token tidak valid.');
                }
                $this->handleAuthPost($mode, $userModel, $roles);
                return;
            }
            $flash = $_SESSION['flash'] ?? null;
            unset($_SESSION['flash']);
            View::auth($mode, $_SESSION['csrf'], $flash, $roles);
            return;
        }

        // 3. Jika sudah login tapi mengakses ?t=login / ?t=register, arahkan ke menu utama
        if ($t === 'login' || $t === 'register' || $t === '') {
            $t = $this->isAdmin() ? 'barang' : 'penjualan';
        }

        // 4. Filter hak akses menu sesuai Role
        $allowed = $this->allowedKeys();
        if (!in_array($t, $allowed, true) || !isset($this->models[$t])) {
            $t = $allowed[0] ?? 'barang';
        }

        $m = new $this->models[$t]();
        $a = $_GET['a'] ?? 'list';

        // 5. Routing POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
                http_response_code(400);
                exit('Token tidak valid.');
            }
            if ($t === 'pengadaan')  { $this->handlePengadaanPost($m, $a); return; }
            if ($t === 'penerimaan') { $this->handlePenerimaanPost($m, $a); return; }
            if ($t === 'penjualan')  { $this->handlePenjualanPost($m, $a); return; }

            $a === 'delete' ? $this->delete($m, $t) : $this->store($m, $t);
            return;
        }

        // 6. Routing GET
        if ($t === 'pengadaan')  { $this->handlePengadaanGet($m, $a); return; }
        if ($t === 'penerimaan') { $this->handlePenerimaanGet($m, $a); return; }
        if ($t === 'kartu_stok') { $this->handleKartuStokGet($m); return; }
        if ($t === 'penjualan')  { $this->handlePenjualanGet($m, $a); return; }

        $a === 'form' ? $this->form($m, $t) : $this->index($m, $t);
    }

    // =========================================================================
    // AUTENTIKASI (LOGIN & REGISTER DENGAN PILIHAN ROLE ADMIN / KASIR)
    // =========================================================================
    private function handleAuthPost(string $mode, User $userModel, array $roles): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $idrole   = (int) ($_POST['idrole'] ?? 0);

        if ($mode === 'register') {
            $confirm = (string) ($_POST['password_confirm'] ?? '');
            if (mb_strlen($username) < 3 || mb_strlen($password) < 4) {
                View::auth('register', $_SESSION['csrf'], ['type' => 'er', 'msg' => 'Username minimal 3 karakter dan password minimal 4 karakter.'], $roles, $username, $idrole);
                return;
            }
            if ($password !== $confirm) {
                View::auth('register', $_SESSION['csrf'], ['type' => 'er', 'msg' => 'Konfirmasi password tidak cocok.'], $roles, $username, $idrole);
                return;
            }
            if (!isset($roles[$idrole])) {
                View::auth('register', $_SESSION['csrf'], ['type' => 'er', 'msg' => 'Silakan pilih peran (Admin atau Kasir).'], $roles, $username, $idrole);
                return;
            }
            if ($userModel->findByUsername($username)) {
                View::auth('register', $_SESSION['csrf'], ['type' => 'er', 'msg' => 'Username sudah terdaftar, pilih yang lain.'], $roles, $username, $idrole);
                return;
            }

            $userModel->register($username, $password, $idrole);
            $_SESSION['flash'] = ['type' => 'ok', 'msg' => 'Registrasi berhasil sebagai ' . $roles[$idrole] . '! Silakan login.'];
            header('Location: ?t=login');
            exit;
        }

        if ($idrole <= 0) {
            View::auth('login', $_SESSION['csrf'], ['type' => 'er', 'msg' => 'Silakan pilih masuk sebagai Admin atau Kasir.'], $roles, $username, $idrole);
            return;
        }

        $user = $userModel->findByUsername($username);
        $validPass = $user && (password_verify($password, $user['password']) || hash_equals((string) $user['password'], $password));

        if (!$validPass) {
            View::auth('login', $_SESSION['csrf'], ['type' => 'er', 'msg' => 'Username atau password salah.'], $roles, $username, $idrole);
            return;
        }

        if ((int) $user['idrole'] !== $idrole) {
            View::auth('login', $_SESSION['csrf'], ['type' => 'er', 'msg' => 'Akun "' . $username . '" terdaftar sebagai ' . $user['nama_role'] . ', bukan role yang Anda pilih.'], $roles, $username, $idrole);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['auth'] = [
            'iduser'    => (int) $user['iduser'],
            'username'  => $user['username'],
            'idrole'    => (int) $user['idrole'],
            'nama_role' => $user['nama_role'],
        ];

        $target = $this->isAdmin() ? 'barang' : 'penjualan';
        $_SESSION['flash'] = ['type' => 'ok', 'msg' => 'Selamat datang kembali, ' . $user['username'] . ' (' . $user['nama_role'] . ')!'];
        header('Location: ?t=' . $target);
        exit;
    }

    private function render(BaseModel $m, string $t, string $body): void
    {
        $menu = [];
        $allowed = $this->allowedKeys();
        foreach ($this->models as $k => $cls) {
            if (in_array($k, $allowed, true)) {
                $o = new $cls();
                $menu[$k] = [$o->label(), $o->count()];
            }
        }
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        View::page($m->label(), $body, $menu, $t, $flash);
    }

    // =========================================================================
    // BAGIAN 1: DATA MASTER
    // =========================================================================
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

    // =========================================================================
    // BAGIAN 2: MODUL PENGADAAN
    // =========================================================================
    private function handlePengadaanGet(Pengadaan $m, string $a): void
    {
        $q = trim($_GET['q'] ?? '');
        if ($a === 'form') {
            $vendors = $m->getActiveVendors();
            $users   = $m->getActiveUsers();
            $this->render($m, 'pengadaan', View::formPengadaan($vendors, $users, $_SESSION['csrf']));
        } elseif ($a === 'detail') {
            $id      = (int) ($_GET['id'] ?? 0);
            $header  = $m->find($id);
            if (!$header) $this->redirect('pengadaan', 'er', 'Pengadaan tidak ditemukan.');
            $details = $m->getDetails($id);
            $barangs = $m->getActiveBarangs();
            $this->render($m, 'pengadaan', View::detailPengadaan($header, $details, $barangs, $_SESSION['csrf']));
        } else {
            $this->render($m, 'pengadaan', View::tablePengadaan($m->all($q), $q));
        }
    }

    private function handlePengadaanPost(Pengadaan $m, string $a): void
    {
        try {
            if ($a === 'create_header') {
                $iduser   = (int) ($_SESSION['auth']['iduser'] ?? 1); // Ambil dari akun yang login
                $idvendor = (int) ($_POST['vendor_idvendor'] ?? 0);
                $newId    = $m->createHeader($iduser, $idvendor);
                $_SESSION['flash'] = ['type' => 'ok', 'msg' => 'Header pengadaan dibuat. Silakan tambah barang.'];
                header("Location: ?t=pengadaan&a=detail&id=$newId");
                exit;
            } elseif ($a === 'add_detail') {
                $idpengadaan  = (int) ($_POST['idpengadaan'] ?? 0);
                $idbarang     = (int) ($_POST['idbarang'] ?? 0);
                $harga_satuan = (int) ($_POST['harga_satuan'] ?? 0);
                $jumlah       = (int) ($_POST['jumlah'] ?? 1);
                $m->addDetail($idpengadaan, $idbarang, $harga_satuan, $jumlah);
                $_SESSION['flash'] = ['type' => 'ok', 'msg' => 'Item barang ditambahkan.'];
                header("Location: ?t=pengadaan&a=detail&id=$idpengadaan");
                exit;
            }
        } catch (PDOException $e) {
            $this->redirect('pengadaan', 'er', 'Error Pengadaan: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // BAGIAN 3: MODUL PENERIMAAN
    // =========================================================================
    private function handlePenerimaanGet(Penerimaan $m, string $a): void
    {
        $q = trim($_GET['q'] ?? '');
        if ($a === 'form') {
            $idpengadaan   = (int) ($_GET['idpengadaan'] ?? 0);
            $listPengadaan = $m->getPengadaanBelumTuntas();
            $items         = $idpengadaan ? $m->getSisaBarangPengadaan($idpengadaan) : [];
            $users         = (new Pengadaan())->getActiveUsers();
            $this->render($m, 'penerimaan', View::formPenerimaan($listPengadaan, $idpengadaan, $items, $users, $_SESSION['csrf']));
        } else {
            $this->render($m, 'penerimaan', View::tablePenerimaan($m->all($q), $q));
        }
    }

    private function handlePenerimaanPost(Penerimaan $m, string $a): void
    {
        try {
            if ($a === 'store_penerimaan') {
                $idpengadaan = (int) ($_POST['idpengadaan'] ?? 0);
                $iduser      = (int) ($_SESSION['auth']['iduser'] ?? 1); // Ambil dari session login
                $terimaArr   = $_POST['jumlah_terima'] ?? [];
                $hargaArr    = $_POST['harga_satuan'] ?? [];

                $adaBarang = false;
                foreach ($terimaArr as $qty) {
                    if ((int) $qty > 0) { $adaBarang = true; break; }
                }
                if (!$adaBarang) {
                    $this->redirect('penerimaan', 'er', 'Isi minimal 1 barang dengan jumlah terima lebih dari 0.');
                }

                $idpenerimaan = $m->createHeader($idpengadaan, $iduser);

                foreach ($terimaArr as $idbarang => $qty) {
                    $qty = (int) $qty;
                    if ($qty > 0) {
                        $harga = (int) ($hargaArr[$idbarang] ?? 0);
                        $m->addDetail($idpenerimaan, (int) $idbarang, $qty, $harga);
                    }
                }

                $this->redirect('penerimaan', 'ok', 'Penerimaan berhasil disimpan & stok otomatis bertambah!');
            }
        } catch (PDOException $e) {
            $this->redirect('penerimaan', 'er', 'Error Penerimaan: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // BAGIAN 4: MODUL KARTU STOK (Read-Only)
    // =========================================================================
    private function handleKartuStokGet(KartuStok $m): void
    {
        $q = trim($_GET['q'] ?? '');
        $this->render($m, 'kartu_stok', View::tableKartuStok($m->all($q), $q, $m->ringkasanStok()));
    }
    // =========================================================================
    // BAGIAN 5: MODUL PENJUALAN (KASIR / POS)
    // =========================================================================

    private function handlePenjualanGet(Penjualan $m, string $a): void
    {
        $q = trim($_GET['q'] ?? '');
        if ($a === 'kasir') {
            if ($this->isAdmin()) {
                $this->redirect('penjualan', 'er', 'Admin hanya dapat melihat riwayat penjualan. Gunakan akun Kasir untuk transaksi.');
            }
            $barangs = $m->getBarangSiapJual();
            $margin  = $m->getActiveMargin();
            $this->render($m, 'penjualan', View::formKasir($barangs, $margin, $_SESSION['csrf']));
        } elseif ($a === 'detail') {
            $id     = (int) ($_GET['id'] ?? 0);
            $header = $m->find($id);
            if (!$header) $this->redirect('penjualan', 'er', 'Transaksi penjualan tidak ditemukan.');
            $details = $m->getDetails($id);
            $this->render($m, 'penjualan', View::detailPenjualan($header, $details));
        } else {
            $this->render($m, 'penjualan', View::tablePenjualan($m->all($q), $q, !$this->isAdmin()));
        }
    }

    private function handlePenjualanPost(Penjualan $m, string $a): void
    {
        if ($a === 'checkout') {
            if ($this->isAdmin()) {
                $this->redirect('penjualan', 'er', 'Admin tidak diizinkan melakukan transaksi kasir.');
            }
            try {
                $iduser    = (int) ($_SESSION['auth']['iduser'] ?? 1);
                $idbarangA = $_POST['idbarang'] ?? [];
                $jumlahA   = $_POST['jumlah'] ?? [];

                $keranjang = [];
                foreach ($idbarangA as $idx => $idb) {
                    $keranjang[] = [
                        'idbarang' => (int) $idb,
                        'jumlah'   => (int) ($jumlahA[$idx] ?? 0),
                    ];
                }

                $newId = $m->simpanTransaksi($iduser, $keranjang);
                $_SESSION['flash'] = ['type' => 'ok', 'msg' => "Transaksi #TRX-$newId berhasil disimpan & stok otomatis berkurang!"];
                header("Location: ?t=penjualan&a=detail&id=$newId");
                exit;
            } catch (Throwable $e) {
                $_SESSION['flash'] = ['type' => 'er', 'msg' => 'Gagal memproses transaksi: ' . $e->getMessage()];
                header('Location: ?t=penjualan&a=kasir');
                exit;
            }
        }
    }
    private function redirect(string $t, string $type, string $msg): void
    {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
        header('Location: ?t=' . $t);
        exit;
    }
}