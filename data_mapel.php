<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("location: dashboard.php");
    exit;
}

if (isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_mapel']);

    $cek = mysqli_query($conn, "SELECT * FROM mata_pelajaran WHERE nama_mapel = '$nama'");
    if (mysqli_num_rows($cek) > 0) {
        header("location: data_mapel.php?status=exists");
        exit;
    } else {
        mysqli_query($conn, "INSERT INTO mata_pelajaran (nama_mapel) VALUES ('$nama')");
        header("location: data_mapel.php?status=success&msg=Mapel+berhasil+ditambahkan");
        exit;
    }
}

if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM mata_pelajaran WHERE id=$id");
    header("location: data_mapel.php?status=deleted");
    exit;
}

if (isset($_POST['edit'])) {
    $id = $_POST['id'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama_mapel']);

    $cek = mysqli_query($conn, "SELECT * FROM mata_pelajaran WHERE nama_mapel = '$nama' AND id != '$id'");
    if (mysqli_num_rows($cek) > 0) {
        header("location: data_mapel.php?status=exists");
        exit;
    } else {
        mysqli_query($conn, "UPDATE mata_pelajaran SET nama_mapel='$nama' WHERE id=$id");
        header("location: data_mapel.php?status=success&msg=Mapel+berhasil+diupdate");
        exit;
    }
}

$query = mysqli_query($conn, "SELECT * FROM mata_pelajaran ORDER BY nama_mapel ASC");
$page_title = "Data Mata Pelajaran";
?>

<!DOCTYPE html>
<html lang="id">

<head>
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
            --danger-color: #ef4444;
            --success-color: #10b981;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
        }

        .page-header {
            margin-bottom: 1.5rem;
        }

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            height: 100%;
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

        .form-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-control {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.625rem 0.875rem;
            font-size: 0.875rem;
            transition: all 0.15s ease-in-out;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .btn-primary-custom {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
            font-weight: 500;
            padding: 0.625rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            width: 100%;
            transition: all 0.2s;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
            color: white;
        }

        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 400px;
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

        .table-custom td {
            padding: 0.875rem 1rem;
            vertical-align: middle;
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
        }

        .table-custom tr:last-child td {
            border-bottom: none;
        }

        .mapel-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            background-color: #eef2ff;
            color: var(--primary-color);
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .btn-icon-danger {
            color: var(--text-secondary);
            background: transparent;
            border: 1px solid var(--border-color);
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8125rem;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            cursor: pointer;
        }

        .btn-icon-danger:hover {
            color: #fff;
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .btn-icon-primary {
            color: var(--primary-color);
            background: #eef2ff;
            border: 1px solid transparent;
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8125rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .btn-icon-primary:hover {
            background-color: var(--primary-color);
            color: #fff;
        }

        @media (min-width: 768px) {
            .page-header {
                margin-bottom: 2rem;
            }

            .card-modern {
                padding: 1.5rem;
            }

            .table-custom th,
            .table-custom td {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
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

    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold fs-6">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-secondary small">
                    Apakah Anda yakin ingin menghapus mata pelajaran ini? Data terkait mungkin akan terpengaruh.
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <a id="confirmDeleteBtn" href="#" class="btn btn-danger btn-sm px-4">Hapus</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4 px-3 px-md-4">
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="card-modern">
                    <h5 class="fw-bold mb-4 fs-6 text-dark">Tambah Mapel Baru</h5>
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label">Nama Mata Pelajaran</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-muted border-end-0"
                                    style="border-color: var(--border-color);">
                                    <i class="bi bi-book"></i>
                                </span>
                                <input type="text" name="nama_mapel" class="form-control border-start-0 ps-0"
                                    placeholder="Contoh: Matematika" required autocomplete="off">
                            </div>
                        </div>
                        <button type="submit" name="tambah" class="btn btn-primary-custom">
                            <i class="bi bi-plus-lg me-2"></i>Simpan Data
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card-modern p-0 overflow-hidden">
                    <div class="p-3 p-md-4 border-bottom bg-white d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 fs-6 text-dark">Daftar Mata Pelajaran</h5>
                        <span class="badge bg-light text-secondary border border-secondary border-opacity-25 small">
                            Total: <?= mysqli_num_rows($query) ?>
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom mb-0">
                            <thead>
                                <tr>
                                    <th width="10%" class="text-center">No</th>
                                    <th>Nama Mapel</th>
                                    <th width="20%" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                if (mysqli_num_rows($query) > 0):
                                    // Reset pointer since we used num_rows
                                    mysqli_data_seek($query, 0);
                                    while ($row = mysqli_fetch_assoc($query)):
                                        ?>
                                        <tr>
                                            <td class="text-center text-secondary"><?= $no++ ?></td>
                                            <td>
                                                <form method="POST" class="d-flex gap-2 w-100" style="max-width: 300px;">
                                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" name="nama_mapel"
                                                            class="form-control form-control-sm border-0 bg-transparent px-2 fw-semibold text-dark"
                                                            value="<?= $row['nama_mapel'] ?>"
                                                            onfocus="this.classList.remove('border-0', 'bg-transparent'); this.classList.add('border', 'bg-white');"
                                                            onblur="this.classList.add('border-0', 'bg-transparent'); this.classList.remove('border', 'bg-white');">
                                                        <button type="submit" name="edit" class="btn btn-icon-primary border-0"
                                                            title="Simpan Perubahan">
                                                            <i class="bi bi-check-lg"></i>
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn-icon-danger"
                                                    onclick="showDeleteModal('data_mapel.php?hapus=<?= $row['id'] ?>')">
                                                    <i class="bi bi-trash"></i> <span class="d-none d-sm-inline">Hapus</span>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php
                                    endwhile;
                                else:
                                    ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-5">
                                            <div class="d-flex flex-column align-items-center">
                                                <div class="bg-light rounded-circle p-3 mb-3 text-secondary">
                                                    <i class="bi bi-inbox fs-3"></i>
                                                </div>
                                                <h6 class="text-dark fw-semibold mb-1">Belum ada data</h6>
                                                <p class="text-secondary small mb-0">Silakan tambahkan mata pelajaran baru.
                                                </p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let deleteModal;

        document.addEventListener('DOMContentLoaded', function () {
            deleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
            const toastEl = document.getElementById('liveToast');
            const toastInstance = new bootstrap.Toast(toastEl);
            const toastMessage = document.getElementById('toastMessage');

            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const msg = urlParams.get('msg');

            if (status === 'success') {
                toastEl.classList.add('bg-success');
                toastMessage.innerText = msg ? decodeURIComponent(msg.replace(/\+/g, ' ')) : 'Berhasil menyimpan data!';
                toastInstance.show();
            } else if (status === 'exists') {
                toastEl.classList.add('bg-danger');
                toastMessage.innerText = 'Gagal! Nama mata pelajaran sudah ada.';
                toastInstance.show();
            } else if (status === 'deleted') {
                toastEl.classList.add('bg-success'); // Changed to green for success delete
                toastMessage.innerText = msg ? decodeURIComponent(msg.replace(/\+/g, ' ')) : 'Data berhasil dihapus.';
                toastInstance.show();
            }

            // Auto focus input on click
            const inputs = document.querySelectorAll('input[name="nama_mapel"]');
            inputs.forEach(input => {
                input.addEventListener('focus', function () {
                    // select all text on focus
                    this.select();
                });
            });
        });

        function showDeleteModal(url) {
            document.getElementById('confirmDeleteBtn').setAttribute('href', url);
            deleteModal.show();
        }
    </script>
</body>

</html>