<?php
session_start();
include 'koneksi.php';


if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}

$role = $_SESSION['role'];
$kelas_diampu = isset($_SESSION['kelas_diampu']) ? $_SESSION['kelas_diampu'] : '';
$user_login = $_SESSION['nama'];

$daftar_kelas_db = [];
$q_kelas = mysqli_query($conn, "SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC");
while ($k = mysqli_fetch_assoc($q_kelas)) {
    $daftar_kelas_db[] = $k['nama_kelas'];
}

if (isset($_POST['simpan'])) {
    $tgl = $_POST['tanggal'];
    $kelas_pilih_post = $_POST['kelas_pilih'];
    $nis_array = $_POST['nis'];
    $ket_array = $_POST['keterangan'];
    $jam_masuk_sekolah = '08:00:00';

    foreach ($nis_array as $key => $nis) {
        $ket_baru = $ket_array[$key];
        $status_kehadiran = 'Tepat Waktu';
        $waktu_sekarang = date('H:i:s');

        if ($ket_baru == 'Hadir') {
            if ($waktu_sekarang > $jam_masuk_sekolah) {
                $status_kehadiran = 'Terlambat';
            } else {
                $status_kehadiran = 'Tepat Waktu';
            }
        }

        $cek = mysqli_query($conn, "SELECT * FROM absensi WHERE nis='$nis' AND DATE(waktu_masuk)='$tgl'");

        if (mysqli_num_rows($cek) > 0) {
            mysqli_query($conn, "UPDATE absensi SET keterangan='$ket_baru', status_kehadiran='$status_kehadiran', input_by='$user_login (Edit)' WHERE nis='$nis' AND DATE(waktu_masuk)='$tgl'");
        } else {
            if ($ket_baru != 'Alpha') {
                $waktu = $tgl . " " . $waktu_sekarang;
                mysqli_query($conn, "INSERT INTO absensi (nis, waktu_masuk, keterangan, status_kehadiran, input_by) VALUES ('$nis', '$waktu', '$ket_baru', '$status_kehadiran', '$user_login')");
            }
        }
    }
    header("location: input_manual.php?tanggal=$tgl&kelas=$kelas_pilih_post&status=success");
    exit;
}

$tgl_pilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$kelas_pilih = '';

if ($role == 'walikelas') {
    $kelas_pilih = $kelas_diampu;
} else if (isset($_GET['kelas'])) {
    $kelas_pilih = $_GET['kelas'];
}

$q_set = mysqli_query($conn, "SELECT libur_pekanan FROM pengaturan WHERE id=1");
$sett = mysqli_fetch_assoc($q_set);
$libur_pekanan = $sett['libur_pekanan'];

$hari_ini_str = date('l', strtotime($tgl_pilih));
$is_holiday = false;
$holiday_reason = '';

if ($libur_pekanan == 'minggu' && $hari_ini_str == 'Sunday') {
    $is_holiday = true;
    $holiday_reason = 'Libur Akhir Pekan';
} elseif ($libur_pekanan == 'sabtu_minggu' && ($hari_ini_str == 'Saturday' || $hari_ini_str == 'Sunday')) {
    $is_holiday = true;
    $holiday_reason = 'Libur Akhir Pekan';
}

if (!$is_holiday) {
    $q_libur = mysqli_query($conn, "SELECT keterangan FROM libur_manual WHERE tanggal = '$tgl_pilih'");
    if (mysqli_num_rows($q_libur) > 0) {
        $d_libur = mysqli_fetch_assoc($q_libur);
        $is_holiday = true;
        $holiday_reason = $d_libur['keterangan'];
    }
}

$data_siswa = [];
if ($kelas_pilih != '') {
    $sql = "SELECT siswa.nis, siswa.nama, absensi.keterangan, absensi.status_kehadiran 
            FROM siswa 
            LEFT JOIN absensi ON siswa.nis = absensi.nis AND DATE(absensi.waktu_masuk) = '$tgl_pilih'
            WHERE siswa.kelas = '$kelas_pilih' 
            ORDER BY siswa.nama ASC";

    $result = mysqli_query($conn, $sql);
    while ($row = mysqli_fetch_assoc($result)) {
        $data_siswa[] = $row;
    }
}

$is_locked = false;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Manual Absensi</title>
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
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --danger-color: #ef4444;
            --telat-color: #d97706;
            --telat-bg: #fef3c7;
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
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-control,
        .form-select {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.625rem 0.875rem;
            font-size: 0.875rem;
            transition: all 0.2s;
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

        .table-custom {
            width: 100%;
            margin-bottom: 0;
            min-width: 600px;
        }

        .table-custom th {
            background-color: #f9fafb;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.75rem;
            text-transform: uppercase;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
        }

        .table-custom td {
            padding: 12px 16px;
            vertical-align: middle;
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 700;
            display: inline-block;
        }

        .status-hadir {
            background-color: #ecfdf5;
            color: #047857;
        }

        .status-sakit {
            background-color: #fffbeb;
            color: #b45309;
        }

        .status-izin {
            background-color: #eff6ff;
            color: #1d4ed8;
        }

        .status-alpha {
            background-color: #fef2f2;
            color: #b91c1c;
        }

        .status-telat {
            background-color: var(--telat-bg);
            color: var(--telat-color);
        }

        .btn-outline-custom {
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            font-size: 0.7rem;
            font-weight: 600;
            padding: 5px 8px;
        }

        .btn-check:checked+.btn-outline-custom-success {
            background-color: var(--success-color);
            color: white;
            border-color: var(--success-color);
        }

        .btn-check:checked+.btn-outline-custom-warning {
            background-color: var(--warning-color);
            color: white;
            border-color: var(--warning-color);
        }

        .btn-check:checked+.btn-outline-custom-info {
            background-color: var(--info-color);
            color: white;
            border-color: var(--info-color);
        }

        .btn-check:checked+.btn-outline-custom-danger {
            background-color: var(--danger-color);
            color: white;
            border-color: var(--danger-color);
        }

        .sticky-action-bar {
            position: sticky;
            bottom: 15px;
            z-index: 100;
            background: white;
            padding: 12px 20px;
            border-radius: 12px;
            box-shadow: 0 -4px 12px rgba(0, 0, 0, 0.05), 0 4px 6px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-color);
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 10px;
            }

            .card-modern {
                padding: 1rem;
            }

            .btn-group {
                display: flex;
                flex-wrap: wrap;
                gap: 2px;
            }

            .btn-group .btn {
                flex: 1 1 45%;
                border-radius: 6px !important;
                margin: 0 !important;
            }

            .sticky-action-bar {
                bottom: 10px;
                padding: 10px;
            }

            .sticky-action-bar button {
                width: 100% !important;
            }
        }

        .toast-container {
            z-index: 1100;
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast align-items-center text-white bg-success border-0" role="alert"
            aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastMessage">Data absensi manual berhasil disimpan!</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                    aria-label="Close"></button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="confirmSaveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Konfirmasi Simpan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-secondary">Apakah Anda yakin ingin menyimpan perubahan data absensi ini?
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary px-4" onclick="submitAbsensi()">Ya, Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-3 py-md-5">
        <div class="card-modern">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label">Tanggal Absensi</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= $tgl_pilih ?>" required>
                </div>

                <?php if ($role == 'admin' || $role == 'piket'): ?>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Pilih Kelas</label>
                        <select name="kelas" class="form-select">
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($daftar_kelas_db as $k): ?>
                                <option value="<?= $k ?>" <?= $kelas_pilih == $k ? 'selected' : '' ?>><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="col-12 col-md-4">
                    <button type="submit" class="btn-primary-custom">
                        <i class="bi bi-filter me-2"></i>Tampilkan Data
                    </button>
                </div>
            </form>
        </div>

        <?php if ($kelas_pilih != ''): ?>
            <form id="formAbsensi" method="POST">
                <input type="hidden" name="tanggal" value="<?= $tgl_pilih ?>">
                <input type="hidden" name="kelas_pilih" value="<?= $kelas_pilih ?>">

                <div class="card-modern p-0 overflow-hidden">
                    <div class="p-3 p-md-4 border-bottom bg-white d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark fs-6">Kelas <?= $kelas_pilih ?></h6>
                        <?php if ($is_holiday): ?>
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger small"><i
                                    class="bi bi-calendar-x me-1"></i> <?= $holiday_reason ?></span>
                        <?php else: ?>
                            <span class="badge bg-light text-secondary border small"><?= count($data_siswa) ?> Siswa</span>
                        <?php endif; ?>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Nama Siswa</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Ubah Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data_siswa as $idx => $s):
                                    $ket = $s['keterangan'] ? $s['keterangan'] : 'Alpha';
                                    $status_kehadiran = $s['status_kehadiran'] ?? '';

                                    $badge_class = "status-" . strtolower($ket);
                                    if ($ket == 'Hadir' && $status_kehadiran == 'Terlambat') {
                                        $badge_class = "status-telat";
                                    }
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark small"><?= $s['nama'] ?></div>
                                            <div class="text-secondary" style="font-size: 0.75rem;"><?= $s['nis'] ?></div>
                                            <input type="hidden" name="nis[]" value="<?= $s['nis'] ?>">
                                        </td>
                                        <td class="text-center">
                                            <span class="status-badge <?= $badge_class ?>"><?= strtoupper($ket) ?></span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <input type="radio" class="btn-check" name="keterangan[<?= $idx ?>]"
                                                    id="H<?= $idx ?>" value="Hadir" <?= $ket == 'Hadir' ? 'checked' : '' ?>
                                                    <?= (($is_locked || $is_holiday) && $role != 'admin') ? 'disabled' : '' ?>>
                                                <label class="btn btn-outline-custom btn-outline-custom-success"
                                                    for="H<?= $idx ?>">Hadir</label>

                                                <input type="radio" class="btn-check" name="keterangan[<?= $idx ?>]"
                                                    id="S<?= $idx ?>" value="Sakit" <?= $ket == 'Sakit' ? 'checked' : '' ?>
                                                    <?= (($is_locked || $is_holiday) && $role != 'admin') ? 'disabled' : '' ?>>
                                                <label class="btn btn-outline-custom btn-outline-custom-warning"
                                                    for="S<?= $idx ?>">Sakit</label>

                                                <input type="radio" class="btn-check" name="keterangan[<?= $idx ?>]"
                                                    id="I<?= $idx ?>" value="Izin" <?= $ket == 'Izin' ? 'checked' : '' ?>
                                                    <?= (($is_locked || $is_holiday) && $role != 'admin') ? 'disabled' : '' ?>>
                                                <label class="btn btn-outline-custom btn-outline-custom-info"
                                                    for="I<?= $idx ?>">Izin</label>

                                                <input type="radio" class="btn-check" name="keterangan[<?= $idx ?>]"
                                                    id="A<?= $idx ?>" value="Alpha" <?= $ket == 'Alpha' ? 'checked' : '' ?>
                                                    <?= (($is_locked || $is_holiday) && $role != 'admin') ? 'disabled' : '' ?>>
                                                <label class="btn btn-outline-custom btn-outline-custom-danger"
                                                    for="A<?= $idx ?>">Alpha</label>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if (count($data_siswa) > 0): ?>
                    <div class="sticky-action-bar d-flex justify-content-between align-items-center">
                        <?php if ($is_holiday && $role != 'admin'): ?>
                            <div class="text-danger fw-bold small"><i class="bi bi-exclamation-circle me-2"></i> Absen tidak bisa di
                                hari libur.</div>
                        <?php elseif ($is_locked && $role != 'admin'): ?>
                            <div class="text-danger fw-bold small"><i class="bi bi-lock-fill me-2"></i> Data sudah difinalisasi.
                            </div>
                        <?php else: ?>
                            <span class="text-secondary small d-none d-md-block"><i class="bi bi-info-circle me-1"></i> Periksa
                                kembali sebelum menyimpan.</span>
                            <button type="button" class="btn-primary-custom w-auto px-md-5" data-bs-toggle="modal"
                                data-bs-target="#confirmSaveModal">Simpan Perubahan</button>
                            <input type="hidden" name="simpan" value="1">
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </form>
        <?php else: ?>
            <div class="text-center py-5">
                <div class="bg-light rounded-circle p-4 d-inline-block mb-3 text-secondary"><i
                        class="bi bi-filter-circle fs-1"></i></div>
                <h6 class="text-dark fw-bold">Belum Ada Data Ditampilkan</h6>
                <p class="text-secondary small">Silakan pilih Tanggal dan Kelas terlebih dahulu.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let saveModal;
        document.addEventListener('DOMContentLoaded', function () {
            saveModal = new bootstrap.Modal(document.getElementById('confirmSaveModal'));
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('status') === 'success') {
                const toast = new bootstrap.Toast(document.getElementById('liveToast'));
                toast.show();
            }
        });

        function submitAbsensi() {
            document.getElementById('formAbsensi').submit();
        }

        function updateClock() {
            const now = new Date();
            const clockEl = document.getElementById('live-clock');
            if (clockEl) clockEl.textContent = now.toLocaleTimeString('id-ID', { hour12: false });
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>

</html>