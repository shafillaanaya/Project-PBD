<?php
class Penerimaan extends BaseModel
{
    protected string $table = 'penerimaan';
    protected string $pk = 'idpenerimaan';
    protected string $label = 'Penerimaan';
    protected string $desc = 'Penerimaan barang dari pengadaan';

    // Ambil semua riwayat penerimaan dari View
    public function all(string $q = ''): array
    {
        $rows = $this->db->query("SELECT * FROM v_penerimaan")->fetchAll();
        if ($q === '') return $rows;

        return array_values(array_filter($rows, function (array $r) use ($q) {
            foreach ($r as $v) {
                if (stripos((string) $v, $q) !== false) return true;
            }
            return false;
        }));
    }

    // Ambil daftar Pengadaan yang belum tuntas (dari View v_pengadaan_aktif)
    public function getPengadaanBelumTuntas(): array
    {
        return $this->db->query("SELECT * FROM v_pengadaan_aktif")->fetchAll();
    }

    // Ambil daftar barang beserta SISA yang belum diterima untuk pengadaan tertentu (dari View)
    public function getSisaBarangPengadaan(int $idpengadaan): array
    {
        $st = $this->db->prepare(
            "SELECT 
                dp.idbarang,
                dp.nama_barang,
                dp.harga_satuan,
                dp.jumlah AS jumlah_pesan,
                COALESCE((
                    SELECT SUM(dt.jumlah_terima)
                    FROM v_detail_penerimaan dt
                    WHERE dt.idpengadaan = dp.idpengadaan AND dt.barang_idbarang = dp.idbarang
                ), 0) AS sudah_diterima,
                (dp.jumlah - COALESCE((
                    SELECT SUM(dt.jumlah_terima)
                    FROM v_detail_penerimaan dt
                    WHERE dt.idpengadaan = dp.idpengadaan AND dt.barang_idbarang = dp.idbarang
                ), 0)) AS sisa_belum_terima
             FROM v_detail_pengadaan dp
             WHERE dp.idpengadaan = ?"
        );
        $st->execute([$idpengadaan]);
        return $st->fetchAll();
    }

    // Buat Header Penerimaan memanggil Stored Procedure
    public function createHeader(int $idpengadaan, int $iduser): int
    {
        $st = $this->db->prepare("CALL sp_insert_penerimaan(?, ?)");
        $st->execute([$idpengadaan, $iduser]);
        $res = $st->fetch();
        $st->closeCursor(); // Wajib di PDO setelah memanggil Stored Procedure
        return (int) ($res['idpenerimaan_baru'] ?? 0);
    }

    // Simpan Detail Penerimaan (Trigger otomatis mengisi Kartu Stok & update status Pengadaan)
    public function addDetail(int $idpenerimaan, int $idbarang, int $jumlah_terima, int $harga_satuan): bool
    {
        $st = $this->db->prepare(
            "INSERT INTO detail_penerimaan (idpenerimaan, barang_idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima)
             VALUES (?, ?, ?, ?, f_hitung_subtotal(?, ?))"
        );
        return $st->execute([$idpenerimaan, $idbarang, $jumlah_terima, $harga_satuan, $harga_satuan, $jumlah_terima]);
    }
}