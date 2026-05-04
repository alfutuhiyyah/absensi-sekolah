<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("location: login.php");
    exit;
}

$page_title = "Rekap Nilai Siswa";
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
            --success-bg: #ecfdf5;
            --success-text: #047857;
            --warning-bg: #fef3c7;
            --warning-text: #d97706;
            --danger-bg: #fef2f2;
            --danger-text: #b91c1c;
            --info-bg: #eff6ff;
            --info-text: #1d4ed8;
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

        .badge-status {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.65rem;
            font-weight: 700;
            display: inline-block;
            white-space: nowrap;
        }

        .status-success {
            background-color: var(--success-bg);
            color: var(--success-text);
        }

        .status-primary {
            background-color: var(--info-bg);
            color: var(--info-text);
        }

        .status-warning {
            background-color: var(--warning-bg);
            color: var(--warning-text);
        }

        .status-danger {
            background-color: var(--danger-bg);
            color: var(--danger-text);
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            transition: all 0.2s;
            text-decoration: none;
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
        }

        .btn-action:hover {
            background-color: #f3f4f6;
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
            <form method="GET" class="row g-2 g-md-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-4">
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
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label">Pilih Mata Pelajaran</label>
                    <select name="mapel" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Pilih Mapel --</option>
                        <?php
                        $q_m = mysqli_query($conn, "SELECT * FROM mata_pelajaran ORDER BY nama_mapel ASC");
                        while ($m = mysqli_fetch_assoc($q_m)) {
                            $sel = (isset($_GET['mapel']) && $_GET['mapel'] == $m['id']) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($m['id']) . "' $sel>" . htmlspecialchars($m['nama_mapel']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
            </form>
        </div>

        <?php if (isset($_GET['kelas']) && isset($_GET['mapel']) && !empty($_GET['kelas']) && !empty($_GET['mapel'])):
            $kelas = $_GET['kelas'];
            $mapel_id = $_GET['mapel'];

            // Get Mapel Name
            $q_mn = mysqli_query($conn, "SELECT nama_mapel FROM mata_pelajaran WHERE id = '$mapel_id'");
            $mapel_name = mysqli_fetch_assoc($q_mn)['nama_mapel'];

            $q_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE kelas = '$kelas' ORDER BY nama ASC");
            ?>
                <div class="card-modern p-0 overflow-hidden">
                    <div class="p-3 p-md-4 border-bottom bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Hasil Rekap Nilai</h6>
                            <div class="text-secondary small mt-1">
                                <?= htmlspecialchars($mapel_name) ?> • Kelas <span class="fw-medium text-dark"><?= htmlspecialchars($kelas) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th class="ps-3 ps-md-4" width="5%">No</th>
                                    <th>Nama Siswa</th>
                                    <th>NIS</th>
                                    <th class="text-center">Jumlah Tugas</th>
                                    <th class="text-center">Rata-rata Nilai</th>
                                    <th class="text-end pe-3 pe-md-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                while ($s = mysqli_fetch_assoc($q_siswa)):
                                    // Calculate average
                                    $q_nilai = mysqli_query($conn, "SELECT AVG(nilai) as rata_rata, COUNT(id) as jumlah FROM nilai_tugas WHERE siswa_id = '" . $s['id'] . "' AND mapel_id = '$mapel_id'");
                                    $d_nilai = mysqli_fetch_assoc($q_nilai);
                                    $rata = $d_nilai['rata_rata'] ? round($d_nilai['rata_rata'], 1) : 0;
                                    $jumlah = $d_nilai['jumlah'];

                                    $badge_class = 'status-danger';
                                    if ($rata >= 90)
                                        $badge_class = 'status-success';
                                    else if ($rata >= 75)
                                        $badge_class = 'status-primary';
                                    else if ($rata > 0)
                                        $badge_class = 'status-warning';
                                    ?>
                                        <tr>
                                            <td class="ps-3 ps-md-4 text-center text-secondary small">
                                                <?= $no++ ?>
                                            </td>
                                            <td class="fw-semibold text-dark">
                                                <?= htmlspecialchars($s['nama']) ?>
                                            </td>
                                            <td class="text-secondary">
                                                <?= htmlspecialchars($s['nis']) ?>
                                            </td>
                                            <td class="text-center font-monospace">
                                                <?= $jumlah ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge-status <?= $badge_class ?>">
                                                    <?= $rata ?>
                                                </span>
                                            </td>
                                            <td class="text-end pe-3 pe-md-4">
                                                <button type="button" class="btn-action" onclick="showDetail(<?= $s['id'] ?>, '<?= htmlspecialchars($s['nama']) ?>')" title="Lihat History Tugas">
                                                    <i class="bi bi-journal-text me-1"></i> Detail
                                                </button>
                                            </td>
                                        </tr>
                                <?php endwhile; ?>
                                <?php if (mysqli_num_rows($q_siswa) == 0): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-secondary">
                                                <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                                                Tidak ada data rekap nilai untuk filter yang dipilih.
                                            </td>
                                        </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
        <?php endif; ?>
    </div>

    <!-- Modal History Tugas -->
    <div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <label class="modal-title fw-bold">History Tugas: <span id="studentNameLabel"></span></label>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table-custom mb-0" id="tableHistory">
                            <thead>
                                <tr>
                                    <th class="ps-3 ps-md-4">Waktu Input</th>
                                    <th>Judul Tugas</th>
                                    <th>Semester</th>
                                    <th>Tahun Ajaran</th>
                                    <th class="text-center pe-3 pe-md-4">Nilai</th>
                                </tr>
                            </thead>
                            <tbody id="historyBody">
                                <!-- Data dimuat via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const mapelId = <?= isset($mapel_id) ? $mapel_id : 'null' ?>;

        function showDetail(siswaId, namaSiswa) {
            document.getElementById('studentNameLabel').innerText = namaSiswa;
            const historyBody = document.getElementById('historyBody');
            historyBody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...</td></tr>';
            
            const detailModal = new bootstrap.Modal(document.getElementById('modalDetail'));
            detailModal.show();

            // Fetch detail nilai via AJAX
            fetch(`api_get_history_tugas.php?siswa_id=${siswaId}&mapel_id=${mapelId}`)
                .then(response => response.json())
                .then(data => {
                    historyBody.innerHTML = '';
                    if (data.length > 0) {
                        data.forEach(item => {
                            let badgeClass = 'status-danger';
                            if (item.nilai >= 90) badgeClass = 'status-success';
                            else if (item.nilai >= 75) badgeClass = 'status-primary';
                            else if (item.nilai > 0) badgeClass = 'status-warning';

                            historyBody.innerHTML += `
                                <tr>
                                    <td class="ps-3 ps-md-4 text-secondary small">${item.created_at}</td>
                                    <td class="fw-medium text-dark">${item.judul_tugas}</td>
                                    <td>${item.semester}</td>
                                    <td class="text-secondary">${item.tahun_ajaran}</td>
                                    <td class="text-center pe-3 pe-md-4">
                                        <span class="badge-status ${badgeClass}">${item.nilai}</span>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        historyBody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-secondary">Belum ada history tugas</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching data:', error);
                    historyBody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-danger">Gagal memuat data</td></tr>';
                });
        }
    </script>
</body>

</html>