<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}

$role = $_SESSION['role'];
$kelas_diampu = isset($_SESSION['kelas_diampu']) ? $_SESSION['kelas_diampu'] : '';

// Get categories
$q_kategori = mysqli_query($conn, "SELECT * FROM kategori_pelanggaran ORDER BY id ASC");

// Get students (filter by kelas_diampu if walikelas)
$sql_siswa = "SELECT nis, nama, kelas FROM siswa";
if ($role == 'walikelas' && $kelas_diampu != '') {
    $sql_siswa .= " WHERE kelas = '$kelas_diampu'";
}
$sql_siswa .= " ORDER BY nama ASC";
$q_siswa = mysqli_query($conn, $sql_siswa);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Input e-TILANG</title>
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

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .form-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.375rem;
        }

        .form-select,
        .form-control {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.625rem 0.75rem;
            font-size: 0.875rem;
            color: var(--text-primary);
        }

        .form-select:focus,
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .btn-primary-custom {
            background-color: var(--primary-color);
            border: none;
            color: white;
            font-weight: 500;
            padding: 0.625rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: background 0.2s;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
            color: white;
        }

        #preview-container {
            margin-top: 10px;
            max-width: 100%;
            border-radius: 8px;
            overflow: hidden;
            display: none;
        }

        #preview-container img,
        #preview-container video {
            max-width: 100%;
            max-height: 300px;
            object-fit: contain;
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0 fw-bold">Input Laporan Pelanggaran (e-TILANG)</h4>
            <a href="e_tilang_data.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-task"></i> Data
                Tilang</a>
        </div>

        <div class="card-modern mx-auto" style="max-width: 700px;">
            <div id="alert-container"></div>

            <form id="formTilang" enctype="multipart/form-data">
                <input type="hidden" name="action" value="submit_pelanggaran">

                <div class="mb-3">
                    <label class="form-label">Pilih Siswa</label>
                    <select name="nis" id="nis" class="form-select" required>
                        <option value="">-- Pilih Siswa --</option>
                        <?php while ($s = mysqli_fetch_assoc($q_siswa)): ?>
                            <option value="<?= $s['nis'] ?>">
                                <?= $s['nama'] ?> (
                                <?= $s['kelas'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kategori Pelanggaran</label>
                    <select id="kategori_id" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php while ($k = mysqli_fetch_assoc($q_kategori)): ?>
                            <option value="<?= $k['id'] ?>">
                                <?= $k['nama_kategori'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Jenis Pelanggaran</label>
                    <select name="jenis_pelanggaran_id" id="jenis_pelanggaran_id" class="form-select" required disabled>
                        <option value="">-- Pilih Pelanggaran Dahulu --</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Sanksi yang Berlaku (Otomatis)</label>
                    <textarea id="sanksi_preview" class="form-control" rows="2" readonly
                        placeholder="Sanksi akan muncul di sini..."></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Catatan Tambahan (Opsional)</label>
                    <textarea name="catatan" class="form-control" rows="3"
                        placeholder="Tuliskan keterangan detail kejadian..."></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label">Bukti Foto / Video (Wajib)</label>
                    <input type="file" name="bukti_media" id="bukti_media" class="form-control"
                        accept="image/*,video/mp4,video/webm" required>
                    <div class="form-text mt-1">Format: JPG, PNG, WEBP, MP4 (Max 20MB)</div>
                    <div id="preview-container">
                        <!-- Preview injected here via JS -->
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary-custom" id="btnSubmit">
                        <i class="bi bi-send me-1"></i> Kirim Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        $(document).ready(function () {
            // Load Jenis Pelanggaran when Kategori changes
            $('#kategori_id').change(function () {
                let kat_id = $(this).val();
                let jenis_select = $('#jenis_pelanggaran_id');
                let sanksi_preview = $('#sanksi_preview');

                jenis_select.html('<option value="">Memuat...</option>').prop('disabled', true);
                sanksi_preview.val('');

                if (kat_id) {
                    $.getJSON('api_etilang.php', { action: 'get_jenis_pelanggaran', kategori_id: kat_id }, function (res) {
                        if (res.status === 'success') {
                            jenis_select.html('<option value="">-- Pilih Pelanggaran --</option>');
                            $.each(res.data, function (i, item) {
                                jenis_select.append($('<option>', {
                                    value: item.id,
                                    text: item.nama_pelanggaran
                                }));
                            });
                            jenis_select.prop('disabled', false);
                        }
                    });
                } else {
                    jenis_select.html('<option value="">-- Pilih Kategori Dahulu --</option>');
                }
            });

            // Load Sanksi when Jenis changes
            $('#jenis_pelanggaran_id').change(function () {
                let jenis_id = $(this).val();
                let sanksi_preview = $('#sanksi_preview');

                if (jenis_id) {
                    sanksi_preview.val('Memuat...');
                    $.getJSON('api_etilang.php', { action: 'get_sanksi', jenis_id: jenis_id }, function (res) {
                        if (res.status === 'success') {
                            sanksi_preview.val(res.sanksi);
                        } else {
                            sanksi_preview.val('Error memuat sanksi.');
                        }
                    });
                } else {
                    sanksi_preview.val('');
                }
            });

            // Preview Media
            $('#bukti_media').change(function () {
                let file = this.files[0];
                let container = $('#preview-container');
                container.empty().hide();

                if (file) {
                    let fileType = file.type;
                    let fileURL = URL.createObjectURL(file);

                    if (fileType.startsWith('image/')) {
                        container.append('<img src="' + fileURL + '" alt="Preview" class="img-thumbnail mt-2">').fadeIn();
                    } else if (fileType.startsWith('video/')) {
                        container.append('<video src="' + fileURL + '" controls class="mt-2 w-100 rounded"></video>').fadeIn();
                    }
                }
            });

            // Submit Form
            $('#formTilang').submit(function (e) {
                e.preventDefault();

                let formData = new FormData(this);
                let btn = $('#btnSubmit');

                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Mengirim...');

                $.ajax({
                    url: 'proses_etilang.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function (response) {
                        let res = typeof response === 'string' ? JSON.parse(response) : response;

                        let alertHtml = '';
                        if (res.status === 'success') {
                            alertHtml = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>' + res.message + '</div>';
                            $('#formTilang')[0].reset();
                            $('#jenis_pelanggaran_id').prop('disabled', true).html('<option value="">-- Pilih Kategori Dahulu --</option>');
                            $('#sanksi_preview').val('');
                            $('#preview-container').empty().hide();
                        } else {
                            alertHtml = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>' + res.message + '</div>';
                        }

                        $('#alert-container').html(alertHtml);
                        $('html, body').animate({ scrollTop: 0 }, 'fast');

                        btn.prop('disabled', false).html('<i class="bi bi-send me-1"></i> Kirim Laporan');
                    },
                    error: function () {
                        $('#alert-container').html('<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>Terjadi kesalahan sistem.</div>');
                        btn.prop('disabled', false).html('<i class="bi bi-send me-1"></i> Kirim Laporan');
                        $('html, body').animate({ scrollTop: 0 }, 'fast');
                    }
                });
            });
        });
    </script>
</body>

</html>