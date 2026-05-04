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
$res_set = mysqli_fetch_assoc($q_set);
$nama_sekolah = $res_set['nama_sekolah'] ?? "SISTEM ABSENSI";
$libur_pekanan = $res_set['libur_pekanan'] ?? "minggu";

$libur_manual = [];
$q_libur_man = mysqli_query($conn, "SELECT tanggal FROM libur_manual");
while ($lm = mysqli_fetch_assoc($q_libur_man)) {
    $libur_manual[] = $lm['tanggal'];
}

$bulan_pilih = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_pilih = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$kelas_pilih = ($role == 'walikelas') ? $kelas_diampu : (isset($_GET['kelas']) ? $_GET['kelas'] : '');

$jumlah_hari = cal_days_in_month(CAL_GREGORIAN, (int) $bulan_pilih, (int) $tahun_pilih);
$nama_bulan_indo = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

$siswa = [];
$data_absen = [];
if ($kelas_pilih != '') {
    $q_siswa = mysqli_query($conn, "SELECT nis, nama FROM siswa WHERE kelas='$kelas_pilih' ORDER BY nama ASC");
    while ($s = mysqli_fetch_assoc($q_siswa)) {
        $siswa[] = $s;
    }

    $sql_absen = "SELECT nis, DAY(waktu_masuk) as tgl, keterangan, status_kehadiran FROM absensi 
                  WHERE MONTH(waktu_masuk) = '$bulan_pilih' 
                  AND YEAR(waktu_masuk) = '$tahun_pilih' 
                  AND nis IN (SELECT nis FROM siswa WHERE kelas='$kelas_pilih')";
    $q_absen = mysqli_query($conn, $sql_absen);
    while ($row = mysqli_fetch_assoc($q_absen)) {
        $data_absen[$row['nis']][(int) $row['tgl']] = [
            'ket' => substr($row['keterangan'], 0, 1),
            'status' => $row['status_kehadiran']
        ];
    }
}

$nama_walikelas = "____________________";
if ($kelas_pilih != '') {
    $q_wk = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE role='walikelas' AND kelas_diampu='$kelas_pilih'");
    if ($q_wk && mysqli_num_rows($q_wk) > 0) {
        $d_wk = mysqli_fetch_assoc($q_wk);
        if (!empty($d_wk['nama_lengkap'])) {
            $nama_walikelas = $d_wk['nama_lengkap'];
        }
    }
}
include 'header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rekap Bulanan</title>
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
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-select {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.625rem 0.875rem;
            font-size: 0.875rem;
            color: var(--text-primary);
            transition: all 0.2s;
        }

        .form-select:focus {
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
            transition: background 0.2s;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
        }

        .btn-print-custom {
            background-color: #ef4444;
            color: white;
            border: none;
            font-weight: 500;
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .btn-print-custom:hover {
            background-color: #dc2626;
        }

        .btn-back-custom {
            background-color: white;
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            font-weight: 500;
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-back-custom:hover {
            background-color: #f3f4f6;
            color: var(--text-primary);
        }

        .table-responsive {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: auto;
        }

        .table-rekap {
            margin-bottom: 0;
            font-size: 0.7rem;
            white-space: nowrap;
            width: 100%;
        }

        .table-rekap th {
            background-color: #f9fafb;
            color: var(--text-primary);
            font-weight: 600;
            text-align: center;
            vertical-align: middle;
            border: 1px solid var(--border-color);
            padding: 6px 3px;
        }

        .table-rekap td {
            border: 1px solid var(--border-color);
            text-align: center;
            vertical-align: middle;
            padding: 5px 3px;
            color: var(--text-secondary);
        }

        .nama-col {
            position: sticky;
            left: 0;
            background-color: #fff !important;
            z-index: 5;
            text-align: left !important;
            min-width: 140px;
            max-width: 180px;
            padding-left: 8px !important;
            border-right: 2px solid var(--border-color) !important;
            color: var(--text-primary) !important;
            font-weight: 500;
            white-space: normal;
            word-break: break-word;
        }

        .h {
            background-color: #dcfce7 !important;
            color: #166534 !important;
            font-weight: 600;
        }

        .s {
            background-color: #fef9c3 !important;
            color: #854d0e !important;
            font-weight: 600;
        }

        .i {
            background-color: #dbeafe !important;
            color: #1e40af !important;
            font-weight: 600;
        }

        .a {
            background-color: #fee2e2 !important;
            color: #991b1b !important;
            font-weight: 600;
        }

        .l {
            background-color: #f3f4f6 !important;
            color: #9ca3af !important;
        }

        .ht {
            background-color: #fef3c7 !important;
            color: #d97706 !important;
            font-weight: 600;
        }

        .total-col {
            background-color: #f8fafc !important;
            font-weight: 700;
            color: var(--text-primary);
        }

        .print-header {
            display: none;
        }

        @media (min-width: 768px) {
            .page-title {
                font-size: 1.5rem;
            }

            .table-rekap {
                font-size: 0.75rem;
            }

            .nama-col {
                min-width: 180px;
            }

            .page-header {
                margin-bottom: 2rem;
            }
        }

        @media (max-width: 576px) {
            .container-fluid {
                padding-left: 10px !important;
                padding-right: 10px !important;
            }

            .card-modern {
                padding: 1rem;
            }

            .btn-actions-container {
                flex-direction: column;
                gap: 10px;
                width: 100%;
            }

            .btn-actions-container a,
            .btn-actions-container button {
                width: 100%;
                text-align: center;
            }
        }

        @media print {
            @page {
                size: landscape;
                margin: 5mm;
            }

            body {
                background: white;
                padding: 0;
            }

            nav,
            header,
            .navbar,
            .no-print,
            .btn,
            .page-header {
                display: none !important;
            }

            .card-modern {
                border: none;
                padding: 0;
                margin: 0;
                box-shadow: none;
            }

            .table-responsive {
                border: none;
                border-radius: 0;
                overflow: visible;
            }

            .table-rekap {
                width: 100%;
                border-collapse: collapse;
                font-size: 8pt;
            }

            .table-rekap th,
            .table-rekap td {
                border: 1px solid #000 !important;
                color: #000 !important;
                padding: 2px !important;
            }

            .nama-col {
                position: static !important;
                border-right: 1px solid #000 !important;
                width: auto !important;
            }

            .print-header {
                display: block;
                text-align: center;
                margin-bottom: 15px;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
            }

            .h,
            .s,
            .i,
            .a,
            .l,
            .ht {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .print-signature {
                display: flex !important;
            }
        }

        .print-signature {
            display: none;
            justify-content: flex-end;
            margin-top: 30px;
        }
    </style>
</head>

<body>

    <div class="container-fluid py-3 py-md-4 px-2 px-md-4">

        <div class="print-header">
            <h3 style="margin: 0; font-weight: bold;"><?= strtoupper($nama_sekolah) ?></h3>
            <h4 style="margin: 5px 0;">REKAPITULASI ABSENSI SISWA</h4>
            <p style="margin: 0;">Bulan: <?= $nama_bulan_indo[$bulan_pilih] ?> <?= $tahun_pilih ?> | Kelas:
                <?= $kelas_pilih ?>
            </p>
        </div>

        <div class="no-print d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div class="d-flex btn-actions-container">
                <button onclick="window.print()" class="btn-print-custom">
                    <i class="bi bi-printer me-2"></i>Cetak PDF
                </button>
            </div>
        </div>

        <div class="card-modern no-print">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label">Bulan</label>
                    <select name="bulan" class="form-select">
                        <?php foreach ($nama_bulan_indo as $m => $nm): ?>
                            <option value="<?= $m ?>" <?= $bulan_pilih == $m ? 'selected' : '' ?>><?= $nm ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">Tahun</label>
                    <select name="tahun" class="form-select">
                        <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
                            <option value="<?= $y ?>" <?= $tahun_pilih == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Kelas</label>
                    <?php if ($role == 'admin'): ?>
                        <select name="kelas" class="form-select" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php
                            $q_kls = mysqli_query($conn, "SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC");
                            while ($k = mysqli_fetch_assoc($q_kls)): ?>
                                <option value="<?= $k['nama_kelas'] ?>" <?= $kelas_pilih == $k['nama_kelas'] ? 'selected' : '' ?>>
                                    <?= $k['nama_kelas'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" class="form-control" value="<?= $kelas_diampu ?>" readonly disabled
                            style="background-color: #f3f4f6;">
                        <input type="hidden" name="kelas" value="<?= $kelas_diampu ?>">
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn-primary-custom">Tampilkan</button>
                </div>
            </form>
        </div>

        <?php if (!empty($siswa)): ?>
            <div class="card-modern p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table-rekap">
                        <thead>
                            <tr>
                                <th rowspan="2" style="width: 30px;">No</th>
                                <th rowspan="2" class="nama-col">Nama Siswa</th>
                                <th colspan="<?= $jumlah_hari ?>">Tanggal (<?= $nama_bulan_indo[$bulan_pilih] ?>)</th>
                                <th colspan="4" class="bg-light">Total</th>
                            </tr>
                            <tr>
                                <?php for ($d = 1; $d <= $jumlah_hari; $d++):
                                    $dt = "$tahun_pilih-$bulan_pilih-" . sprintf("%02d", $d);
                                    $day_n = date('N', strtotime($dt));
                                    $is_red = ($day_n == 7 || ($libur_pekanan == 'sabtu_minggu' && $day_n == 6) || in_array($dt, $libur_manual));
                                    $color_class = $is_red ? 'text-danger' : '';
                                    ?>
                                    <th class="<?= $color_class ?>"><?= $d ?></th>
                                <?php endfor; ?>
                                <th class="h">H</th>
                                <th class="s">S</th>
                                <th class="i">I</th>
                                <th class="a">A</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1;
                            foreach ($siswa as $s):
                                $nis = $s['nis'];
                                $th = 0;
                                $ts = 0;
                                $ti = 0;
                                $ta = 0;
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td class="nama-col"><?= $s['nama'] ?></td>
                                    <?php for ($d = 1; $d <= $jumlah_hari; $d++):
                                        $dt = "$tahun_pilih-$bulan_pilih-" . sprintf("%02d", $d);
                                        $day_n = date('N', strtotime($dt));
                                        $is_libur = ($day_n == 7 || ($libur_pekanan == 'sabtu_minggu' && $day_n == 6) || in_array($dt, $libur_manual));
                                        $data_val = $data_absen[$nis][$d] ?? null;
                                        $st = is_array($data_val) ? $data_val['ket'] : $data_val; // Backward compatibility check inside loop not needed strictly if we reset array but safe
                                        $status_kehadiran = is_array($data_val) ? ($data_val['status'] ?? '') : '';

                                        $cls = "";
                                        $char = "";

                                        if ($st == 'H') {
                                            $char = 'H';
                                            if ($status_kehadiran == 'Terlambat') {
                                                $cls = 'ht';
                                            } else {
                                                $cls = 'h';
                                            }
                                            $th++;
                                        } elseif ($st == 'S') {
                                            $char = 'S';
                                            $cls = 's';
                                            $ts++;
                                        } elseif ($st == 'I') {
                                            $char = 'I';
                                            $cls = 'i';
                                            $ti++;
                                        } else {
                                            if ($is_libur) {
                                                $char = 'L';
                                                $cls = 'l';
                                            } elseif ($dt <= date('Y-m-d')) {
                                                $char = 'A';
                                                $cls = 'a';
                                                $ta++;
                                            }
                                        }
                                        ?>
                                        <td class="<?= $cls ?>"><?= $char ?></td>
                                    <?php endfor; ?>
                                    <td class="total-col"><?= $th ?></td>
                                    <td class="total-col"><?= $ts ?></td>
                                    <td class="total-col"><?= $ti ?></td>
                                    <td class="total-col text-danger"><?= $ta ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="print-signature">
                <div style="width: 250px; text-align: center;">
                    <p style="margin-bottom: 5px;">Jakarta,
                        <?= date('d') . ' ' . $nama_bulan_indo[date('m')] . ' ' . date('Y') ?>
                    </p>
                    <p style="margin-bottom: 60px;">Wali Kelas,</p>
                    <p style="border-bottom: 1px solid #000; display: inline-block; width: 100%; font-weight: bold;">
                        <?= $nama_walikelas ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>