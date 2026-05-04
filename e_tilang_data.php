<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}

$role = $_SESSION['role'];
$kelas_diampu = isset($_SESSION['kelas_diampu']) ? $_SESSION['kelas_diampu'] : '';

// Base query
$sql = "SELECT p.*, s.nama as nama_siswa, s.kelas, j.nama_pelanggaran, j.sanksi, k.nama_kategori, u.nama_lengkap as nama_pelapor 
        FROM pelanggaran_siswa p
        JOIN siswa s ON p.nis = s.nis
        JOIN jenis_pelanggaran j ON p.jenis_pelanggaran_id = j.id
        JOIN kategori_pelanggaran k ON j.kategori_id = k.id
        JOIN users u ON p.dilaporkan_oleh = u.id";

if ($role == 'admin') {
    // Admin sees all
} else if ($role == 'walikelas') {
    // Walikelas sees their own reports OR reports for their class
    if ($kelas_diampu != '') {
        $sql .= " WHERE (p.dilaporkan_oleh = '" . $_SESSION['id'] . "' OR s.kelas = '$kelas_diampu')";
    } else {
        $sql .= " WHERE p.dilaporkan_oleh = '" . $_SESSION['id'] . "'";
    }
} else {
    // Other roles only see their own reports
    $sql .= " WHERE p.dilaporkan_oleh = '" . $_SESSION['id'] . "'";
}

$sql .= " ORDER BY p.waktu_pelanggaran DESC";
$result = mysqli_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data e-TILANG Siswa</title>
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

        .table-custom th {
            background-color: #f9fafb;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.75rem;
            text-transform: uppercase;
        }

        .table-custom td {
            vertical-align: middle;
            font-size: 0.875rem;
        }

        .badge-status {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fef3c7;
            color: #d97706;
        }

        .status-verified {
            background: #ecfdf5;
            color: #047857;
        }

        .status-rejected {
            background: #fef2f2;
            color: #b91c1c;
        }

        #media-preview-modal img,
        #media-preview-modal video {
            max-width: 100%;
            border-radius: 8px;
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0 fw-bold">Data Pelanggaran Siswa</h4>
            <div>
                <a href="e_tilang.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Input Baru</a>
            </div>
        </div>

        <div class="card-modern p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-custom mb-0 table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="ps-4">Siswa</th>
                            <th>Pelanggaran & Sanksi</th>
                            <th>Waktu & Pelapor</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)):
                                $status_class = 'status-' . $row['status'];
                                $media_path = 'uploads/e_tilang/' . $row['bukti_media'];
                                $is_verifikasi_allowed = ($role == 'admin' || $role == 'walikelas') && $row['status'] == 'pending';
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold text-dark">
                                            <?= $row['nama_siswa'] ?>
                                        </div>
                                        <div class="small text-secondary">
                                            <?= $row['nis'] ?> •
                                            <?= $row['kelas'] ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-medium">
                                            <span class="badge bg-secondary mb-1">
                                                <?= $row['nama_kategori'] ?>
                                            </span><br>
                                            <?= $row['nama_pelanggaran'] ?>
                                        </div>
                                        <div class="small text-danger mt-1"><i class="bi bi-exclamation-triangle"></i> Sanksi:
                                            <?= $row['sanksi'] ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small text-dark fw-medium">
                                            <?= date('d M Y H:i', strtotime($row['waktu_pelanggaran'])) ?>
                                        </div>
                                        <div class="small text-secondary">Oleh:
                                            <?= $row['nama_pelapor'] ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-status <?= $status_class ?>">
                                            <?= $row['status'] ?>
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            onclick="lihatDetail(<?= htmlspecialchars(json_encode($row)) ?>, '<?= $media_path ?>', <?= $is_verifikasi_allowed ? 'true' : 'false' ?>)">
                                            Detail & Bukti
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-secondary">Belum ada data pelanggaran.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Detail & Verifikasi -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Detail Pelanggaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-6 border-end">
                        <div class="mb-3">
                            <h6 class="fw-bold mb-1" id="m_siswa">Siswa</h6>
                            <p class="small text-secondary mb-0" id="m_kelas_nis">NIS - Kelas</p>
                        </div>
                        <div class="mb-3">
                            <h6 class="fw-bold mb-1">Pelanggaran (<span id="m_kategori"></span>)</h6>
                            <p class="small mb-1" id="m_pelanggaran"></p>
                            <div class="alert alert-danger py-2 small mb-0"><i
                                    class="bi bi-exclamation-circle me-1"></i> Sanksi: <span id="m_sanksi"></span></div>
                        </div>
                        <div class="mb-3">
                            <h6 class="fw-bold mb-1">Catatan Pelapor</h6>
                            <p class="small text-secondary mb-0" id="m_catatan_pelapor">-</p>
                        </div>

                        <div id="verifikasi-section" style="display:none;" class="mt-4 pt-3 border-top">
                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-shield-check"></i> Form Verifikasi
                            </h6>
                            <form id="formVerifikasi">
                                <input type="hidden" name="action" value="verifikasi_pelanggaran">
                                <input type="hidden" name="pelanggaran_id" id="v_pelanggaran_id">
                                <div class="mb-2">
                                    <label class="form-label small">Catatan Verifikator/BK/Wali Kelas</label>
                                    <textarea name="catatan" class="form-control form-control-sm" rows="2"
                                        placeholder="Tulis catatan jika ada..." required></textarea>
                                </div>
                                <div class="d-flex gap-2 mt-3">
                                    <button type="button" onclick="submitVerifikasi('verified')"
                                        class="btn btn-sm btn-success flex-fill"><i class="bi bi-check-lg"></i>
                                        Verifikasi (Setuju)</button>
                                    <button type="button" onclick="submitVerifikasi('rejected')"
                                        class="btn btn-sm btn-danger flex-fill"><i class="bi bi-x-lg"></i> Tolak
                                        Laporan</button>
                                </div>
                            </form>
                        </div>

                        <div id="hasil-verifikasi-section" style="display:none;" class="mt-4 pt-3 border-top">
                            <h6 class="fw-bold mb-1">Catatan Verifikasi</h6>
                            <p class="small text-secondary mb-0" id="m_catatan_verifikator">-</p>
                        </div>

                    </div>
                    <div class="col-md-6" id="media-preview-modal">
                        <h6 class="fw-bold mb-2">Bukti Media</h6>
                        <div id="m_media_container"
                            class="bg-light d-flex align-items-center justify-content-center rounded p-2"
                            style="min-height: 250px;">
                            <!-- Image/Video goes here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const modal = new bootstrap.Modal(document.getElementById('detailModal'));

        function lihatDetail(data, mediaPath, canVerify) {
            $('#m_siswa').text(data.nama_siswa);
            $('#m_kelas_nis').text(data.nis + ' • ' + data.kelas);
            $('#m_kategori').text(data.nama_kategori);
            $('#m_pelanggaran').text(data.nama_pelanggaran);
            $('#m_sanksi').text(data.sanksi);
            $('#m_catatan_pelapor').text(data.catatan_pelapor || '-');

            // Handle Media Preview
            let mediaContainer = $('#m_media_container');
            if (data.tipe_media === 'foto') {
                mediaContainer.html('<img src="' + mediaPath + '" class="img-fluid rounded shadow-sm">');
            } else {
                mediaContainer.html('<video src="' + mediaPath + '" controls class="w-100 rounded shadow-sm"></video>');
            }

            // Handle Verifikasi Section
            $('#verifikasi-section').hide();
            $('#hasil-verifikasi-section').hide();

            if (canVerify) {
                $('#v_pelanggaran_id').val(data.id);
                $('#formVerifikasi')[0].reset();
                $('#verifikasi-section').show();
            } else if (data.status !== 'pending') {
                $('#hasil-verifikasi-section').show();
                $('#m_catatan_verifikator').text(data.catatan_verifikator || 'Tidak ada catatan.');
            }

            modal.show();
        }

        function submitVerifikasi(status) {
            if (!confirm('Anda yakin ingin mengubah status pelanggaran menjadi ' + status.toUpperCase() + '?')) return;

            let form = $('#formVerifikasi');
            let data = form.serialize() + '&status=' + status;

            $.post('proses_verifikasi_etilang.php', data, function (res) {
                if (res.status === 'success') {
                    alert(res.message);
                    location.reload();
                } else {
                    alert('Error: ' + res.message);
                }
            }, 'json').fail(function () {
                alert('Terjadi kesalahan pada server.');
            });
        }
    </script>
</body>

</html>