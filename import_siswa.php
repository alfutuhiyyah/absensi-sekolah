<?php
session_start();
include 'koneksi.php';

if (!file_exists('libs/SimpleXLSX.php')) {
    die("Library libs/SimpleXLSX.php tidak ditemukan! Pastikan file tersebut ada.");
}

require_once 'libs/SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("location: dashboard.php");
    exit;
}

$report = [];
if (isset($_POST['upload'])) {
    $file = $_FILES['file_siswa'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $report[] = "<div class='alert-custom danger'>Gagal upload file. Error code: " . $file['error'] . "</div>";
    } else {
        if ($xlsx = SimpleXLSX::parse($file['tmp_name'])) {
            $rows = $xlsx->rows();
            $sukses = 0;
            $gagal = 0;
            $pesan_error = "";

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];

                if (empty($row[1]))
                    continue;

                $nis = mysqli_real_escape_string($conn, $row[1]);
                $nama = mysqli_real_escape_string($conn, $row[2]);
                $kelas = mysqli_real_escape_string($conn, $row[3]);
                $hp = mysqli_real_escape_string($conn, $row[4]);
                $tg_id = mysqli_real_escape_string($conn, $row[5] ?? '');
                $email = mysqli_real_escape_string($conn, $row[6] ?? '');
                $rfid = $nis;

                $cek = mysqli_query($conn, "SELECT nis FROM siswa WHERE nis = '$nis'");
                if (mysqli_num_rows($cek) > 0) {
                    $gagal++;
                    $pesan_error .= "Baris " . ($i + 1) . ": NIS $nis sudah terdaftar.<br>";
                    continue;
                }

                $cek_kelas = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE nama_kelas = '$kelas'");
                if (mysqli_num_rows($cek_kelas) == 0) {
                    $gagal++;
                    $pesan_error .= "Baris " . ($i + 1) . ": Kelas $kelas tidak ditemukan di data kelas.<br>";
                    continue;
                }

                $q = mysqli_query($conn, "INSERT INTO siswa (nis, rfid_uid, nama, kelas, no_hp_ortu, telegram_chat_id, email, foto) 
                                          VALUES ('$nis', '$rfid', '$nama', '$kelas', '$hp', '$tg_id', '$email', 'default.jpg')");

                if ($q)
                    $sukses++;
                else {
                    $gagal++;
                    $pesan_error .= "Baris " . ($i + 1) . ": Gagal simpan database. " . mysqli_error($conn) . "<br>";
                }
            }
            $report[] = "<div class='alert-custom success'>
                            <i class='bi bi-check-circle-fill me-2'></i> Import Selesai. 
                            <strong>Berhasil: $sukses</strong> | <strong>Gagal: $gagal</strong>
                         </div>";
            if (!empty($pesan_error))
                $report[] = "<div class='alert-custom warning mt-2'><strong>Detail Kegagalan:</strong><br>$pesan_error</div>";
        } else {
            $report[] = "<div class='alert-custom danger'>Format .xlsx tidak valid! " . SimpleXLSX::parseError() . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data Siswa</title>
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
            --success-text: #065f46;
            --success-border: #a7f3d0;
            --warning-bg: #fffbeb;
            --warning-text: #92400e;
            --warning-border: #fde68a;
            --danger-bg: #fef2f2;
            --danger-text: #991b1b;
            --danger-border: #fecaca;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
        }

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            width: 100%;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .download-box {
            background-color: #f3f4f6;
            border: 1px dashed var(--border-color);
            border-radius: 8px;
            padding: 1.25rem;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .btn-download {
            background-color: #ffffff;
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 0.625rem 1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            transition: all 0.2s;
        }

        .form-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-control {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.75rem;
            font-size: 0.875rem;
        }

        .btn-primary-custom {
            background-color: var(--primary-color);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            width: 100%;
            transition: background 0.2s;
            margin-top: 1rem;
        }

        .alert-custom {
            padding: 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 1rem;
            border: 1px solid transparent;
            word-wrap: break-word;
        }

        .alert-custom.success {
            background-color: var(--success-bg);
            color: var(--success-text);
            border-color: var(--success-border);
        }

        .alert-custom.warning {
            background-color: var(--warning-bg);
            color: var(--warning-text);
            border-color: var(--warning-border);
        }

        .alert-custom.danger {
            background-color: var(--danger-bg);
            color: var(--danger-text);
            border-color: var(--danger-border);
        }

        .link-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: var(--text-secondary);
            font-size: 0.875rem;
            text-decoration: none;
            margin-top: 1.5rem;
            width: 100%;
        }

        @media (min-width: 768px) {
            .card-modern {
                padding: 2rem;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .btn-download {
                width: auto;
            }

            .container-md-custom {
                max-width: 600px;
                margin: 0 auto;
            }
        }
    </style>
</head>

<body>

    <div class="container py-4 py-md-5">
        <div class="container-md-custom">

            <div class="page-header">
                <h1 class="page-title">Import Data Siswa</h1>
                <p class="page-subtitle">Unggah data siswa secara massal menggunakan file Excel (.xlsx)</p>
            </div>

            <div class="card-modern">
                <div class="download-box">
                    <p class="mb-3 text-secondary small">Gunakan template standar agar data terbaca dengan benar.</p>
                    <a href="download_template.php" class="btn-download">
                        <i class="bi bi-file-earmark-arrow-down"></i> Download Template Excel
                    </a>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Pilih File Excel</label>
                        <input type="file" name="file_siswa" class="form-control" accept=".xlsx" required>
                        <div class="form-text text-secondary mt-2 small">Pastikan format file adalah .xlsx</div>
                    </div>

                    <button type="submit" name="upload" class="btn-primary-custom">
                        <i class="bi bi-cloud-upload me-2"></i>Mulai Import Data
                    </button>
                </form>

                <div class="mt-4">
                    <?php foreach ($report as $msg)
                        echo $msg; ?>
                </div>

                <div class="text-center mt-4">
                    <a href="data_siswa.php" class="btn w-100 py-2 rounded-3"
                        style="border:1px solid var(--border-color); background:#fff; font-weight:600;">
                        <i class="bi bi-arrow-left me-2"></i>
                        Kembali ke Data Siswa
                    </a>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>