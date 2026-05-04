<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'guru') {
    header("location: login.php");
    exit;
}

$guru_id = $_SESSION['user_id'] ?? 0;
// Fetch guru ID again if needed
$username = $_SESSION['username'];
$q_user = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
$u = mysqli_fetch_assoc($q_user);
$guru_id = $u['id'];

if (isset($_POST['simpan_nilai'])) {
    $mapel_id = $_POST['mapel_id'];
    $judul_tugas = mysqli_real_escape_string($conn, $_POST['judul_tugas']);
    $semester = $_POST['semester'];
    $tahun_ajaran = $_POST['tahun_ajaran'];
    $kelas = $_POST['kelas_selected'];

    if (!empty($_POST['nilai'])) {
        foreach ($_POST['nilai'] as $siswa_id => $nilai) {
            if ($nilai !== '') { // Only insert if value is provided
                $siswa_id = (int) $siswa_id;
                $nilai = (int) $nilai;

                // Insert new grade
                $sql = "INSERT INTO nilai_tugas (siswa_id, mapel_id, judul_tugas, nilai, kelas, semester, tahun_ajaran, fs_guru_id) 
                        VALUES ('$siswa_id', '$mapel_id', '$judul_tugas', '$nilai', '$kelas', '$semester', '$tahun_ajaran', '$guru_id')";
                // Note: using guru_id local var, schema column is guru_id not fs_guru_id?
                // Schema: guru_id int DEFAULT NULL
                $sql = "INSERT INTO nilai_tugas (siswa_id, mapel_id, judul_tugas, nilai, kelas, semester, tahun_ajaran, guru_id) 
                        VALUES ('$siswa_id', '$mapel_id', '$judul_tugas', '$nilai', '$kelas', '$semester', '$tahun_ajaran', '$guru_id')";

                mysqli_query($conn, $sql);
            }
        }
        header("location: input_nilai.php?status=success&msg=Nilai+berhasil+disimpan");
        exit;
    }
}

$page_title = "Input Nilai Tugas";
include 'includes/seo_header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $page_title ?>
    </title>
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
            padding: 1.25rem;
            margin-bottom: 1rem;
        }

        .form-label {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.375rem;
        }

        .form-select,
        .form-control {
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
            width: 100%;
            font-size: 0.875rem;
            transition: background 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-primary-custom:hover {
            background-color: var(--primary-hover);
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

        @media (min-width: 768px) {
            .card-modern {
                padding: 1.5rem;
            }

            .form-label {
                font-size: 0.875rem;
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
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container py-3 py-md-5">
        <div class="card-modern">
            <h5 class="fw-bold mb-3 fs-6 text-dark d-none d-md-block">Filter Data Siswa</h5>
            <form method="GET" class="row g-2 g-md-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label">Pilih Kelas</label>
                    <select name="kelas" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Pilih Kelas --</option>
                        <?php
                        $q_k = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
                        while ($k = mysqli_fetch_assoc($q_k)) {
                            $sel = (isset($_GET['kelas']) && $_GET['kelas'] == $k['nama_kelas']) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($k['nama_kelas']) . "' $sel>" . htmlspecialchars($k['nama_kelas']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <?php if (isset($_GET['kelas']) && !empty($_GET['kelas'])): ?>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label">Mata Pelajaran</label>
                        <select name="mapel_id" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Pilih Mapel --</option>
                            <?php
                            $q_m = mysqli_query($conn, "SELECT m.* FROM mata_pelajaran m 
                                                    JOIN guru_mapel gm ON m.id = gm.mapel_id 
                                                    WHERE gm.user_id = '$guru_id' 
                                                    ORDER BY m.nama_mapel ASC");
                            while ($m = mysqli_fetch_assoc($q_m)) {
                                $sel = (isset($_GET['mapel_id']) && $_GET['mapel_id'] == $m['id']) ? 'selected' : '';
                                echo "<option value='" . htmlspecialchars($m['id']) . "' $sel>" . htmlspecialchars($m['nama_mapel']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if (isset($_GET['kelas']) && !empty($_GET['kelas']) && isset($_GET['mapel_id']) && !empty($_GET['mapel_id'])):
            $kelas = $_GET['kelas'];
            $mapel_id = $_GET['mapel_id'];
            $q_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE kelas = '$kelas' ORDER BY nama ASC");
            ?>
            <div class="card-modern p-0 overflow-hidden">
                <div class="p-3 p-md-4 border-bottom bg-white">
                    <h6 class="fw-bold mb-0 text-dark">Data Nilai Siswa</h6>
                    <div class="text-secondary small mt-1">Lengkapi form tugas dan masukkan nilai di bawah.</div>
                </div>

                <form method="POST">
                    <input type="hidden" name="kelas_selected" value="<?= htmlspecialchars($kelas) ?>">
                    <input type="hidden" name="mapel_id" value="<?= htmlspecialchars($mapel_id) ?>">

                    <div class="p-3 p-md-4 bg-white border-bottom">
                        <div class="row g-2 g-md-3">
                            <div class="col-md-4">
                                <label class="form-label">Judul Tugas</label>
                                <input type="text" name="judul_tugas" class="form-control"
                                    placeholder="Contoh: Tugas Halaman 10" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Semester</label>
                                <select name="semester" class="form-select" required>
                                    <option value="Ganjil">Ganjil</option>
                                    <option value="Genap">Genap</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tahun Ajaran</label>
                                <input type="text" name="tahun_ajaran" class="form-control"
                                    value="<?= date('Y') ?>/<?= date('Y') + 1 ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th width="5%" class="text-center ps-3 ps-md-4">No</th>
                                    <th>Nama Siswa</th>
                                    <th width="15%">NIS</th>
                                    <th width="20%" class="pe-3 pe-md-4 text-center">Nilai (0-100)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                while ($s = mysqli_fetch_assoc($q_siswa)):
                                    ?>
                                    <tr>
                                        <td class="text-center text-secondary small ps-3 ps-md-4">
                                            <?= $no++ ?>
                                        </td>
                                        <td class="fw-semibold text-dark">
                                            <?= htmlspecialchars($s['nama']) ?>
                                        </td>
                                        <td class="text-secondary">
                                            <?= htmlspecialchars($s['nis']) ?>
                                        </td>
                                        <td class="pe-3 pe-md-4 text-center">
                                            <input type="number" name="nilai[<?= $s['id'] ?>]"
                                                class="form-control text-center mx-auto" min="0" max="100" placeholder="0"
                                                style="max-width: 100px;">
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <?php if (mysqli_num_rows($q_siswa) == 0): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-secondary">
                                            <i class="bi bi-person-x fs-3 d-block mb-2 opacity-50"></i>
                                            Tidak ada data siswa untuk kelas ini.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 p-md-4 bg-light border-top text-end">
                        <button type="submit" name="simpan_nilai" class="btn-primary-custom"
                            style="width: auto; min-width: 150px;">
                            <i class="bi bi-save me-1"></i> Simpan Nilai
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const msg = urlParams.get('msg');

            if (status && msg) {
                const toastEl = document.getElementById('liveToast');
                const toastMsg = document.getElementById('toastMessage');

                toastEl.classList.add(status === 'success' ? 'bg-success' : 'bg-danger');
                toastMsg.innerText = decodeURIComponent(msg.replace(/\+/g, ' '));

                const toast = new bootstrap.Toast(toastEl);
                toast.show();
            }
        });
    </script>
</body>

</html>