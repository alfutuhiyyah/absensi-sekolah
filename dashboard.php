<?php
session_start();
include 'koneksi.php';


$querySetting = mysqli_query($conn, "SELECT timezone, libur_pekanan FROM pengaturan WHERE id=1");
$sett = mysqli_fetch_assoc($querySetting);
$timezone_aktif = $sett['timezone'] ?? 'Asia/Jakarta';
date_default_timezone_set($timezone_aktif);

$tgl_hari_ini = date('Y-m-d');
$hari_ini_str = date('l');
$is_holiday = false;
$holiday_reason = '';

$libur_pekanan = $sett['libur_pekanan'] ?? 'minggu';
if ($libur_pekanan == 'minggu' && $hari_ini_str == 'Sunday') {
    $is_holiday = true;
    $holiday_reason = 'Libur Akhir Pekan';
} elseif ($libur_pekanan == 'sabtu_minggu' && ($hari_ini_str == 'Saturday' || $hari_ini_str == 'Sunday')) {
    $is_holiday = true;
    $holiday_reason = 'Libur Akhir Pekan';
}

if (!$is_holiday) {
    $q_libur = mysqli_query($conn, "SELECT keterangan FROM libur_manual WHERE tanggal = '$tgl_hari_ini'");
    if (mysqli_num_rows($q_libur) > 0) {
        $d_libur = mysqli_fetch_assoc($q_libur);
        $is_holiday = true;
        $holiday_reason = $d_libur['keterangan'];
    }
}

if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}

$limit = 10;
$halaman = isset($_GET['halaman']) ? (int) $_GET['halaman'] : 1;
$offset = ($halaman - 1) * $limit;

$total_data_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM wa_queue");
$total_data = mysqli_fetch_assoc($total_data_query)['total'];
$total_halaman = ceil($total_data / $limit);

$query_wa = mysqli_query($conn, "SELECT q.*, s.nama as nama_siswa 
            FROM wa_queue q 
            LEFT JOIN siswa s ON q.target = s.no_hp_ortu 
            ORDER BY q.created_at DESC LIMIT $limit OFFSET $offset");

if (isset($_POST['bersihkan_wa'])) {
    $query_del = mysqli_query($conn, "DELETE FROM wa_queue WHERE status = 'sent'");
    if ($query_del) {
        header("location: dashboard.php?status=cleaned");
        exit;
    }
}

$role = $_SESSION['role'];
$nama_sess = $_SESSION['nama'];
$nama = $nama_sess;

$q_cek_nama = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE username='$nama_sess'");
if ($q_cek_nama && mysqli_num_rows($q_cek_nama) > 0) {
    $d_cek_nama = mysqli_fetch_assoc($q_cek_nama);
    if (!empty($d_cek_nama['nama_lengkap'])) {
        $nama = $d_cek_nama['nama_lengkap'];
    }
}
$kelas_diampu = isset($_SESSION['kelas_diampu']) ? $_SESSION['kelas_diampu'] : 'Semua Kelas';

if ($role == 'admin' || $role == 'piket') {
    $q_total_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa");
    $q_hadir_hari_ini = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi WHERE DATE(waktu_masuk) = '$tgl_hari_ini'");

    if ($is_holiday) {
        $q_list_tidak_hadir = false;
    } else {
        $q_list_tidak_hadir = mysqli_query($conn, "SELECT siswa.nama, siswa.kelas FROM siswa 
            LEFT JOIN absensi ON siswa.nis = absensi.nis AND DATE(absensi.waktu_masuk) = '$tgl_hari_ini' 
            WHERE absensi.nis IS NULL ORDER BY siswa.kelas ASC, siswa.nama ASC");
    }
} else {
    $q_total_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE kelas = '$kelas_diampu'");
    $q_hadir_hari_ini = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi 
        JOIN siswa ON absensi.nis = siswa.nis 
        WHERE DATE(absensi.waktu_masuk) = '$tgl_hari_ini' AND siswa.kelas = '$kelas_diampu'");

    if ($is_holiday) {
        $q_list_tidak_hadir = false;
    } else {
        $q_list_tidak_hadir = mysqli_query($conn, "SELECT siswa.nama, siswa.kelas FROM siswa 
            LEFT JOIN absensi ON siswa.nis = absensi.nis AND DATE(absensi.waktu_masuk) = '$tgl_hari_ini' 
            WHERE absensi.nis IS NULL AND siswa.kelas = '$kelas_diampu' ORDER BY siswa.nama ASC");
    }
}

$total_siswa_data = mysqli_fetch_assoc($q_total_siswa);
$total_siswa = $total_siswa_data['total'] ?? 0;
$total_hadir_data = mysqli_fetch_assoc($q_hadir_hari_ini);
$total_hadir = $total_hadir_data['total'] ?? 0;

if ($is_holiday) {
    $total_tidak_hadir = 0;
} else {
    $total_tidak_hadir = mysqli_num_rows($q_list_tidak_hadir);
}

$persentase = $total_siswa > 0 ? round(($total_hadir / $total_siswa) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <?php $page_title = "Dashboard | Sistem Absensi"; ?>
    <?php include 'includes/seo_header.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --bg-body: #f9fafb;
            --bg-card: #ffffff;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
            --primary-color: #4f46e5;
            --primary-bg-subtle: #eef2ff;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
            padding-bottom: 40px;
        }

        .dashboard-header {
            background-color: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            padding: 24px 0;
            margin-bottom: 32px;
        }

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
        }

        .stat-card {
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-icon-wrapper {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .bg-blue-subtle {
            background-color: #eff6ff;
            color: #3b82f6;
        }

        .bg-green-subtle {
            background-color: #f0fdf4;
            color: #22c55e;
        }

        .bg-red-subtle {
            background-color: #fef2f2;
            color: #ef4444;
        }

        .bg-orange-subtle {
            background-color: #fff7ed;
            color: #f97316;
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            font-weight: 500;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            line-height: 1.2;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .menu-item {
            text-decoration: none;
            color: var(--text-primary);
            padding: 16px 8px;
            text-align: center;
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            border-radius: 12px;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
        }

        .menu-item:hover {
            transform: translateY(-2px);
            border-color: var(--primary-color);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .menu-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 8px;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .list-absent {
            max-height: 320px;
            overflow-y: auto;
        }

        .list-group-item {
            border: none;
            border-bottom: 1px solid var(--border-color);
            padding: 12px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-custom th {
            background-color: #f9fafb;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.75rem;
            text-transform: uppercase;
            padding: 12px 16px;
        }

        .table-custom td {
            padding: 12px 16px;
            vertical-align: middle;
            font-size: 0.875rem;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }

        .badge-pending {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fcd34d;
        }

        .badge-sent {
            background-color: #f0fdf4;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .role-badge {
            background-color: var(--primary-bg-subtle);
            color: var(--primary-color);
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        @media (min-width: 768px) {
            .stat-value {
                font-size: 1.5rem;
            }

            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 16px;
            }

            .menu-item {
                padding: 20px;
            }
        }

        @media (max-width: 576px) {
            .dashboard-header {
                padding: 16px 0;
                margin-bottom: 20px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-icon-wrapper {
                width: 36px;
                height: 36px;
                font-size: 1.1rem;
            }

            .menu-item span {
                font-size: 0.7rem !important;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast align-items-center text-white bg-success border-0" role="alert"
            aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastMessage">Operasi berhasil dilakukan.</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                    aria-label="Close"></button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="confirmClearModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Bersihkan Riwayat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-secondary">
                    Apakah Anda yakin ingin menghapus semua riwayat pesan WhatsApp yang sudah berstatus
                    <strong>Terkirim</strong>?
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <form method="POST">
                        <button type="submit" name="bersihkan_wa" class="btn btn-danger px-4">Ya, Bersihkan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-8">
                    <h1 class="fw-bold mb-1 fs-4 fs-md-2">Halo, <?= ucfirst($nama) ?></h1>
                    <div class="d-flex flex-wrap align-items-center gap-2 text-secondary mt-1">
                        <span class="role-badge"><?= strtoupper($role) ?></span>
                        <?php if ($role == 'walikelas'): ?>
                            <span class="small border-start ps-2 d-none d-sm-inline">Wali Kelas:
                                <strong><?= $kelas_diampu ?></strong></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-4 text-end">
                    <div class="fw-bold fs-5 fs-md-4 text-primary font-monospace" id="live-clock">--:--:--</div>
                    <div class="small text-secondary d-none d-sm-block"><?= tgl_indo(date('Y-m-d')) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div
            class="alert bg-white border d-flex justify-content-between align-items-center p-3 rounded-3 mb-4 shadow-sm">
            <div class="d-flex align-items-center gap-3">
                <div id="wa-loader" class="spinner-border spinner-border-sm text-secondary"></div>
                <div class="d-flex flex-column">
                    <span class="fw-semibold text-dark small">Status WhatsApp</span>
                    <small class="text-secondary d-none d-md-block">Memantau antrean pesan otomatis</small>
                </div>
            </div>
            <span id="wa-count" class="badge bg-secondary rounded-pill px-3 py-2">Memuat...</span>
        </div>

        <div class="row g-2 g-md-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card-modern stat-card">
                    <div class="overflow-hidden">
                        <div class="stat-label text-truncate">Siswa</div>
                        <div class="stat-value"><?= $total_siswa ?></div>
                    </div>
                    <div class="stat-icon-wrapper bg-blue-subtle"><i class="bi bi-people-fill"></i></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-modern stat-card">
                    <div class="overflow-hidden">
                        <div class="stat-label text-truncate">Hadir</div>
                        <div class="stat-value"><?= $total_hadir ?></div>
                    </div>
                    <div class="stat-icon-wrapper bg-green-subtle"><i class="bi bi-check-circle-fill"></i></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-modern stat-card">
                    <div class="overflow-hidden">
                        <div class="stat-label text-truncate">Belum</div>
                        <div class="stat-value"><?= $total_tidak_hadir ?></div>
                    </div>
                    <div class="stat-icon-wrapper bg-red-subtle"><i class="bi bi-x-circle-fill"></i></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card-modern stat-card">
                    <div class="overflow-hidden">
                        <div class="stat-label text-truncate">Persen</div>
                        <div class="stat-value"><?= $persentase ?>%</div>
                    </div>
                    <div class="stat-icon-wrapper bg-orange-subtle"><i class="bi bi-pie-chart-fill"></i></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card-modern h-100 p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <?php
                        $jam_sekarang_db = date('H:i:s');
                        $batas_alpha = '08:00:00';
                        $judul_belum = ($jam_sekarang_db > $batas_alpha) ? 'Alpha / Belum Hadir' : 'Belum Hadir';
                        $class_text = ($jam_sekarang_db > $batas_alpha) ? 'text-danger' : 'text-warning';
                        ?>
                        <h6 class="fw-bold mb-0 <?= $class_text ?> small"><i
                                class="bi bi-person-x me-2"></i><?= $judul_belum ?></h6>
                        <span
                            class="badge bg-light text-secondary border d-none d-sm-inline-block"><?= date('d/m/Y') ?></span>
                    </div>
                    <hr class="text-secondary opacity-10 my-2">
                    <div class="list-absent pe-2">
                        <?php if ($is_holiday): ?>
                            <div class="text-center py-5">
                                <div class="mb-2"><i class="bi bi-calendar-event text-info fs-1 opacity-50"></i></div>
                                <div class="fw-bold text-dark"><?= $holiday_reason ?></div>
                                <div class="text-muted small">Tidak ada kegiatan absensi hari ini.</div>
                            </div>
                        <?php elseif ($total_tidak_hadir > 0): ?>
                            <?php while ($siswa = mysqli_fetch_assoc($q_list_tidak_hadir)): ?>
                                <div class="list-group-item">
                                    <div class="fw-medium text-dark small text-truncate me-2"><?= $siswa['nama'] ?></div>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border small"
                                        style="font-size: 0.65rem;"><?= $siswa['kelas'] ?></span>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <div class="mb-2"><i class="bi bi-check-circle text-success fs-1 opacity-25"></i></div>
                                <div class="text-muted small fw-medium">Semua siswa sudah hadir</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card-modern h-100 p-3 p-md-4">
                    <div class="section-title"><i class="bi bi-grid-fill text-primary"></i> Menu Utama</div>
                    <div class="menu-grid">
                        <?php if (in_array($role, ['admin', 'piket', 'walikelas', 'kiosk'])): ?>
                            <a href="index.php" class="menu-item">
                                <div class="menu-icon bg-blue-subtle text-primary"><i class="bi bi-qr-code-scan"></i></div>
                                <span class="fw-semibold small">Scan Absen</span>
                            </a>
                            <a href="scan_wajah.php" class="menu-item">
                                <div class="menu-icon bg-blue-subtle text-primary"><i class="bi bi-person-bounding-box"></i>
                                </div>
                                <span class="fw-semibold small">Scan Wajah</span>
                            </a>
                        <?php endif; ?>
                        <?php if (in_array($role, ['admin', 'piket'])): ?>
                            <a href="buat_token.php" class="menu-item">
                                <div class="menu-icon bg-orange-subtle text-warning"><i class="bi bi-key-fill"></i></div>
                                <span class="fw-semibold small">Buat Token</span>
                            </a>
                        <?php endif; ?>
                        <?php if ($role == 'admin'): ?>
                            <a href="data_siswa.php" class="menu-item">
                                <div class="menu-icon bg-gray-100 text-dark border"><i class="bi bi-person-video3"></i>
                                </div>
                                <span class="fw-semibold small">Data Siswa</span>
                            </a>
                            <a href="data_kelas.php" class="menu-item">
                                <div class="menu-icon bg-gray-100 text-dark border"><i class="bi bi-easel-fill"></i></div>
                                <span class="fw-semibold small">Data Kelas</span>
                            </a>
                            <a href="data_user.php" class="menu-item">
                                <div class="menu-icon bg-gray-100 text-dark border"><i class="bi bi-person-fill"></i></div>
                                <span class="fw-semibold small">Data User</span>
                            </a>
                        <?php endif; ?>
                        <a href="laporan.php" class="menu-item">
                            <div class="menu-icon bg-green-subtle text-success"><i class="bi bi-file-earmark-text"></i>
                            </div>
                            <span class="fw-semibold small">Laporan</span>
                        </a>
                        <a href="input_manual.php" class="menu-item">
                            <div class="menu-icon bg-orange-subtle text-warning"><i class="bi bi-pencil-square"></i>
                            </div>
                            <span class="fw-semibold small">Manual</span>
                        </a>
                        <?php if (in_array($role, ['admin', 'walikelas'])): ?>
                            <a href="rekap_bulanan.php" class="menu-item">
                                <div class="menu-icon bg-blue-subtle text-info"><i class="bi bi-calendar3"></i></div>
                                <span class="fw-semibold small">Rekap</span>
                            </a>
                        <?php endif; ?>
                        <?php if ($role == 'admin'): ?>
                            <a href="pengaturan.php" class="menu-item">
                                <div class="menu-icon bg-gray-200 text-secondary"><i class="bi bi-gear-fill"></i></div>
                                <span class="fw-semibold small">Setting</span>
                            </a>
                        <?php endif; ?>
                        <?php if ($role == 'guru'): ?>
                            <a href="absen_guru.php" class="menu-item">
                                <div class="menu-icon bg-blue-subtle text-primary"><i class="bi bi-geo-alt-fill"></i></div>
                                <span class="fw-semibold small">Absen GPS</span>
                            </a>
                            <a href="input_nilai.php" class="menu-item">
                                <div class="menu-icon bg-orange-subtle text-warning"><i class="bi bi-pencil-square"></i>
                                </div>
                                <span class="fw-semibold small">Input Nilai</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-modern mt-4">
            <div class="d-flex justify-content-between align-items-center p-3 p-md-4 border-bottom">
                <h6 class="fw-bold mb-0 text-dark small"><i class="bi bi-whatsapp me-2 text-success"></i>Riwayat Pesan
                </h6>
                <button type="button" class="btn btn-sm btn-outline-danger px-3 rounded-pill"
                    style="font-size: 0.75rem;" data-bs-toggle="modal" data-bs-target="#confirmClearModal">
                    <i class="bi bi-trash"></i> <span class="d-none d-sm-inline">Bersihkan</span>
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-custom mb-0 w-100">
                    <thead>
                        <tr>
                            <th class="ps-3 ps-md-4">Waktu</th>
                            <th>Penerima</th>
                            <th class="d-none d-md-table-cell">Pesan</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query_wa) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($query_wa)): ?>
                                <tr>
                                    <td class="ps-3 ps-md-4 text-secondary font-monospace" style="font-size: 0.75rem;">
                                        <?= date('H:i', strtotime($row['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 120px;">
                                            <?= $row['nama_siswa'] ?? 'Umum' ?>
                                        </div>
                                        <div class="small text-secondary" style="font-size: 0.7rem;"><?= $row['target'] ?></div>
                                    </td>
                                    <td class="text-secondary d-none d-md-table-cell"
                                        style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= $row['message'] ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['status'] == 'pending'): ?>
                                            <span class="status-badge badge-pending">Antre</span>
                                        <?php else: ?>
                                            <span class="status-badge badge-sent">Sent</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-secondary">Tidak ada data.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top bg-light rounded-bottom-3">
                <nav>
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <li class="page-item <?= ($halaman <= 1) ? 'disabled' : '' ?>"><a class="page-link"
                                href="?halaman=<?= $halaman - 1 ?>">&laquo;</a></li>
                        <?php
                        $jumlah_nomor = 1;
                        for ($i = max(1, $halaman - $jumlah_nomor); $i <= min($total_halaman, $halaman + $jumlah_nomor); $i++) {
                            $active = ($halaman == $i) ? 'active' : '';
                            echo '<li class="page-item ' . $active . '"><a class="page-link" href="?halaman=' . $i . '">' . $i . '</a></li>';
                        }
                        ?>
                        <li class="page-item <?= ($halaman >= $total_halaman) ? 'disabled' : '' ?>"><a class="page-link"
                                href="?halaman=<?= $halaman + 1 ?>">&raquo;</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateClock() {
            const options = { timeZone: '<?= $timezone_aktif ?>', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
            const now = new Intl.DateTimeFormat('en-US', options).format(new Date());
            document.getElementById('live-clock').textContent = now.replace(/,/g, '');
        }
        setInterval(updateClock, 1000);
        updateClock();

        function updateMonitorWA() {
            fetch('wa_status.php').then(response => response.json()).then(data => {
                const countElement = document.getElementById('wa-count');
                const loader = document.getElementById('wa-loader');
                countElement.innerText = data.pending + " Antre";
                if (data.pending > 0) {
                    loader.className = "spinner-grow spinner-grow-sm text-warning";
                    countElement.className = "badge bg-warning text-dark rounded-pill px-3 py-2";
                    fetch('wa_worker.php');
                } else {
                    loader.className = "spinner-border spinner-border-sm text-secondary";
                    countElement.className = "badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-2";
                    countElement.innerText = "Terkirim";
                }
            }).catch(err => console.error(err));
        }

        function jalankanAntreanRandom() {
            let jedaAcak = Math.floor(Math.random() * (30000 - 17000 + 1)) + 17000;
            updateMonitorWA();
            setTimeout(jalankanAntreanRandom, jedaAcak);
        }

        document.addEventListener('DOMContentLoaded', function () {
            jalankanAntreanRandom();
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('status') === 'cleaned') {
                const toastEl = document.getElementById('liveToast');
                document.getElementById('toastMessage').innerText = 'Riwayat pesan terkirim berhasil dibersihkan!';
                const toast = new bootstrap.Toast(toastEl);
                toast.show();
            }
        });
    </script>
</body>

</html>