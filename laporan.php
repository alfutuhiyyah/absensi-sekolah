<?php
session_start();
include 'koneksi.php';


if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}

$role = $_SESSION['role'];
$nama_user = $_SESSION['nama'];
$kelas_diampu = isset($_SESSION['kelas_diampu']) ? $_SESSION['kelas_diampu'] : '';

$q_set = mysqli_query($conn, "SELECT * FROM pengaturan WHERE id=1");
$sett = mysqli_fetch_assoc($q_set);
$libur_pekanan = $sett['libur_pekanan'];

$mode = isset($_GET['mode']) ? $_GET['mode'] : 'harian';
$tgl_harian = isset($_GET['tgl_harian']) ? $_GET['tgl_harian'] : date('Y-m-d');
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-d');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');
$kelas_filter = ($role == 'walikelas') ? $kelas_diampu : (isset($_GET['kelas']) ? $_GET['kelas'] : '');

function hitungHariKerja($start, $end, $libur_p, $conn)
{
    $count = 0;
    $period = new DatePeriod(new DateTime($start), new DateInterval('P1D'), (new DateTime($end))->modify('+1 day'));
    $libur_manual = [];
    $q_libur = mysqli_query($conn, "SELECT tanggal FROM libur_manual WHERE tanggal BETWEEN '$start' AND '$end'");
    while ($l = mysqli_fetch_assoc($q_libur)) {
        $libur_manual[] = $l['tanggal'];
    }

    foreach ($period as $date) {
        $hari = $date->format('N');
        $tgl_str = $date->format('Y-m-d');
        $is_weekend = ($libur_p == 'minggu' && $hari == 7) || ($libur_p == 'sabtu_minggu' && ($hari == 6 || $hari == 7));
        if (!$is_weekend && !in_array($tgl_str, $libur_manual)) {
            $count++;
        }
    }
    return $count;
}


$is_holiday_harian = false;
$holiday_reason_harian = '';
if ($mode == 'harian') {

    $hari_ini_str = date('l', strtotime($tgl_harian));
    if ($libur_pekanan == 'minggu' && $hari_ini_str == 'Sunday') {
        $is_holiday_harian = true;
        $holiday_reason_harian = 'Libur Akhir Pekan';
    } elseif ($libur_pekanan == 'sabtu_minggu' && ($hari_ini_str == 'Saturday' || $hari_ini_str == 'Sunday')) {
        $is_holiday_harian = true;
        $holiday_reason_harian = 'Libur Akhir Pekan';
    }


    if (!$is_holiday_harian) {
        $q_libur = mysqli_query($conn, "SELECT keterangan FROM libur_manual WHERE tanggal = '$tgl_harian'");
        if (mysqli_num_rows($q_libur) > 0) {
            $d_libur = mysqli_fetch_assoc($q_libur);
            $is_holiday_harian = true;
            $holiday_reason_harian = $d_libur['keterangan'];
        }
    }
}

if ($mode == 'harian') {
    $hari_efektif = 1;
    $sql = "SELECT s.nis, s.nama, s.kelas, a.waktu_masuk, a.waktu_pulang, a.keterangan, a.status_kehadiran
            FROM siswa s
            LEFT JOIN absensi a ON s.nis = a.nis AND DATE(a.waktu_masuk) = '$tgl_harian'
            WHERE 1=1";
} else {
    $hari_efektif = hitungHariKerja($tgl_awal, $tgl_akhir, $libur_pekanan, $conn);
    $sql = "SELECT s.nis, s.nama, s.kelas,
            COUNT(CASE WHEN (a.keterangan = 'Hadir' AND a.status_kehadiran = 'Tepat Waktu') OR a.status_kehadiran = 'Terlambat' THEN 1 END) as jml_hadir,
            COUNT(CASE WHEN a.keterangan = 'Izin' THEN 1 END) as jml_izin,
            COUNT(CASE WHEN a.keterangan = 'Sakit' THEN 1 END) as jml_sakit
            FROM siswa s
            LEFT JOIN absensi a ON s.nis = a.nis AND DATE(a.waktu_masuk) BETWEEN '$tgl_awal' AND '$tgl_akhir'
            WHERE 1=1";
}

if ($kelas_filter != '') {
    $sql .= " AND s.kelas = '$kelas_filter'";
}
if ($mode == 'rekap') {
    $sql .= " GROUP BY s.nis";
}
$sql .= " ORDER BY s.nama ASC";
$result = mysqli_query($conn, $sql);

$q_kelas = mysqli_query($conn, "SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Absensi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --bg-body: #f9fafb;
            --bg-card: #ffffff;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
            --success-bg: #ecfdf5;
            --success-text: #047857;
            --warning-bg: #fef3c7;
            --warning-text: #d97706;
            --danger-bg: #fef2f2;
            --danger-text: #b91c1c;
            --info-bg: #eff6ff;
            --info-text: #1d4ed8;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
        }

        .page-header {
            margin-bottom: 1.5rem;
        }

        .page-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
        }

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            padding: 1.25rem;
            margin-bottom: 1rem;
        }

        .form-label {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.375rem;
        }

        .form-select,
        .form-control {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            color: var(--text-primary);
            background-color: #fff;
            transition: all 0.2s;
        }

        .form-select:focus,
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            outline: none;
        }

        .btn-primary-custom {
            background-color: var(--primary-color);
            border: none;
            color: white;
            font-weight: 500;
            padding: 0.625rem 1rem;
            border-radius: 8px;
            width: 100%;
            font-size: 0.875rem;
            transition: background 0.2s;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
        }

        .btn-export {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            flex: 1;
        }

        .btn-excel {
            background-color: #10b981;
            color: white;
        }

        .btn-excel:hover {
            background-color: #059669;
            color: white;
        }

        .btn-print {
            background-color: #ef4444;
            color: white;
        }

        .btn-print:hover {
            background-color: #dc2626;
            color: white;
        }

        .table-custom {
            width: 100%;
            margin-bottom: 0;
            min-width: 650px;
        }

        .table-custom th {
            background-color: #f9fafb;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 10px 12px;
            border-bottom: 1px solid var(--border-color);
        }

        .table-custom td {
            padding: 12px;
            vertical-align: middle;
            font-size: 0.8125rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .badge-status {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.65rem;
            font-weight: 700;
            display: inline-block;
            white-space: nowrap;
        }

        .status-hadir {
            background-color: var(--success-bg);
            color: var(--success-text);
        }

        .status-telat {
            background-color: var(--warning-bg);
            color: var(--warning-text);
        }

        .status-izin {
            background-color: var(--info-bg);
            color: var(--info-text);
        }

        .status-alpha {
            background-color: var(--danger-bg);
            color: var(--danger-text);
        }

        .count-val {
            font-weight: 700;
            font-size: 0.9rem;
        }

        .text-hadir {
            color: var(--success-text);
        }

        .text-izin {
            color: var(--info-text);
        }

        .text-alpha {
            color: var(--danger-text);
        }

        @media (min-width: 768px) {
            .page-header {
                margin-bottom: 2rem;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .card-modern {
                padding: 1.5rem;
            }

            .btn-export {
                font-size: 0.875rem;
                flex: none;
            }

            .form-label {
                font-size: 0.875rem;
            }

            .table-custom th {
                font-size: 0.75rem;
                padding: 12px 16px;
            }

            .table-custom td {
                font-size: 0.875rem;
                padding: 16px;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container py-3 py-md-5">
        <div class="card-modern">
            <form method="GET" id="formFilter">
                <div class="row g-2 g-md-3 align-items-end">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label">Mode Laporan</label>
                        <select name="mode" id="modeSelect" class="form-select" onchange="toggleInputs()">
                            <option value="harian" <?= $mode == 'harian' ? 'selected' : '' ?>>Harian (Detail)</option>
                            <option value="rekap" <?= $mode == 'rekap' ? 'selected' : '' ?>>Rekapitulasi</option>
                        </select>
                    </div>

                    <?php if ($role != 'walikelas'): ?>
                        <div class="col-12 col-sm-6 col-md-2">
                            <label class="form-label">Kelas</label>
                            <select name="kelas" class="form-select">
                                <option value="">Semua</option>
                                <?php while ($k = mysqli_fetch_assoc($q_kelas)): ?>
                                    <option value="<?= $k['nama_kelas'] ?>" <?= $kelas_filter == $k['nama_kelas'] ? 'selected' : '' ?>><?= $k['nama_kelas'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="col-12 col-sm-6 col-md-3" id="inputHarian"
                        style="display: <?= $mode == 'harian' ? 'block' : 'none' ?>;">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tgl_harian" class="form-control" value="<?= $tgl_harian ?>">
                    </div>

                    <div class="col-6 col-md-2" id="inputAwal"
                        style="display: <?= $mode == 'rekap' ? 'block' : 'none' ?>;">
                        <label class="form-label">Dari</label>
                        <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal ?>">
                    </div>
                    <div class="col-6 col-md-2" id="inputAkhir"
                        style="display: <?= $mode == 'rekap' ? 'block' : 'none' ?>;">
                        <label class="form-label">Sampai</label>
                        <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir ?>">
                    </div>

                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn-primary-custom">
                            <i class="bi bi-filter me-1"></i>Tampilkan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-modern p-0 overflow-hidden">
            <div
                class="p-3 p-md-4 border-bottom bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">Hasil Laporan</h6>
                    <div class="text-secondary small mt-1">
                        Periode:
                        <span class="fw-medium text-dark">
                            <?= $mode == 'harian' ? date('d F Y', strtotime($tgl_harian)) : date('d/m/Y', strtotime($tgl_awal)) . ' - ' . date('d/m/Y', strtotime($tgl_akhir)) ?>
                        </span>
                    </div>
                </div>
                <div class="d-flex gap-2 w-100 w-md-auto">
                    <a href="export_excel.php?mode=<?= $mode ?>&tgl_harian=<?= $tgl_harian ?>&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>&kelas=<?= $kelas_filter ?>"
                        class="btn-export btn-excel">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Excel
                    </a>
                    <a href="cetak_pdf.php?mode=<?= $mode ?>&tgl_harian=<?= $tgl_harian ?>&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>&kelas=<?= $kelas_filter ?>"
                        target="_blank" class="btn-export btn-print">
                        <i class="bi bi-printer"></i> PDF
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom">
                    <thead>
                        <?php if ($mode == 'harian'): ?>
                            <tr>
                                <th class="ps-3 ps-md-4">Siswa</th>
                                <th class="text-center">Jam Masuk</th>
                                <th class="text-center">Jam Pulang</th>
                                <th class="text-center pe-3 pe-md-4">Status</th>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <th class="ps-3 ps-md-4">Siswa</th>
                                <th class="text-center">Hadir</th>
                                <th class="text-center">Izin/Sakit</th>
                                <th class="text-center pe-3 ps-md-4">Alpha</th>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($result) > 0):
                            while ($row = mysqli_fetch_assoc($result)):
                                if ($mode == 'harian'):
                                    $jam_m = $row['waktu_masuk'] ? date('H:i', strtotime($row['waktu_masuk'])) : '-';
                                    $jam_p = $row['waktu_pulang'] ? date('H:i', strtotime($row['waktu_pulang'])) : '-';

                                    $status_text = "ALPHA";
                                    $status_class = "status-alpha";

                                    if ($row['waktu_masuk']) {
                                        $st = ($row['status_kehadiran'] == 'Terlambat') ? 'HADIR' : strtoupper($row['keterangan']);
                                        $status_text = $st;

                                        if ($row['status_kehadiran'] == 'Terlambat')
                                            $status_class = "status-telat";
                                        elseif ($st == 'HADIR' || $st == 'TEPAT WAKTU')
                                            $status_class = "status-hadir";
                                        elseif ($st == 'IZIN' || $st == 'SAKIT')
                                            $status_class = "status-izin";
                                    } elseif ($is_holiday_harian) {
                                        $status_text = "LIBUR";
                                        $status_class = "bg-secondary text-white";
                                    }
                                    ?>
                                    <tr>
                                        <td class="ps-3 ps-md-4">
                                            <div class="fw-semibold text-dark"><?= $row['nama'] ?></div>
                                            <div class="small text-secondary"><?= $row['nis'] ?> • <?= $row['kelas'] ?></div>
                                        </td>
                                        <td class="text-center text-secondary font-monospace"><?= $jam_m ?></td>
                                        <td class="text-center text-secondary font-monospace"><?= $jam_p ?></td>
                                        <td class="text-center pe-3 pe-md-4">
                                            <span class="badge-status <?= $status_class ?>"><?= $status_text ?></span>
                                        </td>
                                    </tr>
                                <?php else:
                                    $total_in = $row['jml_hadir'] + $row['jml_izin'] + $row['jml_sakit'];
                                    $jml_alpha = max(0, $hari_efektif - $total_in);
                                    ?>
                                    <tr>
                                        <td class="ps-3 ps-md-4">
                                            <div class="fw-semibold text-dark"><?= $row['nama'] ?></div>
                                            <div class="small text-secondary"><?= $row['nis'] ?> • <?= $row['kelas'] ?></div>
                                        </td>
                                        <td class="text-center"><span class="count-val text-hadir"><?= $row['jml_hadir'] ?></span>
                                        </td>
                                        <td class="text-center"><span
                                                class="count-val text-izin"><?= $row['jml_izin'] + $row['jml_sakit'] ?></span></td>
                                        <td class="text-center pe-3 pe-md-4"><span
                                                class="count-val text-alpha"><?= $jml_alpha ?></span></td>
                                    </tr>
                                <?php endif; endwhile;
                        else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                                    Tidak ada data absensi untuk filter yang dipilih.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function toggleInputs() {
            var mode = document.getElementById("modeSelect").value;
            document.getElementById("inputHarian").style.display = (mode === "harian") ? "block" : "none";
            document.getElementById("inputAwal").style.display = (mode === "rekap") ? "block" : "none";
            document.getElementById("inputAkhir").style.display = (mode === "rekap") ? "block" : "none";
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>