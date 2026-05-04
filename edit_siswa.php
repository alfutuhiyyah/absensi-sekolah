<?php
session_start();
include 'koneksi.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("location: data_siswa.php?status=danger&msg=ID+Siswa+tidak+ditemukan");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query = mysqli_query($conn, "SELECT * FROM siswa WHERE id = '$id'");
$d = mysqli_fetch_assoc($query);

if (!$d) {
    header("location: data_siswa.php");
    exit;
}

$status_update = false;

if (isset($_POST['update'])) {
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $rfid = mysqli_real_escape_string($conn, $_POST['rfid_uid']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
    $hp = mysqli_real_escape_string($conn, $_POST['hp']);
    $tg_id = mysqli_real_escape_string($conn, $_POST['telegram_id']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);

    $foto_final = $d['foto'];
    if (!empty($_FILES['foto']['name'])) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_baru = $nis . "_" . time() . "." . $ext;
        if (move_uploaded_file($_FILES['foto']['tmp_name'], "img/siswa/" . $foto_baru)) {
            if ($d['foto'] != "" && file_exists("img/siswa/" . $d['foto'])) {
                unlink("img/siswa/" . $d['foto']);
            }
            $foto_final = $foto_baru;
        }
    }

    $update = mysqli_query($conn, "UPDATE siswa SET 
                nis='$nis', rfid_uid='$rfid', nama='$nama', kelas='$kelas', 
                no_hp_ortu='$hp', telegram_chat_id='$tg_id', email='$email', foto='$foto_final' 
              WHERE id='$id'");

    if ($update) {
        header("location: data_siswa.php?status=success");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Edit Data Siswa</title>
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
            --danger-color: #ef4444;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
        }

        .container-custom {
            max-width: 800px;
            margin: 0 auto;
        }

        .header-action {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .btn-back {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: white;
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            transition: all 0.2s;
            text-decoration: none;
            flex-shrink: 0;
        }

        .btn-back:hover {
            background-color: #f3f4f6;
            color: var(--primary-color);
        }

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }

        @media (min-width: 768px) {
            .card-modern {
                padding: 32px;
            }
        }

        .section-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
        }

        .avatar-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 32px;
        }

        .avatar-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            margin-bottom: 16px;
            background-color: #f3f4f6;
        }

        .btn-upload {
            position: relative;
            overflow: hidden;
            display: inline-block;
            cursor: pointer;
            color: var(--primary-color);
            font-weight: 500;
            font-size: 0.875rem;
        }

        .btn-upload input[type=file] {
            position: absolute;
            font-size: 100px;
            opacity: 0;
            right: 0;
            top: 0;
            cursor: pointer;
        }

        .form-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 6px;
        }

        .form-control,
        .form-select {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.95rem;
            color: var(--text-primary);
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            outline: none;
        }

        .btn-save {
            background-color: var(--primary-color);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            padding: 12px 24px;
            width: 100%;
            font-size: 1rem;
            transition: background-color 0.2s;
            margin-top: 24px;
        }

        .btn-save:hover {
            background-color: var(--primary-hover);
        }

        .text-hint {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 4px;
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
                <div class="toast-body">
                    <i class="bi bi-check-circle me-2"></i> Data Berhasil Diperbarui!
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                    aria-label="Close"></button>
            </div>
        </div>
    </div>

    <div class="container py-4 py-md-5">
        <div class="container-custom">
            <form method="POST" enctype="multipart/form-data">
                <div class="card-modern">

                    <div class="avatar-section">
                        <?php
                        $foto_path = "img/siswa/" . $d['foto'];
                        $img_src = (!empty($d['foto']) && file_exists($foto_path)) ? $foto_path : "";
                        ?>
                        <?php if ($img_src): ?>
                            <img src="<?= $img_src ?>" class="avatar-preview" id="preview-img">
                        <?php else: ?>
                            <div class="avatar-preview d-flex align-items-center justify-content-center text-secondary"
                                id="preview-placeholder">
                                <i class="bi bi-person-fill fs-1"></i>
                            </div>
                        <?php endif; ?>

                        <label class="btn-upload">
                            <span><i class="bi bi-camera me-1"></i> Ubah Foto Profil</span>
                            <input type="file" name="foto" accept="image/*" onchange="previewFile(this)">
                        </label>
                    </div>

                    <div class="section-title">Informasi Akademik</div>

                    <div class="row g-3 g-md-4 mb-4">
                        <div class="col-12 col-md-6">
                            <label class="form-label">Nomor Induk Siswa (NIS)</label>
                            <input type="text" name="nis" class="form-control"
                                value="<?= htmlspecialchars($d['nis']) ?>" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">Kartu RFID (UID)</label>
                            <input type="text" name="rfid_uid" class="form-control font-monospace"
                                value="<?= htmlspecialchars($d['rfid_uid']) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control"
                                value="<?= htmlspecialchars($d['nama']) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Kelas</label>
                            <select name="kelas" class="form-select">
                                <?php
                                $qk = mysqli_query($conn, "SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC");
                                while ($k = mysqli_fetch_assoc($qk)) {
                                    $sel = ($d['kelas'] == $k['nama_kelas']) ? 'selected' : '';
                                    echo "<option value='" . htmlspecialchars($k['nama_kelas']) . "' $sel>" . htmlspecialchars($k['nama_kelas']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="section-title mt-5">Kontak & Notifikasi</div>

                    <div class="row g-3 g-md-4">
                        <div class="col-12 col-md-6">
                            <label class="form-label">Nomor WhatsApp</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-secondary">+</span>
                                <input type="text" name="hp" class="form-control border-start-0 ps-0"
                                    value="<?= htmlspecialchars($d['no_hp_ortu']) ?>" required>
                            </div>
                            <div class="text-hint">Gunakan format internasional (contoh: 628123...)</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">ID Telegram</label>
                            <input type="text" name="telegram_id" class="form-control"
                                value="<?= htmlspecialchars($d['telegram_chat_id']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat Email</label>
                            <input type="email" name="email" class="form-control"
                                value="<?= htmlspecialchars($d['email']) ?>">
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <a href="data_siswa.php" class="btn btn-light border flex-grow-1"
                            style="border-radius: 8px; padding: 12px; font-weight: 600;">
                            Kembali
                        </a>
                        <button type="submit" name="update" class="btn-save shadow-sm flex-grow-1"
                            style="margin-top: 0;">
                            Simpan
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewFile(input) {
            var file = input.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function () {
                    var img = document.getElementById('preview-img');
                    var placeholder = document.getElementById('preview-placeholder');

                    if (img) {
                        img.src = reader.result;
                    } else if (placeholder) {
                        var newImg = document.createElement('img');
                        newImg.id = 'preview-img';
                        newImg.className = 'avatar-preview';
                        newImg.src = reader.result;
                        placeholder.parentNode.replaceChild(newImg, placeholder);
                    }
                }
                reader.readAsDataURL(file);
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('status') === 'success') {
                const toastEl = document.getElementById('liveToast');
                const toast = new bootstrap.Toast(toastEl);
                toast.show();
            }
        });
    </script>
</body>

</html>