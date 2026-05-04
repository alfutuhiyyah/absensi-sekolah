<?php
session_start();
include 'koneksi.php';

$page_title = "Cek Nilai Siswa";
include 'includes/seo_header.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; min-height: 100vh; display: flex; flex-direction: column; }
        .hero-section { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: white; padding: 3rem 0; margin-bottom: -3rem; }
        .card-modern { border: none; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); overflow: hidden; }
        .btn-search { border-radius: 0 8px 8px 0; font-weight: 600; }
        .score-circle { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="hero-section text-center">
        <div class="container">
            <h1 class="fw-bold mb-2">Portal Nilai Siswa</h1>
            <p class="opacity-75">Cek hasil belajar dan nilai tugas Anda di sini</p>
        </div>
    </div>

    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card card-modern bg-white p-4 mb-4">
                    <form method="GET" class="mb-0">
                        <label class="form-label fw-bold text-secondary small text-uppercase">Masukkan Nomor Induk Siswa (NIS)</label>
                        <div class="input-group input-group-lg">
                            <input type="text" name="nis" class="form-control fs-6" placeholder="Contoh: 12345678" value="<?= $_GET['nis'] ?? '' ?>" required>
                            <button type="submit" class="btn btn-primary btn-search px-4">Cek Nilai</button>
                        </div>
                    </form>
                </div>

                <?php if (isset($_GET['nis']) && !empty($_GET['nis'])): 
                    $nis = mysqli_real_escape_string($conn, $_GET['nis']);
                    $q_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE nis = '$nis'");
                    $s = mysqli_fetch_assoc($q_siswa);
                ?>

                    <?php if ($s): ?>
                        <div class="card card-modern bg-white p-0">
                            <div class="p-4 border-bottom bg-light">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-white p-1 rounded-circle border">
                                        <img src="img/siswa/<?= !empty($s['foto']) ? $s['foto'] : 'default.jpg' ?>" width="60" height="60" class="rounded-circle object-fit-cover">
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-1 text-dark"><?= $s['nama'] ?></h5>
                                        <div class="text-secondary small"><?= $s['nis'] ?> &bull; <?= $s['kelas'] ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="bg-light">
                                            <tr>
                                                <th class="ps-4 py-3 text-secondary small text-uppercase">Mata Pelajaran</th>
                                                <th class="text-center text-secondary small text-uppercase">Jml Tugas</th>
                                                <th class="text-center text-secondary small text-uppercase pe-4">Rata-rata</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $q_mapel = mysqli_query($conn, "SELECT * FROM mata_pelajaran ORDER BY nama_mapel ASC");
                                            while ($m = mysqli_fetch_assoc($q_mapel)):
                                                // Calculate average
                                                $q_nilai = mysqli_query($conn, "SELECT AVG(nilai) as rata_rata, COUNT(id) as jumlah FROM nilai_tugas WHERE siswa_id = '".$s['id']."' AND mapel_id = '".$m['id']."'");
                                                $d_nilai = mysqli_fetch_assoc($q_nilai);
                                                
                                                if ($d_nilai['jumlah'] > 0):
                                                    $rata = round($d_nilai['rata_rata'], 1);
                                                    $color = 'bg-light text-dark';
                                                    if($rata >= 90) $color = 'bg-success text-white';
                                                    else if($rata >= 75) $color = 'bg-primary text-white';
                                                    else $color = 'bg-warning text-dark';
                                            ?>
                                            <tr>
                                                <td class="ps-4 fw-medium text-dark"><?= $m['nama_mapel'] ?></td>
                                                <td class="text-center text-secondary"><?= $d_nilai['jumlah'] ?></td>
                                                <td class="text-center pe-4">
                                                    <div class="score-circle <?= $color ?> mx-auto shadow-sm">
                                                        <?= $rata ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endif; endwhile; ?>
                                            
                                            <?php if(mysqli_num_rows($q_mapel) == 0): ?>
                                                <tr><td colspan="3" class="text-center py-4 text-muted">Belum ada data mata pelajaran.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                             <div class="p-3 bg-light text-center border-top">
                                <a href="index.php" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Utama</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger text-center shadow-sm border-0" role="alert">
                            <i class="bi bi-x-circle-fill me-2 fs-5 align-middle"></i> 
                            Data siswa dengan NIS <b><?= htmlspecialchars($nis) ?></b> tidak ditemukan.
                        </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
