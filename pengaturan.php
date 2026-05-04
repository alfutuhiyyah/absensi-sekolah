<?php
session_start();
include 'koneksi.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("location: dashboard.php");
    exit;
}

if (isset($_POST['tambah_libur'])) {
    $tgl = $_POST['tgl_libur'];
    $ket = mysqli_real_escape_string($conn, $_POST['ket_libur']);
    mysqli_query($conn, "INSERT INTO libur_manual (tanggal, keterangan) VALUES ('$tgl', '$ket')");
    header("location: pengaturan.php?status=success&msg=Hari+libur+berhasil+ditambahkan");
    exit;
}

if (isset($_GET['hapus_libur'])) {
    $id = $_GET['hapus_libur'];
    mysqli_query($conn, "DELETE FROM libur_manual WHERE id=$id");
    header("location: pengaturan.php?status=success&msg=Hari+libur+telah+dihapus");
    exit;
}

$data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pengaturan WHERE id=1"));

if (isset($_POST['test_wa'])) {
    $token = mysqli_real_escape_string($conn, $_POST['wa_token']);
    $url = mysqli_real_escape_string($conn, $_POST['wa_api_url']);
    $target = mysqli_real_escape_string($conn, $_POST['test_nomor']);
    $pesan = "Tes Koneksi WhatsApp dari " . $data['nama_sekolah'] . " BERHASIL.\nToken dan URL API sudah valid.";

    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => array('target' => $target, 'message' => $pesan),
        CURLOPT_HTTPHEADER => array("Authorization: $token"),
    ));
    $res = curl_exec($curl);
    curl_close($curl);

    $result = json_decode($res, true);
    if (isset($result['status']) && $result['status'] == true) {
        header("location: pengaturan.php?status=success&msg=Pesan+WhatsApp+berhasil+terkirim");
    } else {
        header("location: pengaturan.php?status=danger&msg=WhatsApp+gagal+terkirim.+Cek+token/kuota");
    }
    exit;
}

if (isset($_POST['test_tg'])) {
    $token = $data['tg_bot_token'];
    $chat_id = mysqli_real_escape_string($conn, $_POST['test_chat_id']);
    $pesan = "🔔 *TES KONEKSI TELEGRAM*\nBot berhasil terhubung dengan sistem " . $data['nama_sekolah'] . ".\nStatus: Valid.";

    $url = "https://api.telegram.org/bot$token/sendMessage?chat_id=$chat_id&text=" . urlencode($pesan) . "&parse_mode=Markdown";
    $res = @file_get_contents($url);
    $res_arr = json_decode($res, true);

    if (isset($res_arr['ok']) && $res_arr['ok'] == true) {
        header("location: pengaturan.php?status=success&msg=Telegram+berhasil+terkirim");
    } else {
        header("location: pengaturan.php?status=danger&msg=Gagal!+Cek+Token+Bot+atau+Chat+ID");
    }
    exit;
}

if (isset($_POST['test_email'])) {
    require 'libs/PHPMailer/src/Exception.php';
    require 'libs/PHPMailer/src/PHPMailer.php';
    require 'libs/PHPMailer/src/SMTP.php';

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $data['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $data['smtp_user'];
        $mail->Password = $data['smtp_pass'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $data['smtp_port'];

        $mail->setFrom($data['smtp_user'], $data['nama_sekolah']);
        $mail->addAddress($_POST['test_email_addr']);
        $mail->isHTML(true);
        $mail->Subject = 'Uji Coba Sistem Email Absensi';
        $mail->Body = "<h3>Koneksi Berhasil!</h3><p>Sistem <b>" . $data['nama_sekolah'] . "</b> kini siap mengirim laporan via Email.</p>";

        $mail->send();
        header("location: pengaturan.php?status=success&msg=Email+berhasil+terkirim");
    } catch (Exception $e) {
        header("location: pengaturan.php?status=danger&msg=Email+Gagal!+SMTP+Error");
    }
    exit;
}

if (isset($_POST['simpan_pengaturan'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_sekolah']);
    $masuk = $_POST['jam_masuk'];
    $pulang_min = $_POST['jam_pulang_min'];
    $timezone = $_POST['timezone'];
    $libur_p = $_POST['libur_pekanan'];
    $mode_p = isset($_POST['mode_absen_pulang']) ? 1 : 0;
    $wa_mode = $_POST['wa_mode'];
    $wa_token = mysqli_real_escape_string($conn, $_POST['wa_token']);
    $wa_url = mysqli_real_escape_string($conn, $_POST['wa_api_url']);
    $tg_token = mysqli_real_escape_string($conn, $_POST['tg_bot_token']);

    $latitude = mysqli_real_escape_string($conn, $_POST['latitude_sekolah']);
    $longitude = mysqli_real_escape_string($conn, $_POST['longitude_sekolah']);
    $radius = (int) $_POST['radius_absen'];

    $smtp_host = mysqli_real_escape_string($conn, $_POST['smtp_host']);
    $smtp_port = mysqli_real_escape_string($conn, $_POST['smtp_port']);
    $smtp_user = mysqli_real_escape_string($conn, $_POST['smtp_user']);
    $smtp_pass = mysqli_real_escape_string($conn, $_POST['smtp_pass']);

    $p_masuk = mysqli_real_escape_string($conn, $_POST['pesan_masuk']);
    $p_pulang = mysqli_real_escape_string($conn, $_POST['pesan_pulang']);

    $logo_final = $data['logo_sekolah'];
    if (!empty($_FILES['logo']['name'])) {
        $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $nama_logo = "logo_" . time() . "." . $ext;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], "img/" . $nama_logo)) {
            $logo_final = $nama_logo;
        }
    }

    $q_jam_ist1_mulai = $_POST['jam_ist1_mulai'];
    $q_jam_ist1_selesai = $_POST['jam_ist1_selesai'];
    $q_jam_ist2_mulai = $_POST['jam_ist2_mulai'];
    $q_jam_ist2_selesai = $_POST['jam_ist2_selesai'];

    $query = "UPDATE pengaturan SET 
              nama_sekolah='$nama', jam_masuk='$masuk', jam_pulang_min='$pulang_min', 
              jam_ist1_mulai='$q_jam_ist1_mulai', jam_ist1_selesai='$q_jam_ist1_selesai',
              jam_ist2_mulai='$q_jam_ist2_mulai', jam_ist2_selesai='$q_jam_ist2_selesai',
              timezone='$timezone', libur_pekanan='$libur_p', mode_absen_pulang='$mode_p',
              wa_mode='$wa_mode', wa_token='$wa_token', wa_api_url='$wa_url',
              tg_bot_token='$tg_token', 
              smtp_host='$smtp_host', smtp_port='$smtp_port', smtp_user='$smtp_user', smtp_pass='$smtp_pass',
              pesan_masuk='$p_masuk', pesan_pulang='$p_pulang', 
              logo_sekolah='$logo_final',
              latitude_sekolah='$latitude', longitude_sekolah='$longitude', radius_absen='$radius'
              WHERE id=1";

    if (mysqli_query($conn, $query)) {
        header("location: pengaturan.php?status=success&msg=Pengaturan+berhasil+diperbarui");
        exit;
    }
}

if (isset($_POST['hapus_data_massal'])) {
    if (!empty($_POST['pilihan_hapus'])) {
        foreach ($_POST['pilihan_hapus'] as $item) {
            if ($item == 'absensi')
                mysqli_query($conn, "DELETE FROM absensi");
            if ($item == 'wa')
                mysqli_query($conn, "DELETE FROM wa_queue");
            if ($item == 'siswa') {
                mysqli_query($conn, "DELETE FROM absensi");
                mysqli_query($conn, "DELETE FROM siswa");
            }
            if ($item == 'kelas')
                mysqli_query($conn, "DELETE FROM kelas");
        }
        header("location: pengaturan.php?status=success&msg=Data+massal+berhasil+dibersihkan");
        exit;
    }
}


?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem</title>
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
            --danger-color: #ef4444;
            --success-color: #10b981;
            --info-color: #3b82f6;
            --warning-color: #f59e0b;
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
            margin-bottom: 1.25rem;
        }

        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }

        .section-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }

        .section-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            background-color: #f3f4f6;
            color: var(--text-secondary);
            flex-shrink: 0;
        }

        .form-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 0.4rem;
        }

        .form-control,
        .form-select {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.625rem 0.875rem;
            font-size: 0.875rem;
            color: var(--text-primary);
            transition: all 0.2s;
        }

        .form-control:focus,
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
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            width: 100%;
            transition: background 0.2s ease;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
        }

        .logo-preview {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: contain;
            border: 1px solid var(--border-color);
            padding: 4px;
            background-color: #f9fafb;
        }

        .test-card {
            border-left: 4px solid transparent;
        }

        .test-card-success {
            border-left-color: var(--success-color);
        }

        .test-card-info {
            border-left-color: var(--info-color);
        }

        .test-card-warning {
            border-left-color: var(--warning-color);
        }

        .test-card-danger {
            border-left-color: var(--danger-color);
        }

        .btn-test {
            font-size: 0.875rem;
            font-weight: 500;
            padding: 0.625rem 1rem;
            border-radius: 0 8px 8px 0;
        }

        .table-responsive {
            margin: 0 -1.25rem;
            width: calc(100% + 2.5rem);
        }

        .table-custom {
            width: 100%;
            font-size: 0.8125rem;
            margin-bottom: 0;
        }

        .table-custom th {
            background-color: #f9fafb;
            font-weight: 600;
            color: var(--text-secondary);
            padding: 10px 1.25rem;
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }

        .table-custom td {
            padding: 10px 1.25rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .btn-icon-danger {
            color: var(--danger-color);
            background: transparent;
            border: none;
            padding: 4px;
            font-size: 1rem;
        }

        @media (min-width: 992px) {
            .page-header {
                margin-bottom: 2rem;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .table-responsive {
                margin: 0;
                width: 100%;
            }
        }

        @media (max-width: 576px) {
            .card-modern {
                padding: 1rem;
            }

            .section-header {
                margin-bottom: 1rem;
            }

            .btn-primary-custom {
                padding: 0.6rem;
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
        <div id="liveToast" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive"
            aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastMessage"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                    aria-label="Close"></button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="confirmActionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" id="modalTitle">Konfirmasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-secondary" id="modalBody">
                    Apakah Anda yakin ingin melakukan tindakan ini?
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <a id="modalConfirmBtn" href="#" class="btn btn-danger px-4">Ya, Lanjutkan</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-3 py-lg-5">
        <div class="row g-3 g-lg-4">
            <div class="col-lg-8 order-2 order-lg-1">
                <form method="POST" enctype="multipart/form-data">
                    <div class="card-modern">
                        <div class="section-header">
                            <div class="section-icon text-primary"><i class="bi bi-sliders"></i></div>
                            <h2 class="section-title">Identitas & Preferensi Umum</h2>
                        </div>
                        <div class="row align-items-center mb-4 g-3">
                            <div class="col-auto">
                                <img src="img/<?= $data['logo_sekolah'] ?>" class="logo-preview">
                            </div>
                            <div class="col">
                                <label class="form-label">Logo Instansi</label>
                                <input type="file" name="logo" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Sekolah / Instansi</label>
                            <input type="text" name="nama_sekolah" class="form-control"
                                value="<?= htmlspecialchars($data['nama_sekolah']) ?>" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Zona Waktu</label>
                                <select name="timezone" class="form-select">
                                    <option value="Asia/Jakarta" <?= $data['timezone'] == 'Asia/Jakarta' ? 'selected' : '' ?>>WIB (Jakarta)</option>
                                    <option value="Asia/Makassar" <?= $data['timezone'] == 'Asia/Makassar' ? 'selected' : '' ?>>WITA (Makassar)</option>
                                    <option value="Asia/Jayapura" <?= $data['timezone'] == 'Asia/Jayapura' ? 'selected' : '' ?>>WIT (Jayapura)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Libur Pekanan</label>
                                <select name="libur_pekanan" class="form-select">
                                    <option value="minggu" <?= $data['libur_pekanan'] == 'minggu' ? 'selected' : '' ?>>
                                        Minggu Saja</option>
                                    <option value="sabtu_minggu" <?= $data['libur_pekanan'] == 'sabtu_minggu' ? 'selected' : '' ?>>Sabtu & Minggu</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label">Batas Jam Masuk</label>
                                <input type="time" name="jam_masuk" class="form-control"
                                    value="<?= $data['jam_masuk'] ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Mulai Absen Pulang</label>
                                <input type="time" name="jam_pulang_min" class="form-control"
                                    value="<?= $data['jam_pulang_min'] ?>">
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label">Mulai Istirahat 1</label>
                                <input type="time" name="jam_ist1_mulai" class="form-control"
                                    value="<?= isset($data['jam_ist1_mulai']) ? $data['jam_ist1_mulai'] : '10:00' ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Selesai Istirahat 1</label>
                                <input type="time" name="jam_ist1_selesai" class="form-control"
                                    value="<?= isset($data['jam_ist1_selesai']) ? $data['jam_ist1_selesai'] : '10:30' ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Mulai Istirahat 2</label>
                                <input type="time" name="jam_ist2_mulai" class="form-control"
                                    value="<?= isset($data['jam_ist2_mulai']) ? $data['jam_ist2_mulai'] : '12:00' ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Selesai Istirahat 2</label>
                                <input type="time" name="jam_ist2_selesai" class="form-control"
                                    value="<?= isset($data['jam_ist2_selesai']) ? $data['jam_ist2_selesai'] : '12:30' ?>">
                            </div>
                        </div>
                        <div
                            class="mt-4 p-3 bg-light rounded-3 d-flex justify-content-between align-items-center border border-light">
                            <div>
                                <span class="fw-semibold text-dark d-block" style="font-size: 0.875rem;">Mode Absen
                                    Pulang</span>
                                <small class="text-secondary">Wajibkan siswa melakukan scan saat pulang?</small>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="mode_absen_pulang"
                                    <?= $data['mode_absen_pulang'] == 1 ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>

                    <div class="card-modern">
                        <div class="section-header">
                            <div class="section-icon text-danger"><i class="bi bi-geo-alt"></i></div>
                            <h2 class="section-title">Lokasi Sekolah (GPS)</h2>
                        </div>
                        <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i> Digunakan untuk
                            validasi absensi Guru. Dapatkan koordinat dari Google Maps.</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="latitude_sekolah" class="form-control" placeholder="-6.2088..."
                                    value="<?= htmlspecialchars($data['latitude_sekolah'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="longitude_sekolah" class="form-control"
                                    placeholder="106.8456..."
                                    value="<?= htmlspecialchars($data['longitude_sekolah'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Radius (Meter)</label>
                                <input type="number" name="radius_absen" class="form-control" placeholder="100"
                                    value="<?= htmlspecialchars($data['radius_absen'] ?? '100') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="card-modern">
                        <div class="section-header">
                            <div class="section-icon text-success"><i class="bi bi-whatsapp"></i></div>
                            <h2 class="section-title">Integrasi WhatsApp (Fonnte)</h2>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Mode Kirim</label>
                                <select name="wa_mode" class="form-select">
                                    <option value="0" <?= $data['wa_mode'] == 0 ? 'selected' : '' ?>>Langsung (Real-time)
                                    </option>
                                    <option value="1" <?= $data['wa_mode'] == 1 ? 'selected' : '' ?>>Antrean (Delay Acak)
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">API Token</label>
                                <input type="password" name="wa_token" class="form-control font-monospace"
                                    value="<?= $data['wa_token'] ?>">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">API Endpoint URL</label>
                            <input type="text" name="wa_api_url" class="form-control font-monospace"
                                value="<?= $data['wa_api_url'] ?>">
                        </div>
                    </div>

                    <div class="card-modern">
                        <div class="section-header">
                            <div class="section-icon text-info"><i class="bi bi-telegram"></i></div>
                            <h2 class="section-title">Integrasi Telegram</h2>
                        </div>
                        <div>
                            <label class="form-label">Bot Token</label>
                            <input type="password" name="tg_bot_token" class="form-control font-monospace"
                                value="<?= $data['tg_bot_token'] ?>" placeholder="Token dari @BotFather">
                        </div>
                    </div>

                    <div class="card-modern">
                        <div class="section-header">
                            <div class="section-icon text-warning"><i class="bi bi-envelope"></i></div>
                            <h2 class="section-title">Konfigurasi Email (SMTP)</h2>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label">SMTP Host</label>
                                <input type="text" name="smtp_host" class="form-control font-monospace"
                                    value="<?= $data['smtp_host'] ?>" placeholder="smtp.gmail.com">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Port</label>
                                <input type="number" name="smtp_port" class="form-control font-monospace"
                                    value="<?= $data['smtp_port'] ?>" placeholder="587">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Username / Email</label>
                                <input type="email" name="smtp_user" class="form-control"
                                    value="<?= $data['smtp_user'] ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password / App Password</label>
                                <input type="password" name="smtp_pass" class="form-control"
                                    value="<?= $data['smtp_pass'] ?>">
                            </div>
                        </div>
                    </div>

                    <div class="card-modern">
                        <div class="section-header">
                            <div class="section-icon text-secondary"><i class="bi bi-chat-left-text"></i></div>
                            <h2 class="section-title">Template Pesan Notifikasi</h2>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pesan Saat Masuk</label>
                            <textarea name="pesan_masuk" class="form-control"
                                rows="3"><?= $data['pesan_masuk'] ?></textarea>
                            <div class="form-text text-secondary" style="font-size: 0.75rem;">Gunakan: <b>[nama], [jam],
                                    [telat]</b></div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Pesan Saat Pulang</label>
                            <textarea name="pesan_pulang" class="form-control"
                                rows="3"><?= $data['pesan_pulang'] ?></textarea>
                        </div>
                        <button type="submit" name="simpan_pengaturan" class="btn-primary-custom shadow-sm">Simpan Semua
                            Pengaturan</button>
                    </div>
                </form>
            </div>

            <div class="col-lg-4 order-1 order-lg-2">
                <div class="card-modern test-card test-card-success mb-3">
                    <h6 class="fw-bold mb-3 text-dark">Uji Koneksi WhatsApp</h6>
                    <form method="POST">
                        <input type="hidden" name="wa_token" value="<?= $data['wa_token'] ?>">
                        <input type="hidden" name="wa_api_url" value="<?= $data['wa_api_url'] ?>">
                        <div class="input-group">
                            <input type="text" name="test_nomor" class="form-control" placeholder="628..." required>
                            <button type="submit" name="test_wa"
                                class="btn btn-success btn-test text-white">Kirim</button>
                        </div>
                    </form>
                </div>

                <div class="card-modern test-card test-card-info mb-3">
                    <h6 class="fw-bold mb-3 text-dark">Uji Koneksi Telegram</h6>
                    <form method="POST">
                        <div class="input-group">
                            <input type="text" name="test_chat_id" class="form-control" placeholder="Chat ID" required>
                            <button type="submit" name="test_tg" class="btn btn-info btn-test text-white">Kirim</button>
                        </div>
                    </form>
                </div>

                <div class="card-modern test-card test-card-warning mb-4">
                    <h6 class="fw-bold mb-3 text-dark">Uji Koneksi Email</h6>
                    <form method="POST">
                        <div class="input-group">
                            <input type="email" name="test_email_addr" class="form-control" placeholder="Email Tujuan"
                                required>
                            <button type="submit" name="test_email"
                                class="btn btn-warning btn-test text-dark">Kirim</button>
                        </div>
                    </form>
                </div>

                <div class="card-modern">
                    <h6 class="fw-bold mb-3 text-dark">Manajemen Hari Libur</h6>
                    <form method="POST" class="row g-2 mb-3">
                        <div class="col-12 col-sm-7"><input type="date" name="tgl_libur" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-5"><button type="submit" name="tambah_libur"
                                class="btn btn-dark w-100">Tambah</button></div>
                        <div class="col-12"><input type="text" name="ket_libur" class="form-control"
                                placeholder="Keterangan Libur" required></div>
                    </form>
                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Ket</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_lib = mysqli_query($conn, "SELECT * FROM libur_manual ORDER BY tanggal DESC LIMIT 5");
                                while ($l = mysqli_fetch_assoc($q_lib)): ?>
                                    <tr>
                                        <td><?= date('d/m/y', strtotime($l['tanggal'])) ?></td>
                                        <td><?= $l['keterangan'] ?></td>
                                        <td class="text-end">
                                            <button type="button" class="btn-icon-danger"
                                                onclick="confirmDelete('?hapus_libur=<?= $l['id'] ?>', 'Hapus Hari Libur', 'Apakah Anda yakin ingin menghapus jadwal libur ini?')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-modern test-card test-card-danger mt-4">
                    <h6 class="fw-bold mb-2 text-danger">Zona Berbahaya</h6>
                    <form id="massDeleteForm" method="POST">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="pilihan_hapus[]" value="absensi"
                                id="h1">
                            <label class="form-check-label small" for="h1">Reset Data Absensi</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="pilihan_hapus[]" value="wa" id="h2">
                            <label class="form-check-label small" for="h2">Reset Riwayat WA</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="pilihan_hapus[]" value="siswa"
                                id="h3">
                            <label class="form-check-label small text-danger fw-bold" for="h3">Hapus Semua Siswa</label>
                        </div>
                        <button type="button" class="btn btn-danger w-100" onclick="confirmMassDelete()">Eksekusi
                            Penghapusan</button>
                        <input type="hidden" name="hapus_data_massal" value="1">
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const modal = new bootstrap.Modal(document.getElementById('confirmActionModal'));
        const toast = new bootstrap.Toast(document.getElementById('liveToast'));

        function confirmDelete(url, title, body) {
            document.getElementById('modalTitle').innerText = title;
            document.getElementById('modalBody').innerText = body;
            document.getElementById('modalConfirmBtn').href = url;
            document.getElementById('modalConfirmBtn').onclick = null;
            modal.show();
        }

        function confirmMassDelete() {
            const checkboxes = document.querySelectorAll('input[name="pilihan_hapus[]"]:checked');
            if (checkboxes.length === 0) {
                showToast('danger', 'Pilih minimal satu data untuk dihapus');
                return;
            }
            document.getElementById('modalTitle').innerText = 'Konfirmasi Hapus Massal';
            document.getElementById('modalBody').innerHTML = '<span class="text-danger fw-bold">PERINGATAN!</span> Data yang dipilih akan dihapus secara permanen dari database.';
            const btn = document.getElementById('modalConfirmBtn');
            btn.href = "#";
            btn.onclick = function () { document.getElementById('massDeleteForm').submit(); };
            modal.show();
        }

        function showToast(type, message) {
            const toastEl = document.getElementById('liveToast');
            toastEl.className = `toast align-items-center text-white bg-${type} border-0`;
            document.getElementById('toastMessage').innerText = message;
            toast.show();
        }

        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const msg = urlParams.get('msg');
            if (status && msg) { showToast(status, msg); }
        });
    </script>
</body>

</html>