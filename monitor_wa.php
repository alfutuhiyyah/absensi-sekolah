<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("location: index.php");
    exit;
}

$query = "SELECT q.*, s.nama as nama_siswa 
          FROM wa_queue q 
          LEFT JOIN siswa s ON q.target = s.no_hp_ortu 
          ORDER BY q.created_at DESC LIMIT 100";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Monitoring Antrean WhatsApp</title>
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
            --success-bg: #ecfdf5;
            --success-text: #047857;
            --warning-bg: #fffbeb;
            --warning-text: #b45309;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-primary);
        }

        .page-header {
            margin-bottom: 1.5rem;
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        .page-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
        }

        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .table-custom {
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
        }

        .table-custom th {
            background-color: #f9fafb;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            text-align: left;
            white-space: nowrap;
        }

        .table-custom td {
            padding: 12px 16px;
            vertical-align: middle;
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .table-custom tr:last-child td {
            border-bottom: none;
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-pending {
            background-color: var(--warning-bg);
            color: var(--warning-text);
        }

        .badge-sent {
            background-color: var(--success-bg);
            color: var(--success-text);
        }

        .btn-back {
            background-color: white;
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
        }

        .btn-back:hover {
            background-color: #f3f4f6;
            border-color: #d1d5db;
        }

        .message-cell {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--text-secondary);
        }

        @media (min-width: 768px) {
            .page-header {
                margin-bottom: 2rem;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .message-cell {
                max-width: 400px;
            }

            .table-custom th,
            .table-custom td {
                padding: 16px 24px;
            }

            .badge-status {
                font-size: 0.75rem;
                padding: 4px 12px;
            }
        }

        @media (max-width: 576px) {
            .container {
                padding-left: 10px;
                padding-right: 10px;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .btn-back {
                order: -1;
            }

            .font-monospace-mobile {
                font-size: 0.75rem;
            }

            .hide-mobile {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="container py-4 py-md-5">

        <div class="page-header">
            <div>
                <h1 class="page-title">Log WhatsApp</h1>
                <p class="text-secondary small mb-0 hide-mobile">Memantau status pengiriman notifikasi otomatis.</p>
            </div>
            <a href="pengaturan.php" class="btn-back">
                <i class="bi bi-arrow-left me-2"></i>Kembali
            </a>
        </div>

        <div class="card-modern">
            <div class="table-responsive">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Penerima</th>
                            <th class="hide-mobile">Isi Pesan</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="text-secondary font-monospace font-monospace-mobile">
                                        <span class="d-md-none"><?= date('d/m H:i', strtotime($row['created_at'])) ?></span>
                                        <span
                                            class="d-none d-md-inline"><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 120px;">
                                            <?= $row['nama_siswa'] ?? 'Umum' ?>
                                        </div>
                                        <div class="small text-secondary font-monospace"><?= $row['target'] ?></div>
                                    </td>
                                    <td class="hide-mobile">
                                        <div class="message-cell" title="<?= htmlspecialchars($row['message']) ?>">
                                            <?= htmlspecialchars($row['message']) ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['status'] == 'pending'): ?>
                                            <span class="badge-status badge-pending" title="Antre">
                                                <i class="bi bi-hourglass-split me-1"></i> <span
                                                    class="d-none d-sm-inline">Antre</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-status badge-sent" title="Terkirim">
                                                <i class="bi bi-check-circle-fill me-1"></i> <span
                                                    class="d-none d-sm-inline">Terkirim</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-secondary">
                                    <i class="bi bi-inbox fs-3 d-block mb-2 opacity-25"></i>
                                    Belum ada riwayat pengiriman pesan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>