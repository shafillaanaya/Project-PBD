<?php
/** Semua keluaran HTML ada di sini. */
class View
{
    public static function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

    public static function page(string $title, string $body, array $menu, string $cur, ?array $flash): void
    {
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
           . '<meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<title>' . self::e($title) . ' – StationeryHub</title><link rel="stylesheet" href="assets/style.css"></head>'
           . '<body><div class="app"><nav><h1>StationeryHub<small>Data master</small></h1>';
        foreach ($menu as $k => [$label, $n]) {
            echo '<a href="?t=' . $k . '" class="' . ($k === $cur ? 'on' : '') . '">' . self::e($label) . '<span>' . $n . '</span></a>';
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
                if ($fmt === 'rp') return 'Rp ' . number_format((float) $v, 0, ',', '.');
                if ($fmt === 'pct') return rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',') . '%';
                return self::e($v);
            default: return self::e($v);
        }
    }

    public static function table(BaseModel $m, string $t, array $rows, string $q, string $token): string
    {
        $pk = $m->pk();
        ob_start();
        echo '<div class="top"><div><h2>' . self::e($m->label()) . '</h2><p>' . self::e($m->desc()) . '</p></div>'
           . '<div class="bar"><form method="get" class="bar"><input type="hidden" name="t" value="' . $t . '">'
           . '<input type="search" name="q" value="' . self::e($q) . '" placeholder="Cari data…" aria-label="Cari data">'
           . '<button class="btn">Cari</button></form>'
           . '<a class="btn p" href="?t=' . $t . '&a=form">Tambah data</a></div></div>';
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
}
