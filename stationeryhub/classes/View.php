<?php
/** Semua keluaran HTML ada di sini. */
class View
{
    public static function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

    private static function rp($n): string { return 'Rp ' . number_format((float) $n, 0, ',', '.'); }

    public static function page(string $title, string $body, array $menu, string $cur, ?array $flash): void
    {
        $transaksiKeys = ['pengadaan', 'penerimaan', 'kartu_stok', 'penjualan'];

        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
           . '<meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<title>' . self::e($title) . ' – StationeryHub</title><link rel="stylesheet" href="assets/style.css"></head>'
           . '<body><div class="app"><nav><h1>StationeryHub<small>Sistem Inventori & POS</small></h1>';

        $hasMaster = false;
        $hasTrans  = false;
        foreach ($menu as $k => $_) {
            if (in_array($k, $transaksiKeys, true)) $hasTrans = true;
            else $hasMaster = true;
        }

        if ($hasMaster) {
            echo '<div class="nav-sec">Data Master</div>';
            foreach ($menu as $k => [$label, $n]) {
                if (!in_array($k, $transaksiKeys, true)) {
                    echo '<a href="?t=' . $k . '" class="' . ($k === $cur ? 'on' : '') . '">' . self::e($label) . '</a>';
                }
            }
        }

        if ($hasTrans) {
            echo '<div class="nav-sec">Transaksi & Stok</div>';
            foreach ($menu as $k => [$label, $n]) {
                if (in_array($k, $transaksiKeys, true)) {
                    echo '<a href="?t=' . $k . '" class="' . ($k === $cur ? 'on' : '') . '">' . self::e($label) . '</a>';
                }
            }
        }

        $authUser = $_SESSION['auth'] ?? null;
        if ($authUser) {
            echo '<div style="margin-top:18px;padding-top:12px;border-top:1px solid var(--bd)">'
               . '<div style="padding:4px 10px 8px;font-size:12px;color:var(--mu)">'
               . 'User: <strong style="color:var(--tx)">' . self::e($authUser['username']) . '</strong>'
               . ' <span class="b y" style="margin-left:4px">' . self::e($authUser['nama_role']) . '</span>'
               . '</div>'
               . '<a href="?t=logout" style="color:var(--dn);font-weight:600">Logout</a>'
               . '</div>';
        }

        echo '</nav><main>';
        if ($flash) echo '<div class="fl ' . $flash['type'] . '">' . self::e($flash['msg']) . '</div>';
        echo $body . '</main></div></body></html>';
    }

    private static function cell(array $f, string $k, array $r): string
    {
        $v = $r[$k] ?? '';
        switch ($f['type']) {
            case 'fk': return self::e($r[$k . '__label'] ?? '–');
            case 'select':
                $l = self::e($f['options'][$v] ?? $v);
                return $k === 'status' ? '<span class="b ' . ($v == 1 ? 'y' : 'n') . '">' . $l . '</span>' : $l;
            case 'number':
                $fmt = $f['fmt'] ?? '';
                if ($fmt === 'rp') return self::rp($v);
                if ($fmt === 'pct') return rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',') . '%';
                return self::e($v);
            default: return self::e($v);
        }
    }

    // =========================================================================
    // VIEW DATA MASTER
    // =========================================================================
    public static function table(BaseModel $m, string $t, array $rows, string $q, string $token): string
    {
        $pk = $m->pk();
        ob_start();
        echo '<div class="top"><div><h2>' . self::e($m->label()) . '</h2><p>' . self::e($m->desc()) . '</p></div>'
           . '<div class="bar"><form method="get" class="bar"><input type="hidden" name="t" value="' . $t . '">'
           . '<input type="search" name="q" value="' . self::e($q) . '" placeholder="Cari data…" aria-label="Cari data">'
           . '<button class="btn">Cari</button></form>'
           . '<a class="btn p" href="?t=' . $t . '&a=form">+ Tambah data</a></div></div>';
        echo '<div class="wrap"><table><thead><tr><th>ID</th>';
        foreach ($m->fields() as $f) if ($f['type'] !== 'password') echo '<th>' . self::e($f['label']) . '</th>';
        foreach ($m->timestamps() as $c) echo '<th>' . ($c === 'created_at' ? 'Dibuat' : 'Diubah') . '</th>';
        echo '<th style="text-align:right">Aksi</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td>' . $r[$pk] . '</td>';
            foreach ($m->fields() as $k => $f) if ($f['type'] !== 'password') echo '<td>' . self::cell($f, $k, $r) . '</td>';
            foreach ($m->timestamps() as $c) echo '<td>' . self::e($r[$c]) . '</td>';
            echo '<td class="act"><a class="btn s" href="?t=' . $t . '&a=form&id=' . $r[$pk] . '">Ubah</a>'
               . '<form method="post" action="?t=' . $t . '&a=delete" onsubmit="return confirm(\'Hapus data ini?\')">'
               . '<input type="hidden" name="csrf" value="' . $token . '"><input type="hidden" name="id" value="' . $r[$pk] . '">'
               . '<button class="btn s d">Hapus</button></form></td></tr>';
        }
        echo '</tbody></table>';
        if (!$rows) echo '<div class="em">' . ($q !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data. Klik “Tambah data” untuk mulai.') . '</div>';
        echo '</div>';
        return ob_get_clean();
    }

    public static function form(BaseModel $m, string $t, int $id, array $data, array $err, string $token): string
    {
        ob_start();
        echo '<div class="top"><div><h2>' . ($id ? 'Ubah ' : 'Tambah ') . self::e(mb_strtolower($m->label())) . '</h2></div></div>'
           . '<form method="post" action="?t=' . $t . '&a=save" class="wrap card"><div class="db">'
           . '<input type="hidden" name="csrf" value="' . $token . '"><input type="hidden" name="id" value="' . $id . '">';
        foreach ($m->fields() as $k => $f) {
            if (!empty($f['readonly'])) continue;
            $v = $data[$k] ?? '';
            echo '<label>' . self::e($f['label']);
            if ($f['type'] === 'select' || $f['type'] === 'fk') {
                $opts = $f['type'] === 'fk' ? $m->options($k) : $f['options'];
                echo '<select name="' . $k . '">';
                foreach ($opts as $val => $lbl) echo '<option value="' . self::e($val) . '"' . ((string) $val === (string) $v ? ' selected' : '') . '>' . self::e($lbl) . '</option>';
                echo '</select>';
            } elseif ($f['type'] === 'number') {
                echo '<input type="number" name="' . $k . '" step="' . $f['step'] . '" min="0" value="' . self::e($v) . '">';
            } elseif ($f['type'] === 'password') {
                echo '<input type="password" name="' . $k . '" maxlength="' . $f['max'] . '" autocomplete="new-password" placeholder="' . ($id ? 'Kosongkan jika tidak diubah' : '') . '">';
            } else {
                echo '<input type="text" name="' . $k . '" maxlength="' . $f['max'] . '" value="' . self::e($v) . '">';
            }
            if (isset($err[$k])) echo '<span class="fe">' . self::e($err[$k]) . '</span>';
            echo '</label>';
        }
        echo '</div><div class="df"><a class="btn" href="?t=' . $t . '">Batal</a><button class="btn p">Simpan</button></div></form>';
        return ob_get_clean();
    }

    // =========================================================================
    // VIEW MODUL PENGADAAN
    // =========================================================================
    public static function tablePengadaan(array $rows, string $q): string
    {
        ob_start();
        echo '<div class="top"><div><h2>Pengadaan</h2><p>Daftar Transaksi Pembelian Barang dari Vendor</p></div>'
           . '<div class="bar"><form method="get" class="bar"><input type="hidden" name="t" value="pengadaan">'
           . '<input type="search" name="q" value="' . self::e($q) . '" placeholder="Cari PO / vendor…">'
           . '<button class="btn">Cari</button></form>'
           . '<a class="btn p" href="?t=pengadaan&a=form">+ Buat Pengadaan</a></div></div>';

        echo '<div class="wrap"><table><thead><tr>'
           . '<th>ID PO</th><th>Tanggal</th><th>Vendor</th><th>Dibuat Oleh</th>'
           . '<th class="num">Subtotal</th><th class="num">PPN</th><th class="num">Total Nilai</th>'
           . '<th>Status</th><th style="text-align:right">Aksi</th></tr></thead><tbody>';

        foreach ($rows as $r) {
            $cls = match ($r['status']) { 'S' => 'y', 'B' => 'i', 'P' => 'w', default => 'n' };
            echo '<tr>'
               . '<td>#' . $r['idpengadaan'] . '</td>'
               . '<td>' . self::e($r['tanggal']) . '</td>'
               . '<td>' . self::e($r['nama_vendor']) . '</td>'
               . '<td>' . self::e($r['dibuat_oleh']) . '</td>'
               . '<td class="num">' . self::rp($r['subtotal_nilai']) . '</td>'
               . '<td class="num">' . self::e($r['ppn']) . '%</td>'
               . '<td class="num"><strong>' . self::rp($r['total_nilai']) . '</strong></td>'
               . '<td><span class="b ' . $cls . '">' . self::e($r['status_label']) . '</span></td>'
               . '<td class="act"><a class="btn s" href="?t=pengadaan&a=detail&id=' . $r['idpengadaan'] . '">Detail / Tambah Item</a></td>'
               . '</tr>';
        }
        echo '</tbody></table>';
        if (!$rows) echo '<div class="em">Belum ada transaksi pengadaan. Klik “+ Buat Pengadaan” untuk memulai.</div>';
        echo '</div>';
        return ob_get_clean();
    }

    public static function formPengadaan(array $vendors, array $users, string $token): string
    {
        ob_start();
        $namaPembuat = $_SESSION['auth']['username'] ?? 'Admin';
        echo '<div class="top"><div><h2>Buat pengadaan baru</h2><p>Pilih vendor tujuan pengadaan barang</p></div></div>'
           . '<form method="post" action="?t=pengadaan&a=create_header" class="wrap card"><div class="db">'
           . '<input type="hidden" name="csrf" value="' . $token . '">'
           . '<label>Vendor Aktif<select name="vendor_idvendor" required>';
        foreach ($vendors as $id => $nama) {
            echo '<option value="' . $id . '">' . self::e($nama) . '</option>';
        }
        echo '</select></label>'
           . '<label>Dibuat Oleh'
           . '<input type="text" value="' . self::e($namaPembuat) . '" readonly style="background:#f1f5f9;color:#475569">'
           . '</label>'
           . '</div><div class="df"><a class="btn" href="?t=pengadaan">Batal</a><button class="btn p">Lanjut Pilih Barang →</button></div></form>';
        return ob_get_clean();
    }

    public static function detailPengadaan(array $header, array $details, array $barangs, string $token): string
    {
        ob_start();
        $id = $header['idpengadaan'];
        $statusTxt = match ($header['status']) { 'S' => 'Selesai', 'B' => 'Sebagian', 'P' => 'Proses', default => 'Batal' };

       echo '<div class="top"><div><h2>Detail Pengadaan #' . $id . '</h2><p>Tanggal: ' . self::e($header['tanggal'] ?? $header['created_at'] ?? $header['timestamp'] ?? '-') . '</p></div>'
           . '<div class="bar"><a class="btn" href="?t=pengadaan">← Kembali ke Daftar</a></div></div>';

        echo '<div class="stats">'
           . '<div class="stat"><small>Status Pengadaan</small><strong>' . $statusTxt . '</strong></div>'
           . '<div class="stat"><small>Subtotal</small><strong>' . self::rp($header['subtotal_nilai']) . '</strong></div>'
           . '<div class="stat"><small>PPN (' . $header['ppn'] . '%)</small><strong>' . self::rp($header['subtotal_nilai'] * $header['ppn'] / 100) . '</strong></div>'
           . '<div class="stat hi"><small>Total Nilai Akhir</small><strong>' . self::rp($header['total_nilai']) . '</strong></div>'
           . '</div>';

        if (in_array($header['status'], ['P', 'B'], true)) {
            echo '<div class="wrap card-wide"><form method="post" action="?t=pengadaan&a=add_detail" class="grid-add">'
               . '<input type="hidden" name="csrf" value="' . $token . '">'
               . '<input type="hidden" name="idpengadaan" value="' . $id . '">'
               . '<label>Pilih Barang Aktif<select name="idbarang" id="sel-brg" onchange="document.getElementById(\'inp-hrg\').value=this.options[this.selectedIndex].dataset.harga" required>';
            foreach ($barangs as $b) {
                echo '<option value="' . $b['idbarang'] . '" data-harga="' . $b['harga'] . '">' . self::e($b['nama']) . ' (' . self::rp($b['harga']) . ')</option>';
            }
            $firstHarga = $barangs[0]['harga'] ?? 0;
            echo '</select></label>'
               . '<label>Harga Beli Satuan (Rp)<input type="number" name="harga_satuan" id="inp-hrg" value="' . $firstHarga . '" min="1" required></label>'
               . '<label>Jumlah Pesan<input type="number" name="jumlah" value="1" min="1" required></label>'
               . '<button class="btn p">+ Tambah Item</button></form></div>';
        }

        echo '<div class="wrap"><table><thead><tr>'
           . '<th>NO</th><th>NAMA BARANG</th><th>SATUAN</th><th class="num">HARGA SATUAN</th><th class="num">JUMLAH</th>'
           . '</tr></thead><tbody>';
        $no = 1;
        foreach ($details as $d) {
            echo '<tr>'
               . '<td>' . ($no++) . '</td>'
               . '<td>' . self::e($d['nama_barang']) . '</td>'
               . '<td>' . self::e($d['nama_satuan']) . '</td>'
               . '<td class="num">' . self::rp($d['harga_satuan']) . '</td>'
               . '<td class="num">' . $d['jumlah'] . '</td>'
               . '</tr>';
        }
        echo '</tbody></table>';
        if (!$details) echo '<div class="em">Belum ada barang di pengadaan ini. Tambahkan item melalui form di atas.</div>';
        echo '</div>';
        return ob_get_clean();
    }
    

    // =========================================================================
    // VIEW MODUL PENERIMAAN
    // =========================================================================
    public static function tablePenerimaan(array $rows, string $q): string
    {
        ob_start();
        echo '<div class="top"><div><h2>Penerimaan</h2><p>Riwayat Penerimaan Barang dari Pengadaan Vendor</p></div>'
           . '<div class="bar"><form method="get" class="bar"><input type="hidden" name="t" value="penerimaan">'
           . '<input type="search" name="q" value="' . self::e($q) . '" placeholder="Cari penerimaan / vendor…">'
           . '<button class="btn">Cari</button></form>'
           . '<a class="btn p" href="?t=penerimaan&a=form">+ Buat Penerimaan</a></div></div>';

        echo '<div class="wrap"><table><thead><tr>'
           . '<th>ID Terima</th><th>Tanggal Terima</th><th>Ref. ID PO</th><th>Vendor</th><th>Diterima Oleh</th><th>Status</th>'
           . '</tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr>'
               . '<td>#TRM-' . $r['idpenerimaan'] . '</td>'
               . '<td>' . self::e($r['tanggal']) . '</td>'
               . '<td><a href="?t=pengadaan&a=detail&id=' . $r['idpengadaan'] . '">PO #' . $r['idpengadaan'] . '</a></td>'
               . '<td>' . self::e($r['nama_vendor']) . '</td>'
               . '<td>' . self::e($r['diterima_oleh']) . '</td>'
               . '<td><span class="b y">Diterima</span></td>'
               . '</tr>';
        }
        echo '</tbody></table>';
        if (!$rows) echo '<div class="em">Belum ada riwayat penerimaan barang.</div>';
        echo '</div>';
        return ob_get_clean();
    }

    public static function formPenerimaan(array $listPengadaan, int $selectedId, array $items, array $users, string $token): string
    {
        ob_start();
        echo '<div class="top"><div><h2>Buat Penerimaan Barang</h2><p>Pilih nomor pengadaan yang barangnya sudah tiba</p></div>'
           . '<div class="bar"><a class="btn" href="?t=penerimaan">← Kembali</a></div></div>';

        echo '<div class="wrap card-wide"><form method="get" class="db" style="grid-template-columns:1fr auto;align-items:end">'
           . '<input type="hidden" name="t" value="penerimaan"><input type="hidden" name="a" value="form">'
           . '<label>Pilih Pengadaan (Status Proses / Sebagian)<select name="idpengadaan" onchange="this.form.submit()">'
           . '<option value="">-- Pilih Nomor PO Pengadaan --</option>';
        foreach ($listPengadaan as $po) {
            $sel = ((int) $po['idpengadaan'] === $selectedId) ? ' selected' : '';
            echo '<option value="' . $po['idpengadaan'] . '"' . $sel . '>PO #' . $po['idpengadaan'] . ' – ' . self::e($po['nama_vendor']) . ' (' . $po['tanggal'] . ')</option>';
        }
        echo '</select></label><button class="btn">Muat Barang</button></form></div>';

        if ($selectedId > 0) {
            $namaPenerima = $_SESSION['auth']['username'] ?? 'Admin';
            echo '<form method="post" action="?t=penerimaan&a=store_penerimaan" class="wrap card-wide">'
               . '<input type="hidden" name="csrf" value="' . $token . '">'
               . '<input type="hidden" name="idpengadaan" value="' . $selectedId . '">'
               . '<div class="db" style="max-width:320px"><label>Diterima Oleh'
               . '<input type="text" value="' . self::e($namaPenerima) . '" readonly style="background:#f1f5f9;color:#475569">'
               . '</label></div>'
               . '<table><thead><tr>'
               . '<th>Nama Barang</th><th class="num">Harga Satuan</th><th class="num">Dipesan</th><th class="num">Sudah Diterima</th><th class="num">Sisa</th><th style="width:160px">Jumlah Terima Sekarang</th>'
               . '</tr></thead><tbody>';

            foreach ($items as $it) {
                $sisa = (int) $it['sisa_belum_terima'];
                $bid  = $it['idbarang'];
                echo '<tr>'
                   . '<td>' . self::e($it['nama_barang']) . '</td>'
                   . '<td class="num">' . self::rp($it['harga_satuan']) . '<input type="hidden" name="harga_satuan[' . $bid . ']" value="' . $it['harga_satuan'] . '"></td>'
                   . '<td class="num">' . $it['jumlah_pesan'] . '</td>'
                   . '<td class="num">' . $it['sudah_diterima'] . '</td>'
                   . '<td class="num"><strong>' . $sisa . '</strong></td>'
                   . '<td>';
                if ($sisa > 0) {
                    echo '<input type="number" name="jumlah_terima[' . $bid . ']" min="0" max="' . $sisa . '" value="' . $sisa . '">';
                } else {
                    echo '<span class="b y">Tuntas</span><input type="hidden" name="jumlah_terima[' . $bid . ']" value="0">';
                }
                echo '</td></tr>';
            }

            echo '</tbody></table>'
               . '<div class="df"><a class="btn" href="?t=penerimaan">Batal</a><button class="btn p">Simpan Penerimaan & Tambah Stok</button></div>'
               . '</form>';
        }
        return ob_get_clean();
    }

    // =========================================================================
    // VIEW MODUL KARTU STOK (Read-Only)
    // =========================================================================
    public static function tableKartuStok(array $rows, string $q, array $stokBarang = []): string
    {
        ob_start();
        echo '<div class="top"><div><h2>Kartu Stok</h2><p>Log Mutasi Stok Masuk & Keluar</p></div>'
           . '<div class="bar"><form method="get" class="bar"><input type="hidden" name="t" value="kartu_stok">'
           . '<input type="search" name="q" value="' . self::e($q) . '" placeholder="Cari nama barang / jenis…">'
           . '<button class="btn">Cari</button></form></div></div>';

        // Ringkasan Sisa Stok Terkini per Barang
        if ($stokBarang) {
            echo '<div class="stats" style="margin-bottom:16px">';
            foreach ($stokBarang as $st) {
                $jml = (int) $st['stok_akhir'];
                $hi  = $jml <= 3 ? ' style="border-color:var(--dn)"' : '';
                echo '<div class="stat"' . $hi . '>'
                   . '<small>' . self::e($st['nama_barang']) . '</small>'
                   . '<strong>' . $jml . ' <span style="font-size:13px;font-weight:500;color:var(--mu)">' . self::e($st['satuan']) . '</span></strong>'
                   . '</div>';
            }
            echo '</div>';
        }

        echo '<div class="wrap"><table><thead><tr>'
           . '<th>ID Log</th><th>Waktu Mutasi</th><th>Nama Barang</th><th>Satuan</th><th>Jenis Transaksi</th>'
           . '<th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Sisa Stok</th><th>ID Ref.</th>'
           . '</tr></thead><tbody>';

        foreach ($rows as $r) {
            $isMasuk = ($r['jenis_transaksi'] === 'M');
            echo '<tr>'
               . '<td>' . $r['idkartu_stok'] . '</td>'
               . '<td>' . self::e($r['tanggal']) . '</td>'
               . '<td><strong>' . self::e($r['nama_barang']) . '</strong></td>'
               . '<td>' . self::e($r['satuan']) . '</td>'
               . '<td><span class="b ' . ($isMasuk ? 'y' : 'n') . '">' . self::e($r['keterangan']) . '</span></td>'
               . '<td class="num" style="color:var(--ok);font-weight:600">' . ($r['masuk'] > 0 ? '+' . $r['masuk'] : '–') . '</td>'
               . '<td class="num" style="color:var(--dn);font-weight:600">' . ($r['keluar'] > 0 ? '-' . $r['keluar'] : '–') . '</td>'
               . '<td class="num"><strong>' . $r['sisa_stok'] . '</strong></td>'
               . '<td>#' . $r['idtransaksi'] . '</td>'
               . '</tr>';
        }
        echo '</tbody></table>';
        if (!$rows) echo '<div class="em">Belum ada riwayat pergerakan stok.</div>';
        echo '</div>';
        return ob_get_clean();
    }
    

    // =========================================================================
    // VIEW MODUL PENJUALAN (KASIR)
    // =========================================================================
    public static function tablePenjualan(array $rows, string $q, bool $canTransact = true): string
    {
        ob_start();
        echo '<div class="top"><div><h2>Penjualan (Kasir)</h2><p>Riwayat Transaksi Penjualan Barang ke Pelanggan</p></div>'
           . '<div class="bar"><form method="get" class="bar"><input type="hidden" name="t" value="penjualan">'
           . '<input type="search" name="q" value="' . self::e($q) . '" placeholder="Cari transaksi / kasir…">'
           . '<button class="btn">Cari</button></form>';
        if ($canTransact) {
            echo '<a class="btn p" href="?t=penjualan&a=kasir">+ Transaksi Kasir Baru</a>';
        }
        echo '</div></div>';

        echo '<div class="wrap"><table><thead><tr>'
           . '<th>No. Nota</th><th>Waktu Transaksi</th><th>Kasir</th>'
           . '<th class="num">Subtotal</th><th class="num">PPN</th><th class="num">Total Bayar</th>'
           . '<th style="text-align:right">Aksi</th></tr></thead><tbody>';

        foreach ($rows as $r) {
            echo '<tr>'
               . '<td><strong>#TRX-' . $r['idpenjualan'] . '</strong></td>'
               . '<td>' . self::e($r['tanggal']) . '</td>'
               . '<td>' . self::e($r['kasir']) . '</td>'
               . '<td class="num">' . self::rp($r['subtotal_nilai']) . '</td>'
               . '<td class="num">' . self::rp($r['ppn']) . '</td>'
               . '<td class="num"><strong style="color:var(--ok)">' . self::rp($r['total_nilai']) . '</strong></td>'
               . '<td class="act"><a class="btn s" href="?t=penjualan&a=detail&id=' . $r['idpenjualan'] . '">Lihat Struk</a></td>'
               . '</tr>';
        }
        echo '</tbody></table>';
        if (!$rows) echo '<div class="em">Belum ada transaksi penjualan. Klik “+ Transaksi Kasir Baru” untuk mulai melayani pembeli.</div>';
        echo '</div>';
        return ob_get_clean();
    }

    public static function formKasir(array $barangs, ?array $margin, string $token): string
    {
        ob_start();
        $persenMargin = $margin['persen'] ?? 0;
        echo '<div class="top"><div><h2>Kasir / Transaksi Baru</h2><p>Margin aktif: <strong>+' . $persenMargin . '%</strong> &bull; PPN otomatis <strong>11%</strong></p></div>'
           . '<div class="bar"><a class="btn" href="?t=penjualan">&larr; Riwayat Penjualan</a></div></div>';

        if (!$barangs) {
            echo '<div class="wrap"><div class="em">Belum ada barang aktif atau stok gudang masih 0. Silakan lakukan Pengadaan & Penerimaan terlebih dahulu.</div></div>';
            return ob_get_clean();
        }

        echo '<form method="post" action="?t=penjualan&a=checkout" class="wrap card-wide">'
           . '<input type="hidden" name="csrf" value="' . $token . '">'
           . '<div class="db">'
           . '<div style="display:flex;justify-content:space-between;align-items:center">'
           . '<strong>Daftar Item Belanja</strong>'
           . '<button type="button" class="btn s" onclick="tambahBaris()">+ Tambah Baris Barang</button>'
           . '</div>'
           . '<div id="keranjang-list" style="display:grid;gap:10px">';

        echo '<div class="baris-item" style="display:grid;grid-template-columns:2.4fr 1fr 1fr auto;gap:10px;align-items:end">'
           . '<label>Barang (Harga Jual &amp; Stok)<select name="idbarang[]" onchange="hitungTotal()" required>';
        foreach ($barangs as $b) {
            $stok = (int) $b['stok_tersedia'];
            $dis  = $stok <= 0 ? ' disabled' : '';
            echo '<option value="' . $b['idbarang'] . '" data-harga="' . $b['harga_jual'] . '" data-stok="' . $stok . '"' . $dis . '>'
               . self::e($b['nama_barang']) . ' – ' . self::rp($b['harga_jual']) . ' (Stok: ' . $stok . ' ' . self::e($b['nama_satuan']) . ')'
               . '</option>';
        }
        echo '</select></label>'
           . '<label>Qty Beli<input type="number" name="jumlah[]" value="1" min="1" oninput="hitungTotal()" required></label>'
           . '<label>Subtotal Item<input type="text" class="sub-item" value="Rp 0" readonly></label>'
           . '<button type="button" class="btn s d" onclick="hapusBaris(this)">Hapus</button>'
           . '</div>';

        echo '</div></div>'
           . '<div class="stats" style="margin:0 20px 16px">'
           . '<div class="stat"><small>Subtotal</small><strong id="txt-sub">Rp 0</strong></div>'
           . '<div class="stat"><small>PPN (11%)</small><strong id="txt-ppn">Rp 0</strong></div>'
           . '<div class="stat hi"><small>Total Harus Dibayar</small><strong id="txt-tot">Rp 0</strong></div>'
           . '</div>'
           . '<div class="df"><a class="btn" href="?t=penjualan">Batal</a><button class="btn p">Proses Pembayaran &amp; Simpan</button></div>'
           . '</form>';

        echo '<script>
        function fmtRp(n){ return "Rp " + Math.round(n).toLocaleString("id-ID"); }
        function hitungTotal(){
            let sub = 0;
            document.querySelectorAll(".baris-item").forEach(row => {
                const sel = row.querySelector("select");
                const opt = sel.options[sel.selectedIndex];
                const hrg = parseFloat(opt?.dataset?.harga || 0);
                const qty = parseInt(row.querySelector("input[type=number]").value || 0);
                const s = hrg * qty;
                row.querySelector(".sub-item").value = fmtRp(s);
                sub += s;
            });
            const ppn = Math.round(sub * 0.11);
            document.getElementById("txt-sub").textContent = fmtRp(sub);
            document.getElementById("txt-ppn").textContent = fmtRp(ppn);
            document.getElementById("txt-tot").textContent = fmtRp(sub + ppn);
        }
        function tambahBaris(){
            const list = document.getElementById("keranjang-list");
            const clone = list.firstElementChild.cloneNode(true);
            clone.querySelector("input[type=number]").value = 1;
            list.appendChild(clone);
            hitungTotal();
        }
        function hapusBaris(btn){
            const list = document.getElementById("keranjang-list");
            if(list.children.length > 1){ btn.closest(".baris-item").remove(); hitungTotal(); }
        }
        hitungTotal();
        </script>';

        return ob_get_clean();
    }

    public static function detailPenjualan(array $header, array $details): string
    {
        ob_start();
        $id = $header['idpenjualan'];
        echo '<div class="top"><div><h2>Struk Penjualan #TRX-' . $id . '</h2><p>Waktu Transaksi: ' . self::e($header['tanggal']) . '</p></div>'
           . '<div class="bar"><a class="btn" href="?t=penjualan">&larr; Kembali</a><a class="btn p" href="?t=penjualan&a=kasir">+ Transaksi Baru</a></div></div>';

        echo '<div class="stats">'
           . '<div class="stat"><small>Subtotal</small><strong>' . self::rp($header['subtotal_nilai']) . '</strong></div>'
           . '<div class="stat"><small>PPN (11%)</small><strong>' . self::rp($header['ppn']) . '</strong></div>'
           . '<div class="stat hi"><small>Total Dibayar</small><strong>' . self::rp($header['total_nilai']) . '</strong></div>'
           . '</div>';

        echo '<div class="wrap"><table><thead><tr>'
           . '<th>No</th><th>Nama Barang</th><th>Satuan</th><th class="num">Harga Jual</th><th class="num">Qty</th><th class="num">Subtotal</th>'
           . '</tr></thead><tbody>';
        $no = 1;
        foreach ($details as $d) {
            echo '<tr>'
               . '<td>' . ($no++) . '</td>'
               . '<td><strong>' . self::e($d['nama_barang']) . '</strong></td>'
               . '<td>' . self::e($d['nama_satuan']) . '</td>'
               . '<td class="num">' . self::rp($d['harga_satuan']) . '</td>'
               . '<td class="num">' . $d['jumlah'] . '</td>'
               . '<td class="num"><strong>' . self::rp($d['subtotal']) . '</strong></td>'
               . '</tr>';
        }
        echo '</tbody></table></div>';
        return ob_get_clean();
    }

    // =========================================================================
    // VIEW LOGIN & REGISTER
    // =========================================================================
    public static function auth(string $mode, string $token, ?array $flash, array $roles = [], string $oldUser = '', int $oldRole = 0): void
    {
        $isReg = ($mode === 'register');
        $title = $isReg ? 'Daftar Akun Baru' : 'Masuk ke Sistem';

        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
           . '<meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<title>' . $title . ' – StationeryHub</title><link rel="stylesheet" href="assets/style.css">'
           . '<style>'
           . '.auth-wrap{min-height:100vh;display:grid;place-items:center;padding:20px;background:var(--bg)}'
           . '.auth-card{width:100%;max-width:400px;background:var(--sf);border:1px solid var(--bd);border-radius:12px;padding:28px 24px}'
           . '.auth-head{text-align:center;margin-bottom:20px}'
           . '.auth-head h2{margin:0;font:700 22px/1.2 var(--fh);color:var(--ac)}'
           . '.auth-head p{margin:4px 0 0;font-size:13px;color:var(--mu)}'
           . '.auth-form{display:grid;gap:14px}'
           . '.auth-form label{display:grid;gap:4px;font-size:13px;color:var(--mu)}'
           . '.auth-foot{margin-top:16px;padding-top:14px;border-top:1px solid var(--bd);text-align:center;font-size:13px;color:var(--mu)}'
           . '.auth-foot a{color:var(--ac);font-weight:600;text-decoration:none}'
           . '</style></head><body><div class="auth-wrap"><div class="auth-card">';

        echo '<div class="auth-head">'
           . '<h2>StationeryHub</h2>'
           . '<p>' . ($isReg ? 'Buat akun baru sebagai Admin atau Kasir' : 'Silakan masuk sesuai peran akun Anda') . '</p>'
           . '</div>';

        if ($flash) {
            echo '<div class="fl ' . $flash['type'] . '">' . self::e($flash['msg']) . '</div>';
        }

        $actionUrl = $isReg ? '?t=register' : '?t=login';
        echo '<form method="post" action="' . $actionUrl . '" class="auth-form">'
           . '<input type="hidden" name="csrf" value="' . $token . '">'
           . '<label>Username<input type="text" name="username" value="' . self::e($oldUser) . '" placeholder="Masukkan username" required autofocus></label>'
           . '<label>Password<input type="password" name="password" placeholder="Minimal 4 karakter" required></label>';

        if ($isReg) {
            echo '<label>Konfirmasi Password<input type="password" name="password_confirm" placeholder="Ulangi password" required></label>';
        }

        echo '<label>' . ($isReg ? 'Daftar Sebagai' : 'Masuk Sebagai') . '<select name="idrole" required>'
           . '<option value="">-- Pilih Peran (Admin / Kasir) --</option>';
        foreach ($roles as $rid => $rname) {
            $sel = ((int) $rid === $oldRole) ? ' selected' : '';
            echo '<option value="' . (int) $rid . '"' . $sel . '>' . self::e($rname) . '</option>';
        }
        echo '</select></label>'
           . '<button type="submit" class="btn p" style="width:100%;justify-content:center;padding:10px">'
           . ($isReg ? 'Daftar Sekarang' : 'Masuk ke Sistem')
           . '</button></form>';

        echo '<div class="auth-foot">';
        if ($isReg) {
            echo 'Sudah punya akun? <a href="?t=login">Masuk di sini</a>';
        } else {
            echo 'Belum punya akun? <a href="?t=register">Daftar di sini</a>';
        }
        echo '</div></div></div></body></html>';
    }
}