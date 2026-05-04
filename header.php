<?php
include_once 'koneksi.php';

if (!isset($data)) {
    $query_set = mysqli_query($conn, "SELECT * FROM pengaturan WHERE id=1");
    $data = mysqli_fetch_assoc($query_set);
}

$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
?>
<style>
    :root {
        --bg-body: #f9fafb;
        --text-primary: #111827;
        --text-secondary: #6b7280;
        --border-color: #e5e7eb;
        --primary-color: #4f46e5;
        --primary-bg: #eef2ff;
    }

    body {
        font-family: 'Inter', sans-serif;
        background-color: var(--bg-body);
        padding-top: 75px;
        color: var(--text-primary);
    }

    .navbar-modern {
        background-color: #ffffff;
        border-bottom: 1px solid var(--border-color);
        padding: 0.6rem 0;
    }

    .navbar-brand {
        font-weight: 700;
        color: var(--text-primary) !important;
        font-size: 1rem;
    }

    .nav-link {
        font-weight: 500;
        color: var(--text-secondary) !important;
        padding: 0.5rem 0.8rem !important;
        border-radius: 8px;
        transition: all 0.2s;
        font-size: 0.9rem;
    }

    .nav-link:hover,
    .dropdown-item:hover {
        color: var(--primary-color) !important;
        background-color: var(--primary-bg);
    }

    .nav-link.active {
        color: var(--primary-color) !important;
        background-color: var(--primary-bg);
        font-weight: 600;
    }

    .dropdown-menu {
        border-radius: 12px;
        border: 1px solid var(--border-color);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        padding: 0.5rem;
        min-width: 200px;
    }

    .dropdown-item {
        border-radius: 6px;
        padding: 0.6rem 1rem;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .btn-logout-nav {
        color: #ef4444 !important;
        font-weight: 600;
    }

    @media (max-width: 991.98px) {
        .navbar-collapse {
            background: #ffffff;
            padding: 1rem;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            margin-top: 0.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .dropdown-menu {
            border: none;
            box-shadow: none;
            padding-left: 1rem;
        }
    }
</style>

<header class="fixed-top">
    <nav class="navbar navbar-expand-lg navbar-modern">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="dashboard.php">
                <img src="img/<?= $data['logo_sekolah']; ?>" width="30" height="30" style="object-fit: contain;">
                <span><?= $data['nama_sekolah']; ?></span>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarNav">
                <i class="bi bi-list fs-2"></i>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                    <li class="nav-item">
                        <a class="nav-link <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>"
                            href="dashboard.php">Dashboard</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?= ($current_page == 'data_siswa.php') ? 'active' : ''; ?>"
                            href="data_siswa.php">Data Siswa</a>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= (in_array($current_page, ['e_tilang.php', 'e_tilang_data.php'])) ? 'active' : ''; ?>"
                            href="#" role="button" data-bs-toggle="dropdown">
                            e-TILANG
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="e_tilang.php">Input Pelanggaran</a></li>
                            <li><a class="dropdown-item" href="e_tilang_data.php">Data Pelanggaran</a></li>
                        </ul>
                    </li>

                    <?php if ($role == 'guru'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= ($current_page == 'absen_guru.php') ? 'active' : ''; ?>"
                                href="absen_guru.php">Absensi</a>
                        </li>
                    <?php endif; ?>

                    <?php if ($role == 'admin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                Manajemen
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="data_absen_guru.php">Monitoring Absen Guru</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item" href="data_mapel.php">Mata Pelajaran</a></li>
                                <li><a class="dropdown-item" href="rekap_nilai.php">Rekap Nilai Siswa</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item ms-lg-2">
                        <a class="nav-link btn-logout-nav" href="#" data-bs-toggle="modal"
                            data-bs-target="#logoutModal">
                            <i class="bi bi-box-arrow-right me-1"></i> Keluar
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<div class="modal fade logout-modal" id="logoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 p-3">
            <div class="modal-body text-center">
                <div class="modal-icon-bg"
                    style="width:48px; height:48px; background:#fef2f2; color:#ef4444; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 1rem;">
                    <i class="bi bi-box-arrow-right fs-4"></i>
                </div>
                <h6 class="fw-bold">Yakin ingin keluar?</h6>
                <div class="d-flex gap-2 mt-4">
                    <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">Batal</button>
                    <a href="logout.php" class="btn btn-danger flex-fill">Keluar</a>
                </div>
            </div>
        </div>
    </div>
</div>