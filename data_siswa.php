<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}
$role = $_SESSION['role'];
$kelas_diampu = isset($_SESSION['kelas_diampu']) ? $_SESSION['kelas_diampu'] : '';

if (isset($_GET['hapus_id'])) {
    $id = $_GET['hapus_id'];
    $q_foto = mysqli_query($conn, "SELECT foto FROM siswa WHERE id='$id'");
    $d_foto = mysqli_fetch_assoc($q_foto);
    if ($d_foto['foto'] != "" && file_exists("img/siswa/" . $d_foto['foto'])) {
        unlink("img/siswa/" . $d_foto['foto']);
    }
    mysqli_query($conn, "DELETE FROM siswa WHERE id='$id'");
    header("location: data_siswa.php?status=deleted");
    exit;
}

$query_set = mysqli_query($conn, "SELECT nama_sekolah FROM pengaturan WHERE id=1");
$set_sch = mysqli_fetch_assoc($query_set);
$nama_sekolah = $set_sch['nama_sekolah'] ?? 'Sistem Absensi';

$limit = 25;
$halaman = isset($_GET['p']) ? (int) $_GET['p'] : 1;
$offset = ($halaman - 1) * $limit;

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'nama';
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';
$next_order = ($order == 'ASC') ? 'DESC' : 'ASC';

$keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$where = ($role == 'walikelas') ? "WHERE kelas = '$kelas_diampu'" : "WHERE 1=1";
if (!empty($keyword))
    $where .= " AND (nama LIKE '%$keyword%' OR nis LIKE '%$keyword%')";

$total_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa $where"))['total'];
$total_halaman = ceil($total_data / $limit);
$query = mysqli_query($conn, "SELECT * FROM siswa $where ORDER BY $sort $order LIMIT $offset, $limit");


?>
<!DOCTYPE html>
<html lang="id">

<head>

    <head>
        <?php $page_title = "Data Siswa | " . htmlspecialchars($nama_sekolah); ?>
        <?php include 'includes/seo_header.php'; ?>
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
                --danger-color: #ef4444;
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
                padding: 1.25rem;
                margin-bottom: 1.5rem;
            }

            .card-title-modern {
                font-size: 1rem;
                font-weight: 700;
                color: var(--text-primary);
                margin-bottom: 1.25rem;
                display: flex;
                align-items: center;
                gap: 0.5rem;
            }

            .form-control,
            .form-select {
                border-radius: 8px;
                border: 1px solid var(--border-color);
                padding: 0.625rem 0.875rem;
                font-size: 0.875rem;
                transition: all 0.2s;
            }

            .form-control:focus,
            .form-select:focus {
                border-color: var(--primary-color);
                box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            }

            .btn-primary-custom {
                background-color: var(--primary-color);
                border: none;
                color: white;
                font-weight: 500;
                border-radius: 8px;
                padding: 0.625rem 1rem;
                transition: background 0.2s;
            }

            .btn-primary-custom:hover {
                background-color: var(--primary-hover);
                color: #fff;
            }

            .avatar-upload {
                position: relative;
                width: 100px;
                height: 100px;
                margin: 0 auto 1.5rem;
            }

            .avatar-preview {
                width: 100px;
                height: 100px;
                border-radius: 50%;
                border: 2px dashed var(--border-color);
                background: #f3f4f6;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
            }

            .avatar-preview img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .avatar-label {
                display: block;
                text-align: center;
                font-size: 0.75rem;
                color: var(--primary-color);
                cursor: pointer;
                margin-top: 0.5rem;
                font-weight: 600;
            }

            .table-custom {
                width: 100%;
                border-collapse: separate;
                border-spacing: 0;
                min-width: 600px;
            }

            .table-custom th {
                background-color: #f9fafb;
                font-weight: 600;
                color: var(--text-secondary);
                font-size: 0.75rem;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                padding: 0.75rem 1rem;
                border-bottom: 1px solid var(--border-color);
            }

            .table-custom th a {
                text-decoration: none;
                color: inherit;
                display: flex;
                align-items: center;
                gap: 4px;
            }

            .table-custom td {
                padding: 1rem;
                vertical-align: middle;
                border-bottom: 1px solid var(--border-color);
                font-size: 0.875rem;
            }

            .table-custom tr:last-child td {
                border-bottom: none;
            }

            .avatar-sm {
                width: 36px;
                height: 36px;
                border-radius: 50%;
                object-fit: cover;
                background-color: #f3f4f6;
                border: 1px solid var(--border-color);
                flex-shrink: 0;
            }

            .badge-class {
                background-color: #eef2ff;
                color: var(--primary-color);
                padding: 4px 10px;
                border-radius: 99px;
                font-size: 0.75rem;
                font-weight: 600;
                white-space: nowrap;
            }

            .btn-action {
                width: 32px;
                height: 32px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 6px;
                color: var(--text-secondary);
                background: transparent;
                border: 1px solid var(--border-color);
                transition: all 0.2s;
                cursor: pointer;
            }

            .btn-action:hover {
                background-color: #f3f4f6;
                color: var(--text-primary);
            }

            .btn-action.delete:hover {
                background-color: #fef2f2;
                color: var(--danger-color);
                border-color: #fecaca;
            }

            .pagination .page-link {
                border-color: var(--border-color);
                color: var(--text-secondary);
                font-size: 0.875rem;
                margin: 0 2px;
                border-radius: 6px;
            }

            .pagination .page-item.active .page-link {
                background-color: var(--primary-color);
                border-color: var(--primary-color);
                color: white;
            }

            @media (max-width: 991.98px) {
                .container-fluid {
                    padding-left: 1rem !important;
                    padding-right: 1rem !important;
                }
            }

            @media (max-width: 575.98px) {
                .card-modern {
                    padding: 1rem;
                }

                .header-content {
                    flex-direction: column;
                    align-items: flex-start !important;
                }

                .search-box {
                    max-width: 100% !important;
                    width: 100%;
                    margin-top: 1rem;
                }
            }
        </style>
    </head>

<body>
    <?php include 'header.php'; ?>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
        <div id="liveToast" class="toast align-items-center text-white bg-success border-0" role="alert"
            aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">Data siswa berhasil diperbarui.</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                    aria-label="Close"></button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-secondary">
                    Apakah Anda yakin ingin menghapus data siswa ini?
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <a id="confirmDeleteBtn" href="#" class="btn btn-danger btn-sm px-3">Hapus</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4 px-3 px-md-4">
        <div class="row g-3 g-md-4">
            <div class="col-lg-4 order-2 order-lg-1">
                <div class="card-modern">
                    <h6 class="card-title-modern"><i class="bi bi-person-plus-fill text-primary"></i> Tambah Data Siswa
                    </h6>
                    <form method="POST" enctype="multipart/form-data" action="proses_tambah_siswa.php">
                        <div class="avatar-upload mb-5">
                            <div class="avatar-preview">
                                <img id="img-preview" src="" style="display:none;" alt="Preview Foto">
                                <i id="icon-placeholder" class="bi bi-camera-fill text-secondary fs-4"></i>
                            </div>
                            <label for="foto-input" class="avatar-label">Upload Foto</label>
                            <input type="file" name="foto" id="foto-input" class="d-none" accept="image/*"
                                onchange="previewImage(event)">
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-bold text-secondary">NIS/NIP</label>
                                <input type="text" name="nis" class="form-control" placeholder="NIS/NIP" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-secondary">ID RFID</label>
                                <input type="text" name="rfid_uid" class="form-control" placeholder="ID RFID" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" placeholder="Nama Lengkap" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Kelas / Jabatan</label>
                            <select name="kelas" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <?php
                                $q_k = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
                                while ($k = mysqli_fetch_assoc($q_k))
                                    echo "<option value='" . $k['nama_kelas'] . "'>" . $k['nama_kelas'] . "</option>";
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">WhatsApp Orang Tua</label>
                            <input type="text" name="hp" class="form-control" placeholder="Contoh: 6281234..." required>
                        </div>

                        <div class="row g-2 mb-4">
                            <div class="col-6">
                                <label class="form-label small fw-bold text-secondary">ID Telegram</label>
                                <input type="text" name="telegram_id" class="form-control" placeholder="ID">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-secondary">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="Email">
                            </div>
                        </div>

                        <button type="submit" name="tambah" class="btn btn-primary-custom w-100">Simpan Data</button>
                    </form>
                </div>

                <div class="card-modern">
                    <h6 class="card-title-modern text-success"><i class="bi bi-file-earmark-spreadsheet"></i> Import &
                        Cetak</h6>
                    <div class="d-grid gap-2">
                        <a href="import_siswa.php" class="btn btn-outline-success btn-sm fw-medium">
                            <i class="bi bi-upload me-2"></i>Import dari Excel
                        </a>
                        <form action="cetak_kelas.php" method="GET" target="_blank" class="d-flex gap-2">
                            <select name="kelas" class="form-select form-select-sm" required>
                                <option value="">- Pilih Kelas -</option>
                                <?php
                                $q_k2 = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
                                while ($k2 = mysqli_fetch_assoc($q_k2))
                                    echo "<option value='" . $k2['nama_kelas'] . "'>" . $k2['nama_kelas'] . "</option>";
                                ?>
                            </select>
                            <button type="submit" class="btn btn-secondary btn-sm"><i
                                    class="bi bi-printer"></i></button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8 order-1 order-lg-2">
                <div class="card-modern p-0 overflow-hidden">
                    <div
                        class="p-3 p-md-4 border-bottom bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 header-content">
                        <div>
                            <h1 class="mb-0 fw-bold text-dark h5">Data Siswa</h1>
                            <p class="text-secondary small mb-0">Total <?= $total_data ?> siswa</p>
                        </div>
                        <form method="GET" class="d-flex gap-2 search-box" style="max-width: 250px;">
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari..."
                                value="<?= htmlspecialchars($keyword) ?>">
                            <button class="btn btn-primary-custom btn-sm"><i class="bi bi-search"></i></button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th class="ps-4">Siswa</th>
                                    <th><a href="?sort=kelas&order=<?= $next_order ?>&q=<?= $keyword ?>">Kelas <i
                                                class="bi bi-arrow-down-up small text-muted"></i></a></th>
                                    <th class="d-none d-md-table-cell">Kontak Orang Tua</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($query)): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-2 gap-md-3">
                                                <?php
                                                $foto_path = "img/siswa/" . $row['foto'];
                                                $img_src = (!empty($row['foto']) && file_exists($foto_path)) ? $foto_path : "";
                                                ?>
                                                <?php if ($img_src): ?>
                                                    <img src="<?= $img_src ?>" class="avatar-sm" alt="Foto Siswa">
                                                <?php else: ?>
                                                    <div
                                                        class="avatar-sm d-flex align-items-center justify-content-center text-secondary bg-light border">
                                                        <i class="bi bi-person-fill"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="text-truncate" style="max-width: 150px;">
                                                    <div class="fw-semibold text-dark text-truncate"><?= $row['nama'] ?>
                                                    </div>
                                                    <div class="small text-secondary"><?= $row['nis'] ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge-class"><?= $row['kelas'] ?></span></td>
                                        <td class="d-none d-md-table-cell">
                                            <div class="small text-dark"><i
                                                    class="bi bi-whatsapp text-success me-1"></i><?= $row['no_hp_ortu'] ?>
                                            </div>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="d-inline-flex gap-1">
                                                <a href="daftar_wajah.php?id=<?= $row['id'] ?>" class="btn-action"
                                                    title="Wajah"><i class="bi bi-qr-code-scan text-primary"></i></a>
                                                <div class="dropdown d-inline-block">
                                                    <button class="btn-action" data-bs-toggle="dropdown"><i
                                                            class="bi bi-printer text-secondary"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                                                        <li><a class="dropdown-item py-2"
                                                                href="cetak_kartu.php?id=<?= $row['id'] ?>&tipe=siswa"
                                                                target="_blank"><i class="bi bi-person me-2"></i>Kartu
                                                                Siswa</a></li>
                                                        <li><a class="dropdown-item py-2"
                                                                href="cetak_kartu.php?id=<?= $row['id'] ?>&tipe=guru"
                                                                target="_blank"><i class="bi bi-person-badge me-2"></i>Kartu
                                                                Guru</a></li>
                                                    </ul>
                                                </div>
                                                <a href="edit_siswa.php?id=<?= $row['id'] ?>" class="btn-action"
                                                    title="Edit"><i class="bi bi-pencil-square text-warning"></i></a>
                                                <button type="button" class="btn-action delete"
                                                    onclick="showDeleteModal('data_siswa.php?hapus_id=<?= $row['id'] ?>')"
                                                    title="Hapus"><i class="bi bi-trash"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($total_halaman > 1): ?>
                        <div class="p-3 border-top bg-light">
                            <nav>
                                <ul class="pagination pagination-sm justify-content-center mb-0">
                                    <li class="page-item <?= ($halaman <= 1) ? 'disabled' : '' ?>">
                                        <a class="page-link"
                                            href="?p=<?= $halaman - 1 ?>&q=<?= $keyword ?>&sort=<?= $sort ?>&order=<?= $order ?>">&laquo;</a>
                                    </li>
                                    <?php for ($i = 1; $i <= $total_halaman; $i++): ?>
                                        <li class="page-item <?= ($halaman == $i) ? 'active' : '' ?>">
                                            <a class="page-link"
                                                href="?p=<?= $i ?>&q=<?= $keyword ?>&sort=<?= $sort ?>&order=<?= $order ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?= ($halaman >= $total_halaman) ? 'disabled' : '' ?>">
                                        <a class="page-link"
                                            href="?p=<?= $halaman + 1 ?>&q=<?= $keyword ?>&sort=<?= $sort ?>&order=<?= $order ?>">&raquo;</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let deleteModal;
        let toastInstance;

        document.addEventListener('DOMContentLoaded', function () {
            deleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
            const toastEl = document.getElementById('liveToast');
            toastInstance = new bootstrap.Toast(toastEl);

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('status') === 'deleted') {
                toastEl.querySelector('.toast-body').innerText = 'Data siswa berhasil dihapus.';
                toastInstance.show();
            } else if (urlParams.get('status') === 'success') {
                toastInstance.show();
            }
        });

        function showDeleteModal(deleteUrl) {
            document.getElementById('confirmDeleteBtn').setAttribute('href', deleteUrl);
            if (deleteModal) deleteModal.show();
        }

        function previewImage(event) {
            const reader = new FileReader();
            const output = document.getElementById('img-preview');
            const icon = document.getElementById('icon-placeholder');
            reader.onload = function () {
                output.src = reader.result;
                output.style.display = 'block';
                if (icon) icon.style.display = 'none';
            };
            reader.readAsDataURL(event.target.files[0]);
        }
    </script>
</body>

</html>