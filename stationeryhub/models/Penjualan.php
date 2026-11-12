<?php

class Penjualan extends BaseModel
{
    protected string $table = 'penjualan';
    protected string $pk = 'idpenjualan';
    protected string $label = 'Penjualan';
    protected string $desc = 'Data transaksi penjualan';

    /**
     * Memproses transaksi penjualan kasir (SP + Detail Penjualan + Trigger Kartu Stok)
     */
    public function simpanTransaksi($idUser, $idMargin, $subtotal, $ppn, $total, $items) {
        try {
            // 1. Memanggil Stored Procedure untuk input Header Penjualan
            $spQuery = "CALL sp_transaksi_penjualan(:iduser, :idmargin, :subtotal, :ppn, :total)";
            $stmtSP = $this->db->prepare($spQuery);
            $stmtSP->execute([
                ':iduser'   => $idUser,
                ':idmargin' => $idMargin,
                ':subtotal' => $subtotal,
                ':ppn'      => $ppn,
                ':total'    => $total
            ]);

            // Mengambil ID penjualan baru dari Stored Procedure
            $res = $stmtSP->fetch(PDO::FETCH_ASSOC);
            $idPenjualanBaru = $res['idpenjualan_baru'];
            $stmtSP->closeCursor(); // Menutup cursor SP agar kueri selanjutnya dapat berjalan

            // 2. Input rincian item ke tabel detail_penjualan
            // (Trigger 'tg_penjualan_ke_kartustok' otomatis memotong stok di database saat baris ini di-INSERT)
            $detailQuery = "INSERT INTO detail_penjualan (harga_satuan, jumlah, subtotal, penjualan_idpenjualan, idbarang) 
                            VALUES (:harga, :jumlah, :subtotal, :idpenjualan, :idbarang)";
            $stmtDetail = $this->db->prepare($detailQuery);

            foreach ($items as $item) {
                $stmtDetail->execute([
                    ':harga'       => $item['harga'],
                    ':jumlah'      => $item['jumlah'],
                    ':subtotal'    => $item['subtotal'],
                    ':idpenjualan' => $idPenjualanBaru,
                    ':idbarang'    => $item['idbarang']
                ]);
            }

            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}