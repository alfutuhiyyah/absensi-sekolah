<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("location: login.php");
    exit;
}

$page_title = "Data Absensi Guru | " . (isset($nama_sekolah) ? $nama_sekolah : 'Sistem Absensi');
include 'includes/seo_header.php';

// Ambil Lokasi Sekolah untuk Referensi Map
$q_set = mysqli_query($conn, "SELECT latitude_sekolah, longitude_sekolah, radius_absen, nama_sekolah FROM pengaturan WHERE id=1");
$sett = mysqli_fetch_assoc($q_set);
$sekolah_lat = $sett['latitude_sekolah'];
$sekolah_long = $sett['longitude_sekolah'];
$sekolah_radius = $sett['radius_absen'];
$nama_sekolah = $sett['nama_sekolah'] ?? 'Sistem Absensi';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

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

        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 800px;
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
            text-decoration: none;
        }

        .btn-action:hover {
            background-color: #f3f4f6;
            color: var(--text-primary);
        }

        .badge-status {
            padding: 4px 10px;
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-success-soft {
            background-color: #ecfdf5;
            color: #059669;
        }

        .badge-warning-soft {
            background-color: #fffbeb;
            color: #d97706;
        }

        .badge-danger-soft {
            background-color: #fef2f2;
            color: #dc2626;
        }

        #mapModal .modal-body {
            padding: 0;
        }

        #map {
            height: 400px;
            width: 100%;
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
                width: 100%;
                margin-top: 1rem;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container-fluid py-4 px-3 px-md-4">
        <div class="card-modern">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 header-content">
                <div>
                    <h1 class="mb-0 fw-bold text-dark h5">Data Absensi Guru</h1>
                    <p class="text-secondary small mb-0">Radius Absen: <?= $sekolah_radius ?> Meter</p>
                </div>
                <form method="GET" class="d-flex gap-2 search-box">
                    <input type="date" name="tgl" class="form-control form-control-sm"
                        value="<?= $_GET['tgl'] ?? date('Y-m-d') ?>">
                    <button class="btn btn-primary-custom btn-sm"><i class="bi bi-filter"></i> Filter</button>
                    <a href="data_absen_guru.php" class="btn btn-light btn-sm border"><i
                            class="bi bi-arrow-clockwise"></i> Reset</a>
                </form>
            </div>

            <div class="border rounded-3 overflow-hidden bg-white">
                <div class="table-responsive">
                    <table class="table-custom mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Guru</th>
                                <th>Tanggal</th>
                                <th>Jam Masuk</th>
                                <th>Status Hadir</th>
                                <th>Jam Pulang</th>
                                <th class="text-center">Lokasi Masuk</th>
                                <th class="text-center pe-4">Lokasi Pulang</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $tgl = $_GET['tgl'] ?? date('Y-m-d');
                            $query = mysqli_query($conn, "SELECT a.*, u.nama_lengkap FROM absensi_guru a JOIN users u ON a.guru_id = u.id WHERE a.tanggal = '$tgl' ORDER BY a.waktu_hadir DESC");

                            if (mysqli_num_rows($query) > 0) {
                                while ($d = mysqli_fetch_assoc($query)) {
                                    ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <div>
                                                    <div class="fw-semibold text-dark"><?= $d['nama_lengkap'] ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($d['tanggal'])) ?></td>
                                        <td><?= date('H:i', strtotime($d['waktu_hadir'])) ?></td>
                                        <td>
                                            <span
                                                class="badge-status <?= $d['status_hadir'] == 'Hadir' ? 'badge-success-soft' : 'badge-warning-soft' ?>">
                                                <?= $d['status_hadir'] ?>
                                            </span>
                                        </td>
                                        <td><?= $d['waktu_pulang'] ? date('H:i', strtotime($d['waktu_pulang'])) : '-' ?></td>
                                        <td class="text-center">
                                            <?php if ($d['lat_hadir']): ?>
                                                <button
                                                    onclick="showMap(<?= $d['lat_hadir'] ?>, <?= $d['long_hadir'] ?>, 'Lokasi Masuk - <?= addslashes($d['nama_lengkap']) ?>')"
                                                    class="btn-action" title="Lihat Peta Masuk">
                                                    <i class="bi bi-geo-alt text-primary"></i>
                                                </button>
                                            <?php else:
                                                echo '-';
                                            endif; ?>
                                        </td>
                                        <td class="text-center pe-4">
                                            <?php if ($d['lat_pulang']): ?>
                                                <button
                                                    onclick="showMap(<?= $d['lat_pulang'] ?>, <?= $d['long_pulang'] ?>, 'Lokasi Pulang - <?= addslashes($d['nama_lengkap']) ?>')"
                                                    class="btn-action" title="Lihat Peta Pulang">
                                                    <i class="bi bi-geo-alt text-danger"></i>
                                                </button>
                                            <?php else:
                                                echo '-';
                                            endif; ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                echo '<tr><td colspan="7" class="text-center py-5 text-muted">Belum ada data absensi untuk tanggal ini.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Map -->
    <div class="modal fade" id="mapModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="mapTitle">Lokasi Absen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="map"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let map, marker, schoolCircle, schoolMarker;
        const sekolahLat = <?= $sekolah_lat ?? 0 ?>;
        const sekolahLong = <?= $sekolah_long ?? 0 ?>;
        const sekolahRadius = <?= $sekolah_radius ?? 100 ?>;

        function showMap(lat, lng, title) {
            document.getElementById('mapTitle').innerText = title;
            const modal = new bootstrap.Modal(document.getElementById('mapModal'));
            modal.show();

            const modalEl = document.getElementById('mapModal');
            modalEl.addEventListener('shown.bs.modal', function () {
                if (map) {
                    map.remove();
                }

                // Initialize map
                map = L.map('map').setView([lat, lng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                // Marker User
                const customIcon = L.divIcon({
                    className: 'custom-div-icon',
                    html: "<div style='background-color:#4f46e5;width:12px;height:12px;border-radius:50%;border:2px solid white;box-shadow:0 0 0 4px rgba(79, 70, 229, 0.3);'></div>",
                    iconSize: [20, 20],
                    iconAnchor: [10, 10]
                });

                marker = L.marker([lat, lng]).addTo(map)
                    .bindPopup("<b>Lokasi Guru</b><br>Hadir pada titik ini.").openPopup();

                // Marker Sekolah & Radius
                if (sekolahLat != 0 && sekolahLong != 0) {
                    schoolMarker = L.marker([sekolahLat, sekolahLong]).addTo(map)
                        .bindPopup("<b>Lokasi Sekolah</b>");

                    schoolCircle = L.circle([sekolahLat, sekolahLong], {
                        color: '#4f46e5',
                        fillColor: '#4f46e5',
                        fillOpacity: 0.1,
                        radius: sekolahRadius
                    }).addTo(map);

                    // Fit bounds to show both if user is far
                    const group = new L.featureGroup([marker, schoolMarker]);
                    map.fitBounds(group.getBounds().pad(0.1));
                }
            });
        }
    </script>
</body>

</html>