
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_user` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','owner') NOT NULL,
  `failed_attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pelanggan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pelanggan` (
  `id_pelanggan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_pelanggan` varchar(100) NOT NULL,
  `no_wa` varchar(20) NOT NULL,
  `alamat_lengkap` text NOT NULL,
  `rute_default` enum('Area PT','Area Perumahan','Ambil Sendiri') NOT NULL,
  PRIMARY KEY (`id_pelanggan`),
  KEY `idx_pelanggan_no_wa` (`no_wa`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menu` (
  `id_menu` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_menu` varchar(120) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_jual` decimal(12,2) NOT NULL,
  `modal_hpp` decimal(12,2) NOT NULL,
  `kuota_harian` int(10) unsigned NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `gambar` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_menu`),
  KEY `idx_menu_status_aktif` (`status_aktif`),
  CONSTRAINT `chk_menu_harga_jual` CHECK (`harga_jual` > 0),
  CONSTRAINT `chk_menu_modal_hpp` CHECK (`modal_hpp` >= 0),
  CONSTRAINT `chk_menu_kuota_harian` CHECK (`kuota_harian` >= 1)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pesanan` (
  `id_pesanan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pelanggan` int(10) unsigned NOT NULL,
  `id_user` int(10) unsigned DEFAULT NULL,
  `kode_pesanan` varchar(30) NOT NULL,
  `tanggal_pesan` datetime NOT NULL,
  `tanggal_po` date NOT NULL,
  `rute_pengiriman` enum('Area PT','Area Perumahan','Ambil Sendiri') NOT NULL,
  `catatan_order` text DEFAULT NULL,
  `total_harga` decimal(12,2) NOT NULL,
  `total_hpp` decimal(12,2) NOT NULL,
  `status_pesanan` enum('Menunggu Konfirmasi','Dikonfirmasi','Diproses','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Konfirmasi',
  `status_bayar` enum('Belum Bayar','Menunggu Verifikasi','Lunas') NOT NULL DEFAULT 'Belum Bayar',
  PRIMARY KEY (`id_pesanan`),
  UNIQUE KEY `uq_pesanan_kode_pesanan` (`kode_pesanan`),
  KEY `fk_pesanan_pelanggan` (`id_pelanggan`),
  KEY `fk_pesanan_user` (`id_user`),
  KEY `idx_pesanan_po_status` (`tanggal_po`,`status_pesanan`),
  KEY `idx_pesanan_po_rute` (`tanggal_po`,`rute_pengiriman`),
  KEY `idx_pesanan_po_bayar_status` (`tanggal_po`,`status_bayar`,`status_pesanan`),
  CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `chk_pesanan_total_harga` CHECK (`total_harga` >= 0),
  CONSTRAINT `chk_pesanan_total_hpp` CHECK (`total_hpp` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `detail_pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_pesanan` (
  `id_detail` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pesanan` int(10) unsigned NOT NULL,
  `id_menu` int(10) unsigned NOT NULL,
  `qty` int(10) unsigned NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `hpp_satuan` decimal(12,2) NOT NULL,
  `subtotal_harga` decimal(12,2) NOT NULL,
  `subtotal_hpp` decimal(12,2) NOT NULL,
  `catatan_item` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `fk_detail_pesanan_menu` (`id_menu`),
  KEY `idx_detail_pesanan_menu` (`id_pesanan`,`id_menu`),
  CONSTRAINT `fk_detail_pesanan_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_pesanan_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON UPDATE CASCADE,
  CONSTRAINT `chk_detail_qty` CHECK (`qty` >= 1),
  CONSTRAINT `chk_detail_harga_satuan` CHECK (`harga_satuan` >= 0),
  CONSTRAINT `chk_detail_hpp_satuan` CHECK (`hpp_satuan` >= 0),
  CONSTRAINT `chk_detail_subtotal_harga` CHECK (`subtotal_harga` >= 0),
  CONSTRAINT `chk_detail_subtotal_hpp` CHECK (`subtotal_hpp` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pembayaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pembayaran` (
  `id_pembayaran` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pesanan` int(10) unsigned NOT NULL,
  `verified_by` int(10) unsigned DEFAULT NULL,
  `metode_bayar` enum('Transfer Bank','QRIS','E-Wallet','Tunai') NOT NULL,
  `nominal_bayar` decimal(12,2) NOT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `tanggal_bayar` datetime NOT NULL,
  `status_verifikasi` enum('Menunggu Verifikasi','Lunas','Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
  PRIMARY KEY (`id_pembayaran`),
  KEY `fk_pembayaran_verified_by` (`verified_by`),
  KEY `idx_pembayaran_pesanan_status` (`id_pesanan`,`status_verifikasi`),
  CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `chk_pembayaran_nominal` CHECK (`nominal_bayar` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `log_status_pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_status_pesanan` (
  `id_log` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pesanan` int(10) unsigned NOT NULL,
  `changed_by` int(10) unsigned DEFAULT NULL,
  `status_sebelumnya` varchar(30) DEFAULT NULL,
  `status_baru` varchar(30) NOT NULL,
  `waktu_ubah` datetime NOT NULL,
  `keterangan` text DEFAULT NULL,
  PRIMARY KEY (`id_log`),
  KEY `fk_log_status_changed_by` (`changed_by`),
  KEY `idx_log_pesanan_waktu` (`id_pesanan`,`waktu_ubah`),
  CONSTRAINT `fk_log_status_changed_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `fk_log_status_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `biaya_operasional`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `biaya_operasional` (
  `id_biaya` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_user` int(10) unsigned NOT NULL,
  `tanggal_biaya` date NOT NULL,
  `kategori_biaya` enum('Belanja Pasar','Gas','Kemasan','Transport','Lainnya') NOT NULL,
  `deskripsi_biaya` varchar(255) NOT NULL,
  `nominal_biaya` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id_biaya`),
  KEY `fk_biaya_operasional_user` (`id_user`),
  KEY `idx_biaya_tanggal` (`tanggal_biaya`),
  CONSTRAINT `fk_biaya_operasional_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `chk_biaya_nominal` CHECK (`nominal_biaya` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

