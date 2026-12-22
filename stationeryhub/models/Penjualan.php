<?php

class Penjualan extends BaseModel
{
    protected string $table = 'penjualan';
    protected string $pk = 'idpenjualan';
    protected string $label = 'Penjualan';
    protected string $desc = 'Data transaksi penjualan';

    // Ambil riwayat penjualan dari View v_penjualan (mendukung pencarian $q)
    public function all(string $q = ''): array
    {
        $rows = $this->db->query("SELECT * FROM v_penjualan")->fetchAll();
        if ($q === '') return $rows;

        return array_values(array_filter($rows, function (array $r) use ($q) {
            foreach ($r as $v) {
                if (stripos((string) $v, $q) !== false) return true;
            }
            return false;
        }));
    }

    // Ambil daftar barang siap jual beserta harga jual (+margin) & stok tersedia
    public function getBarangSiapJual(): array
    {
        return $this->db->query("SELECT * FROM v_barang_siap_jual ORDER BY nama_barang")->fetchAll();
    }

    // Ambil info margin penjualan aktif saat ini (dari View)
    public function getActiveMargin(): ?array
    {
        $st = $this->db->query("SELECT idmargin_penjualan, persen FROM v_margin_penjualan_aktif ORDER BY idmargin_penjualan DESC LIMIT 1");
        return $st->fetch() ?: null;
    }

    /**
     * Memproses transaksi penjualan kasir (SP + Detail Penjualan + Trigger Kartu Stok)
     */
    public function simpanTransaksi(int $idUser, array $keranjang): int
    {
        $margin   = $this->getActiveMargin();
        $idMargin = $margin ? (int) $margin['idmargin_penjualan'] : null;

        // Gabungkan jumlah jika kasir memilih idbarang yang sama di beberapa baris
        $gabungKeranjang = [];
        foreach ($keranjang as $item) {
            $idbarang = (int) ($item['idbarang'] ?? 0);
            $qty      = (int) ($item['jumlah'] ?? 0);
            if ($idbarang <= 0 || $qty <= 0) continue;

            $gabungKeranjang[$idbarang] = ($gabungKeranjang[$idbarang] ?? 0) + $qty;
        }

        if (!$gabungKeranjang) {
            throw new RuntimeException("Keranjang belanja masih kosong.");
        }

        // 1. Validasi stok & hitung subtotal tiap item dari View v_barang_siap_jual
        $subtotal   = 0;
        $itemsValid = [];

        foreach ($gabungKeranjang as $idbarang => $qty) {
            $st = $this->db->prepare("SELECT nama_barang, harga_jual, stok_tersedia FROM v_barang_siap_jual WHERE idbarang = ?");
            $st->execute([$idbarang]);
            $brg = $st->fetch();

            if (!$brg) {
                throw new RuntimeException("Barang tidak ditemukan atau nonaktif.");
            }
            if ($qty > (int) $brg['stok_tersedia']) {
                throw new RuntimeException("Stok '{$brg['nama_barang']}' tidak mencukupi (tersedia: {$brg['stok_tersedia']}).");
            }

            $hargaSatuan = (int) $brg['harga_jual'];
            $subItem     = $hargaSatuan * $qty;
            $subtotal   += $subItem;

            $itemsValid[] = [
                'idbarang' => $idbarang,
                'harga'    => $hargaSatuan,
                'jumlah'   => $qty,
                'subtotal' => $subItem,
            ];
        }

        $ppn   = (int) round($subtotal * 0.11); // Simpan nominal rupiah PPN (11%)
        $total = $subtotal + $ppn;

        // 2. Gunakan Database Transaction agar jika detail gagal, header ikut dibatalkan
        $this->db->beginTransaction();
        try {
            // Memanggil Stored Procedure untuk input Header Penjualan
            $spQuery = "CALL sp_transaksi_penjualan(:iduser, :idmargin, :subtotal, :ppn, :total)";
            $stmtSP = $this->db->prepare($spQuery);
            $stmtSP->execute([
                ':iduser'   => $idUser,
                ':idmargin' => $idMargin,
                ':subtotal' => $subtotal,
                ':ppn'      => $ppn,
                ':total'    => $total,
            ]);

            // Mengambil ID penjualan baru dari Stored Procedure
            $res = $stmtSP->fetch(PDO::FETCH_ASSOC);
            $idPenjualanBaru = (int) ($res['idpenjualan_baru'] ?? $this->db->lastInsertId());
            $stmtSP->closeCursor(); // Menutup cursor SP agar kueri selanjutnya dapat berjalan

            // 3. Input rincian item ke tabel detail_penjualan
            // (Trigger 'tg_before_insert_detail_penjualan' mengecek stok, lalu 'tg_penjualan_ke_kartustok' memotong stok)
            $detailQuery = "INSERT INTO detail_penjualan (harga_satuan, jumlah, subtotal, penjualan_idpenjualan, idbarang) 
                            VALUES (:harga, :jumlah, :subtotal, :idpenjualan, :idbarang)";
            $stmtDetail = $this->db->prepare($detailQuery);

            foreach ($itemsValid as $item) {
                $stmtDetail->execute([
                    ':harga'       => $item['harga'],
                    ':jumlah'      => $item['jumlah'],
                    ':subtotal'    => $item['subtotal'],
                    ':idpenjualan' => $idPenjualanBaru,
                    ':idbarang'    => $item['idbarang'],
                ]);
            }

            $this->db->commit();
            return $idPenjualanBaru;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Ambil rincian item untuk halaman Struk Penjualan (dari View)
    public function getDetails(int $idpenjualan): array
    {
        $st = $this->db->prepare(
            "SELECT * FROM v_detail_penjualan WHERE penjualan_idpenjualan = ?"
        );
        $st->execute([$idpenjualan]);
        return $st->fetchAll();
    }
}