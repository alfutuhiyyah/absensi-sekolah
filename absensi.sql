-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Feb 25, 2026 at 05:17 AM
-- Server version: 8.0.30
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `attendance-qr-rfid-face`
--

-- --------------------------------------------------------

--
-- Table structure for table `absensi`
--

CREATE TABLE `absensi` (
  `id` int NOT NULL,
  `nis` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `waktu_masuk` datetime DEFAULT NULL,
  `keterangan` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'Hadir',
  `input_by` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `waktu_pulang` datetime DEFAULT NULL,
  `break1_out` datetime DEFAULT NULL,
  `break1_in` datetime DEFAULT NULL,
  `break2_out` datetime DEFAULT NULL,
  `break2_in` datetime DEFAULT NULL,
  `status_kehadiran` enum('Tepat Waktu','Terlambat') COLLATE utf8mb4_unicode_ci DEFAULT 'Tepat Waktu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `absensi_guru`
--

CREATE TABLE `absensi_guru` (
  `id` int NOT NULL,
  `guru_id` int NOT NULL,
  `tanggal` date NOT NULL,
  `waktu_hadir` datetime DEFAULT NULL,
  `lat_hadir` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `long_hadir` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_hadir` enum('Hadir','Telat') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `waktu_pulang` datetime DEFAULT NULL,
  `lat_pulang` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `long_pulang` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_izin` enum('Hadir','Sakit','Izin','Alpha') COLLATE utf8mb4_unicode_ci DEFAULT 'Alpha',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `foto_bukti` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `guru_mapel`
--

CREATE TABLE `guru_mapel` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `mapel_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jenis_pelanggaran`
--

CREATE TABLE `jenis_pelanggaran` (
  `id` int NOT NULL,
  `kategori_id` int NOT NULL,
  `nama_pelanggaran` varchar(255) NOT NULL,
  `sanksi` varchar(255) NOT NULL,
  `poin_minus` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jenis_pelanggaran`
--

INSERT INTO `jenis_pelanggaran` (`id`, `kategori_id`, `nama_pelanggaran`, `sanksi`, `poin_minus`) VALUES
(1, 1, 'Datang terlambat', 'Teguran lisan, pencatatan, tugas kebersihan', 0),
(2, 1, 'Tidak memakai atribut lengkap', 'Teguran, melengkapi atribut', 0),
(3, 1, 'Rambut tidak sesuai aturan', 'Teguran, diminta merapikan', 0),
(4, 1, 'Mengobrol saat pelajaran', 'Teguran lisan, pindah tempat duduk', 0),
(5, 1, 'Makan/minum di kelas', 'Teguran, bersihkan kelas', 0),
(6, 2, 'Bolos/Meninggalkan kelas', 'Peringatan tertulis, panggil orang tua', 0),
(7, 2, 'Berkata kasar', 'Teguran keras, Push up 20 kali, Pembinaan BK', 0),
(8, 2, 'Tidak hormat pada guru', 'Surat pernyataan, pembinaan', 0),
(9, 2, 'Merusak fasilitas ringan', 'Mengganti/memperbaiki', 0),
(10, 2, 'Membawa HP tanpa izin', 'Penyitaan sementara', 0),
(11, 2, 'Membuat keributan', 'Tugas sosial/pembinaan', 0),
(12, 2, 'Alpha (Tidak masuk)', 'Membersihkan lingkungan sekolah', 0),
(13, 3, 'Berkelahi, Bullying berlebihan, Pemalsuan Tanda Tangan', 'Skorsing, Pembinaan BK, Panggil Orang Tua', 0),
(14, 3, 'Merokok/Vape', 'Skorsing, surat pernyataan', 0),
(15, 3, 'Vandalisme Berat', 'Ganti rugi, skorsing', 0),
(16, 3, 'Pelecehan', 'Skorsing/tindakan sesuai aturan', 0),
(17, 4, 'Narkoba/Miras, Asusila', 'Dikembalikan ke orang tua (DO)', 0),
(18, 4, 'Pencurian, Kriminal', 'Skorsing/Disiplin/Hukum', 0);

-- --------------------------------------------------------

--
-- Table structure for table `kategori_pelanggaran`
--

CREATE TABLE `kategori_pelanggaran` (
  `id` int NOT NULL,
  `nama_kategori` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori_pelanggaran`
--

INSERT INTO `kategori_pelanggaran` (`id`, `nama_kategori`) VALUES
(1, 'Ringan'),
(2, 'Sedang'),
(3, 'Berat'),
(4, 'Sangat Berat');

-- --------------------------------------------------------

--
-- Table structure for table `kelas`
--

CREATE TABLE `kelas` (
  `id` int NOT NULL,
  `nama_kelas` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kiosk_tokens`
--

CREATE TABLE `kiosk_tokens` (
  `id` int NOT NULL,
  `token` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kiosk_tokens`
--

INSERT INTO `kiosk_tokens` (`id`, `token`, `updated_at`, `expires_at`) VALUES
(1, 'J26VY9', '2026-02-24 15:46:29', '2026-02-24 15:51:29');

-- --------------------------------------------------------

--
-- Table structure for table `libur_manual`
--

CREATE TABLE `libur_manual` (
  `id` int NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mata_pelajaran`
--

CREATE TABLE `mata_pelajaran` (
  `id` int NOT NULL,
  `nama_mapel` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mata_pelajaran`
--

INSERT INTO `mata_pelajaran` (`id`, `nama_mapel`) VALUES
(1, 'Pendidikan Agama');

-- --------------------------------------------------------

--
-- Table structure for table `nilai_tugas`
--

CREATE TABLE `nilai_tugas` (
  `id` int NOT NULL,
  `siswa_id` int NOT NULL,
  `mapel_id` int NOT NULL,
  `judul_tugas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai` int NOT NULL,
  `kelas` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `semester` enum('Ganjil','Genap') COLLATE utf8mb4_unicode_ci DEFAULT 'Ganjil',
  `tahun_ajaran` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_input` datetime DEFAULT CURRENT_TIMESTAMP,
  `guru_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pelanggaran_siswa`
--

CREATE TABLE `pelanggaran_siswa` (
  `id` int NOT NULL,
  `nis` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_pelanggaran_id` int NOT NULL,
  `dilaporkan_oleh` int NOT NULL,
  `bukti_media` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe_media` enum('foto','video') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','verified','rejected') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `catatan_pelapor` text COLLATE utf8mb4_unicode_ci,
  `diverifikasi_oleh` int DEFAULT NULL,
  `catatan_verifikator` text COLLATE utf8mb4_unicode_ci,
  `waktu_pelanggaran` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `waktu_verifikasi` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id` int NOT NULL,
  `nama_sekolah` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'Sekolah Kita',
  `jam_masuk` time DEFAULT '07:00:00',
  `jam_pulang_min` time DEFAULT '12:00:00',
  `jam_ist1_mulai` time DEFAULT NULL,
  `jam_ist1_selesai` time DEFAULT NULL,
  `jam_ist2_mulai` time DEFAULT NULL,
  `jam_ist2_selesai` time DEFAULT NULL,
  `mode_absen_pulang` tinyint DEFAULT '1',
  `timezone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Asia/Jakarta',
  `libur_pekanan` enum('minggu','sabtu_minggu') COLLATE utf8mb4_unicode_ci DEFAULT 'minggu',
  `wa_mode` tinyint(1) DEFAULT '0',
  `wa_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tg_bot_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pass_hapus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wa_api_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'https://api.fonnte.com/send',
  `pesan_masuk` text COLLATE utf8mb4_unicode_ci,
  `pesan_pulang` text COLLATE utf8mb4_unicode_ci,
  `logo_sekolah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'logo_default.png',
  `smtp_host` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'smtp.gmail.com',
  `smtp_port` int DEFAULT '587',
  `smtp_user` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `smtp_pass` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude_sekolah` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `longitude_sekolah` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `radius_absen` int DEFAULT '100'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaturan`
--

INSERT INTO `pengaturan` (`id`, `nama_sekolah`, `jam_masuk`, `jam_pulang_min`, `jam_ist1_mulai`, `jam_ist1_selesai`, `jam_ist2_mulai`, `jam_ist2_selesai`, `mode_absen_pulang`, `timezone`, `libur_pekanan`, `wa_mode`, `wa_token`, `tg_bot_token`, `pass_hapus`, `wa_api_url`, `pesan_masuk`, `pesan_pulang`, `logo_sekolah`, `smtp_host`, `smtp_port`, `smtp_user`, `smtp_pass`, `latitude_sekolah`, `longitude_sekolah`, `radius_absen`) VALUES
(1, 'MTs MUKHTAR SYAFAAT', '16:00:00', '02:20:00', '18:00:00', '18:15:00', '20:00:00', '20:30:00', 1, 'Asia/Jakarta', 'sabtu_minggu', 1, NULL, NULL, NULL, 'https://api.fonnte.com/send', 'Assalamualaikum warahmatullahi wabarakatuh.\r\n\r\nBapak/Ibu, kami menginformasikan bahwa Ananda [nama] telah hadir di sekolah pada pukul [jam] [telat].\r\n\r\nPesan ini dikirim secara otomatis saat Ananda melakukan absensi, sehingga tidak perlu membalas pesan ini.\r\n\r\nTerima kasih atas perhatian Bapak/Ibu.', 'Assalamualaikum warahmatullahi wabarakatuh.\r\n\r\nBapak/Ibu, kami menginformasikan bahwa Ananda [nama] telah pulang dari sekolah pada pukul [jam].\r\n\r\nPesan ini dikirim secara otomatis saat Ananda melakukan absensi, sehingga tidak perlu membalas pesan ini.\r\n\r\nTerima kasih atas perhatian Bapak/Ibu.', 'logo_1771994862.png', 'smtp.gmail.com', 587, NULL, 'xugo mqed gbks vgoo', NULL, NULL, 100);

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `id` int NOT NULL,
  `nis` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rfid_uid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_hp_ortu` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telegram_chat_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'default.jpg',
  `kelas` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `face_descriptor` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','walikelas','piket','guru') COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas_diampu` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `kelas_diampu`, `nama_lengkap`) VALUES
(1, 'admin', '$2y$10$cD3iHhZ9MuNRHlHd0VW5UOeWh.GFcFn1JjbDcFwZwA1ILoN0A22Ra', 'admin', NULL, 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `wa_queue`
--

CREATE TABLE `wa_queue` (
  `id` int NOT NULL,
  `nis` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `target` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','sent') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `absensi_guru`
--
ALTER TABLE `absensi_guru`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `guru_mapel`
--
ALTER TABLE `guru_mapel`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_mapel_unique` (`user_id`,`mapel_id`);

--
-- Indexes for table `jenis_pelanggaran`
--
ALTER TABLE `jenis_pelanggaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kategori_id` (`kategori_id`);

--
-- Indexes for table `kategori_pelanggaran`
--
ALTER TABLE `kategori_pelanggaran`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_kelas` (`nama_kelas`);

--
-- Indexes for table `kiosk_tokens`
--
ALTER TABLE `kiosk_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `libur_manual`
--
ALTER TABLE `libur_manual`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mata_pelajaran`
--
ALTER TABLE `mata_pelajaran`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `nilai_tugas`
--
ALTER TABLE `nilai_tugas`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pelanggaran_siswa`
--
ALTER TABLE `pelanggaran_siswa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nis` (`nis`),
  ADD KEY `jenis_pelanggaran_id` (`jenis_pelanggaran_id`),
  ADD KEY `dilaporkan_oleh` (`dilaporkan_oleh`),
  ADD KEY `diverifikasi_oleh` (`diverifikasi_oleh`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD UNIQUE KEY `rfid_uid` (`rfid_uid`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `wa_queue`
--
ALTER TABLE `wa_queue`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absensi`
--
ALTER TABLE `absensi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=162;

--
-- AUTO_INCREMENT for table `absensi_guru`
--
ALTER TABLE `absensi_guru`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `guru_mapel`
--
ALTER TABLE `guru_mapel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `jenis_pelanggaran`
--
ALTER TABLE `jenis_pelanggaran`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `kategori_pelanggaran`
--
ALTER TABLE `kategori_pelanggaran`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `kiosk_tokens`
--
ALTER TABLE `kiosk_tokens`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `libur_manual`
--
ALTER TABLE `libur_manual`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `mata_pelajaran`
--
ALTER TABLE `mata_pelajaran`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `nilai_tugas`
--
ALTER TABLE `nilai_tugas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pelanggaran_siswa`
--
ALTER TABLE `pelanggaran_siswa`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pengaturan`
--
ALTER TABLE `pengaturan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=107;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `wa_queue`
--
ALTER TABLE `wa_queue`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `jenis_pelanggaran`
--
ALTER TABLE `jenis_pelanggaran`
  ADD CONSTRAINT `jenis_pelanggaran_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_pelanggaran` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pelanggaran_siswa`
--
ALTER TABLE `pelanggaran_siswa`
  ADD CONSTRAINT `pelanggaran_siswa_ibfk_1` FOREIGN KEY (`nis`) REFERENCES `siswa` (`nis`) ON DELETE CASCADE,
  ADD CONSTRAINT `pelanggaran_siswa_ibfk_2` FOREIGN KEY (`jenis_pelanggaran_id`) REFERENCES `jenis_pelanggaran` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pelanggaran_siswa_ibfk_3` FOREIGN KEY (`dilaporkan_oleh`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `pelanggaran_siswa_ibfk_4` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
