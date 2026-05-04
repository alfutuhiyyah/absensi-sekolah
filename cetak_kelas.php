<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}

$kelas = mysqli_real_escape_string($conn, $_GET['kelas']);
$query = mysqli_query($conn, "SELECT * FROM siswa WHERE kelas = '$kelas' ORDER BY nama ASC");
$set = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_sekolah FROM pengaturan WHERE id=1"));
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Kelas <?= $kelas ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --primary: #0f172a;
            --accent: #3b82f6;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
            padding: 80px 15px 20px;
            margin: 0;
        }

        .grid-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        @media (min-width: 640px) {
            .grid-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1024px) {
            .grid-container {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .card {
            width: 100%;
            height: 9.5cm;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            position: relative;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .header {
            height: 90px;
            background: var(--primary);
            color: white;
            text-align: center;
            padding: 15px 10px;
            clip-path: polygon(0 0, 100% 0, 100% 85%, 0% 100%);
        }

        .header h4 {
            margin: 0;
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .header p {
            margin: 2px 0;
            font-size: 7px;
            opacity: 0.7;
            font-weight: 600;
        }

        .photo-box {
            width: 80px;
            height: 80px;
            margin: -40px auto 10px;
            background: white;
            padding: 3px;
            border-radius: 50%;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .photo-placeholder {
            width: 100%;
            height: 100%;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #cbd5e1;
        }

        .info {
            padding: 0 15px;
            text-align: center;
            flex-grow: 1;
        }

        .nama {
            font-weight: 800;
            font-size: 13px;
            color: var(--primary);
            margin: 5px 0 2px;
            height: 32px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            text-transform: uppercase;
        }

        .nis {
            font-size: 10px;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .kelas-tag {
            background: #eff6ff;
            color: var(--accent);
            font-size: 8px;
            padding: 2px 10px;
            border-radius: 20px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .qrcode-box {
            margin: 12px auto;
            width: 90px;
            height: 90px;
            display: flex;
            justify-content: center;
        }

        .footer {
            background: #f8fafc;
            padding: 8px 0;
            font-size: 7px;
            color: #94a3b8;
            font-weight: 700;
            text-align: center;
            border-top: 1px dashed #e2e8f0;
            min-height: 20px;
        }

        .btn-print {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #0f172a;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            z-index: 1000;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        @media print {
            @page {
                size: A4;
                margin: 1cm;
            }

            body {
                background: white;
                padding: 0;
            }

            .btn-print {
                display: none;
            }

            .grid-container {
                display: grid;
                grid-template-columns: repeat(3, 1fr) !important;
                gap: 15px;
                max-width: 210mm;
            }

            .card {
                box-shadow: none;
                border: 1px solid #ddd;
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    <button class="btn-print" onclick="window.print()">
        <i class="bi bi-printer"></i> CETAK KARTU
    </button>

    <div class="grid-container">
        <?php while ($s = mysqli_fetch_assoc($query)):
            $foto_path = "img/siswa/" . $s['foto'];
            $punya_foto = (!empty($s['foto']) && file_exists($foto_path)) ? true : false;
            ?>
            <div class="card">
                <div class="header">
                    <h4>KARTU ABSENSI</h4>
                    <p><?= htmlspecialchars($set['nama_sekolah']) ?></p>
                </div>

                <div class="photo-box">
                    <?php if ($punya_foto): ?>
                        <img src="<?= $foto_path ?>?t=<?= time() ?>" alt="Foto Siswa">
                    <?php else: ?>
                        <div class="photo-placeholder">
                            <i class="bi bi-person-fill" style="font-size: 40px;"></i>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="info">
                    <div class="nama"><?= $s['nama'] ?></div>
                    <div class="nis"><?= $s['nis'] ?></div>
                    <span class="kelas-tag"><?= $s['kelas'] ?></span>

                    <div class="qrcode-box" id="qr-<?= $s['nis'] ?>"></div>
                </div>

                <div class="footer"></div>
            </div>

            <script>
                new QRCode(document.getElementById("qr-<?= $s['nis'] ?>"), {
                    text: "<?= $s['nis'] ?>",
                    width: 250,
                    height: 250,
                    colorDark: "#0f172a",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
            </script>
        <?php endwhile; ?>
    </div>

</body>

</html>