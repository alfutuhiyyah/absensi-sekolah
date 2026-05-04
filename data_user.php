<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("location: dashboard.php");
    exit;
}

$daftar_kelas = [];
$q_kelas = mysqli_query($conn, "SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC");
while ($k = mysqli_fetch_assoc($q_kelas)) {
    $daftar_kelas[] = $k['nama_kelas'];
}

$daftar_mapel = [];
$q_mapel = mysqli_query($conn, "SELECT * FROM mata_pelajaran ORDER BY nama_mapel ASC");
while ($m = mysqli_fetch_assoc($q_mapel)) {
    $daftar_mapel[] = $m;
}

$mode = isset($_GET['aksi']) && $_GET['aksi'] == 'edit' && isset($_GET['id']) ? 'edit' : 'tambah';
$data_edit = null;

if ($mode == 'edit') {
    $id_edit = $_GET['id'];
    $q_edit = mysqli_query($conn, "SELECT * FROM users WHERE id = '$id_edit'");
    if (mysqli_num_rows($q_edit) > 0) {
        $data_edit = mysqli_fetch_assoc($q_edit);

        $assigned_mapel = [];
        if ($data_edit['role'] == 'guru') {
            $q_am = mysqli_query($conn, "SELECT mapel_id FROM guru_mapel WHERE user_id = '$id_edit'");
            while ($am = mysqli_fetch_assoc($q_am)) {
                $assigned_mapel[] = $am['mapel_id'];
            }
        }
    } else {
        header("location: data_user.php");
        exit;
    }
}

if (isset($_POST['simpan'])) {
    $id = isset($_POST['id_user']) ? $_POST['id_user'] : null;
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $kelas_diampu_input = $_POST['kelas_diampu'];
    $mapel_diampu_input = isset($_POST['mapel_diampu']) ? $_POST['mapel_diampu'] : [];
    $password_baru = $_POST['password'];

    $kelas_diampu_val = 'NULL';
    if ($role == 'walikelas' && !empty($kelas_diampu_input)) {
        $kelas_diampu_val = "'" . mysqli_real_escape_string($conn, $kelas_diampu_input) . "'";
    }

    if ($id) {
        $update_password = "";
        if (!empty($password_baru)) {
            $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $update_password = ", password = '$password_hash'";
        }

        $cek_username = mysqli_query($conn, "SELECT id FROM users WHERE username='$username' AND id != '$id'");
        if (mysqli_num_rows($cek_username) > 0) {
            header("location: data_user.php?status=exists");
            exit;
        } else {
            $sql = "UPDATE users SET username='$username', nama_lengkap='$nama_lengkap', role='$role', kelas_diampu=$kelas_diampu_val $update_password WHERE id = '$id'";
            if (mysqli_query($conn, $sql)) {
                // Update mapel assignments
                if ($role == 'guru') {
                    mysqli_query($conn, "DELETE FROM guru_mapel WHERE user_id = '$id'");
                    if (!empty($mapel_diampu_input)) {
                        foreach ($mapel_diampu_input as $mid) {
                            $mid = (int) $mid;
                            mysqli_query($conn, "INSERT INTO guru_mapel (user_id, mapel_id) VALUES ('$id', '$mid')");
                        }
                    }
                }
                header("location: data_user.php?status=updated");
                exit;
            }
        }
    } else {
        if (empty($password_baru)) {
            header("location: data_user.php?status=nopass");
            exit;
        }

        $cek_username = mysqli_query($conn, "SELECT id FROM users WHERE username='$username'");
        if (mysqli_num_rows($cek_username) > 0) {
            header("location: data_user.php?status=exists");
            exit;
        } else {
            $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, password, role, kelas_diampu, nama_lengkap) 
                    VALUES ('$username', '$password_hash', '$role', $kelas_diampu_val, '$nama_lengkap')";

            if (mysqli_query($conn, $sql)) {
                $new_id = mysqli_insert_id($conn);
                if ($role == 'guru' && !empty($mapel_diampu_input)) {
                    foreach ($mapel_diampu_input as $mid) {
                        $mid = (int) $mid;
                        mysqli_query($conn, "INSERT INTO guru_mapel (user_id, mapel_id) VALUES ('$new_id', '$mid')");
                    }
                }
                header("location: data_user.php?status=success");
                exit;
            }
        }
    }
}

if (isset($_GET['aksi']) && $_GET['aksi'] == 'hapus' && isset($_GET['id'])) {
    $id_hapus = $_GET['id'];
    $q_check_admin = mysqli_query($conn, "SELECT role FROM users WHERE id = '$id_hapus'");
    $r_check = mysqli_fetch_assoc($q_check_admin);

    if ($r_check['role'] == 'admin' && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE role='admin'")) == 1) {
        header("location: data_user.php?status=lastadmin");
        exit;
    } else {
        if (mysqli_query($conn, "DELETE FROM users WHERE id = '$id_hapus'")) {
            header("location: data_user.php?status=deleted");
            exit;
        }
    }
}

$query_tampil = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC, username ASC");

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna</title>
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

        .page-header {
            margin-bottom: 1.5rem;
        }

        .page-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
        }

        .page-subtitle {
            font-size: 0.8125rem;
            color: var(--text-secondary);
        }

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            padding: 1.25rem;
        }

        .form-label {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.375rem;
        }

        .form-control,
        .form-select {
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
            font-size: 0.875rem;
            width: 100%;
            transition: background 0.2s;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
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

        .badge-role {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-admin {
            background-color: #fef2f2;
            color: #b91c1c;
        }

        .badge-walikelas {
            background-color: #eff6ff;
            color: #1d4ed8;
        }

        .badge-piket {
            background-color: #fffbeb;
            color: #b45309;
        }

        .btn-action {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-action:hover {
            background-color: #f3f4f6;
            color: var(--text-primary);
        }

        .btn-action.delete:hover {
            background-color: #fef2f2;
            color: var(--danger-color);
            border-color: #fee2e2;
        }

        @media (min-width: 768px) {
            .page-header {
                margin-bottom: 2rem;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .page-subtitle {
                font-size: 0.875rem;
            }

            .card-modern {
                padding: 1.5rem;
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
        <div class="modal-dialog modal-dialog-centered modal-sm modal-md">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold fs-6">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-secondary small">
                    Apakah Anda yakin ingin menghapus user ini? Tindakan ini tidak dapat dibatalkan.
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <a id="confirmDeleteBtn" href="#" class="btn btn-danger btn-sm px-4">Hapus User</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-3 py-md-5">
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="card-modern p-0 h-100 d-flex flex-column">
                    <div class="p-3 p-md-4 border-bottom bg-white d-flex align-items-center">
                        <div class="bg-light p-2 rounded-2 me-3 text-primary">
                            <i class="bi <?= $mode == 'edit' ? 'bi-pencil-square' : 'bi-person-plus-fill' ?> fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">
                                <?= $mode == 'edit' ? 'Edit Data User' : 'Tambah User Baru' ?>
                            </h6>
                            <div class="text-secondary small mt-1">Lengkapi formulir di bawah</div>
                        </div>
                    </div>

                    <div class="p-3 p-md-4 flex-grow-1">
                        <form method="POST">
                            <?php if ($mode == 'edit'): ?>
                                <input type="hidden" name="id_user" value="<?= $data_edit['id'] ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" name="username" class="form-control" placeholder="Contoh: admin"
                                    value="<?= $data_edit ? htmlspecialchars($data_edit['username']) : '' ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" class="form-control"
                                    placeholder="Nama Guru/Staff"
                                    value="<?= $data_edit ? htmlspecialchars($data_edit['nama_lengkap']) : '' ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control"
                                    placeholder="<?= $mode == 'edit' ? 'Biarkan kosong jika tetap' : 'Min. 6 Karakter' ?>"
                                    <?= $mode == 'tambah' ? 'required' : '' ?>>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Peran (Role)</label>
                                <select id="role" name="role" class="form-select" onchange="toggleKelasDiampu()"
                                    required>
                                    <option value="" disabled selected>-- Pilih Peran --</option>
                                    <option value="admin" <?= ($data_edit && $data_edit['role'] == 'admin') ? 'selected' : '' ?>>Administrator</option>
                                    <option value="guru" <?= ($data_edit && $data_edit['role'] == 'guru') ? 'selected' : '' ?>>
                                        Guru Mata Pelajaran</option>
                                    <option value="walikelas" <?= ($data_edit && $data_edit['role'] == 'walikelas') ? 'selected' : '' ?>>Wali Kelas</option>
                                    <option value="piket" <?= ($data_edit && $data_edit['role'] == 'piket') ? 'selected' : '' ?>>Guru Piket</option>
                                </select>
                            </div>

                            <div class="mb-4 p-3 bg-light border rounded-3" id="mapel_diampu_div" style="display:none;">
                                <label class="form-label text-primary mb-2">Mata Pelajaran yang Diampu</label>
                                <div class="row g-2" style="max-height: 200px; overflow-y: auto;">
                                    <?php foreach ($daftar_mapel as $m): ?>
                                        <div class="col-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="mapel_diampu[]"
                                                    value="<?= $m['id'] ?>" id="mapel_<?= $m['id'] ?>"
                                                    <?= (isset($assigned_mapel) && in_array($m['id'], $assigned_mapel)) ? 'checked' : '' ?>>
                                                <label class="form-check-label small" for="mapel_<?= $m['id'] ?>">
                                                    <?= htmlspecialchars($m['nama_mapel']) ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="mb-4 p-3 bg-light border rounded-3" id="kelas_diampu_div" style="display:none;">
                                <label class="form-label text-primary mb-2">Kelas yang Diampu</label>
                                <select id="kelas_diampu" name="kelas_diampu" class="form-select">
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php foreach ($daftar_kelas as $k): ?>
                                        <option value="<?= $k ?>" <?= (isset($data_edit['kelas_diampu']) && $data_edit['kelas_diampu'] == $k) ? 'selected' : '' ?>>
                                            <?= $k ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <button type="submit" name="simpan" class="btn btn-primary-custom mb-2">
                                <?= $mode == 'edit' ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
                            </button>

                            <?php if ($mode == 'edit'): ?>
                                <a href="data_user.php" class="btn btn-outline-secondary w-100 mt-2"
                                    style="font-size: 0.875rem; border-radius: 8px;">Batal Edit</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card-modern p-0 overflow-hidden">
                    <div
                        class="p-3 p-md-4 border-bottom bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="fw-bold mb-0 text-dark">Daftar Pengguna</h6>
                        <span class="badge bg-light text-secondary border border-secondary border-opacity-25 small">
                            Total: <?= mysqli_num_rows($query_tampil) ?>
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th width="5%" class="text-center ps-3 ps-md-4">#</th>
                                    <th>Username</th>
                                    <th>Nama Lengkap</th>
                                    <th>Role</th>
                                    <th>Kelas</th>
                                    <th width="15%" class="text-end pe-3 pe-md-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                while ($user = mysqli_fetch_assoc($query_tampil)):
                                    $badge_class = 'badge-role bg-secondary text-white';
                                    if ($user['role'] == 'admin')
                                        $badge_class = 'badge-role badge-admin';
                                    elseif ($user['role'] == 'walikelas')
                                        $badge_class = 'badge-role badge-walikelas';
                                    elseif ($user['role'] == 'piket')
                                        $badge_class = 'badge-role badge-piket';
                                    elseif ($user['role'] == 'guru')
                                        $badge_class = 'badge-role bg-info text-white';
                                    ?>
                                    <tr>
                                        <td class="text-center text-secondary small ps-3 ps-md-4"><?= $no++ ?></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($user['username']) ?></td>
                                        <td class="text-truncate" style="max-width: 150px;">
                                            <?= !empty($user['nama_lengkap']) ? htmlspecialchars($user['nama_lengkap']) : '<span class="text-secondary small fst-italic">-</span>' ?>
                                        </td>
                                        <td><span class="<?= $badge_class ?>"><?= strtoupper($user['role']) ?></span></td>
                                        <td>
                                            <?php if ($user['kelas_diampu']): ?>
                                                <span
                                                    class="badge bg-white text-dark border fw-medium small"><?= $user['kelas_diampu'] ?></span>
                                            <?php else: ?>
                                                <span class="text-secondary small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-3 pe-md-4">
                                            <div class="d-inline-flex gap-1">
                                                <a href="data_user.php?aksi=edit&id=<?= $user['id'] ?>" class="btn-action"
                                                    title="Edit"><i class="bi bi-pencil"></i></a>
                                                <button type="button" class="btn-action delete"
                                                    onclick="showDeleteModal('data_user.php?aksi=hapus&id=<?= $user['id'] ?>')"
                                                    title="Hapus"><i class="bi bi-trash"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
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

        function toggleKelasDiampu() {
            var role = document.getElementById('role').value;
            var kelasDiv = document.getElementById('kelas_diampu_div');
            var kelasInput = document.getElementById('kelas_diampu');
            var mapelDiv = document.getElementById('mapel_diampu_div');

            if (role === 'walikelas') {
                kelasDiv.style.display = 'block';
                kelasInput.required = true;
                mapelDiv.style.display = 'none';
            } else if (role === 'guru') {
                kelasDiv.style.display = 'none';
                kelasInput.required = false;
                kelasInput.value = "";
                mapelDiv.style.display = 'block';
            } else {
                kelasDiv.style.display = 'none';
                kelasInput.required = false;
                kelasInput.value = "";
                mapelDiv.style.display = 'none';
            }
        }

        function showDeleteModal(url) {
            document.getElementById('confirmDeleteBtn').setAttribute('href', url);
            deleteModal.show();
        }

        document.addEventListener('DOMContentLoaded', function () {
            deleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
            toggleKelasDiampu();

            const toastEl = document.getElementById('liveToast');
            const toastInstance = new bootstrap.Toast(toastEl);
            const toastMessage = document.getElementById('toastMessage');
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');

            if (status) {
                if (['success', 'updated', 'deleted'].includes(status)) {
                    toastEl.classList.add('bg-success');
                    if (status === 'success') toastMessage.innerText = 'Data user berhasil ditambahkan!';
                    if (status === 'updated') toastMessage.innerText = 'Data user berhasil diperbarui!';
                    if (status === 'deleted') toastMessage.innerText = 'Data user berhasil dihapus.';
                } else {
                    toastEl.classList.add('bg-danger');
                    if (status === 'exists') toastMessage.innerText = 'Gagal! Username sudah terdaftar.';
                    if (status === 'lastadmin') toastMessage.innerText = 'Gagal! Minimal harus ada satu Admin.';
                    if (status === 'nopass') toastMessage.innerText = 'Password wajib diisi untuk user baru!';
                }
                toastInstance.show();
            }
        });
    </script>
</body>

</html>