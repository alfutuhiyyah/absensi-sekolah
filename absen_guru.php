<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'guru') {
    header("location: login.php");
    exit;
}

$page_title = "Absensi Guru | GPS";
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
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f9fafb;
        }

        #map {
            height: 300px;
            width: 100%;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .card-modern {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .btn-absen {
            width: 100%;
            padding: 15px;
            font-weight: bold;
            border-radius: 12px;
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card card-modern p-4 bg-white">
                    <h4 class="fw-bold text-center mb-3">Absensi Guru</h4>
                    <div id="map"></div>
                    <div id="status-location" class="alert alert-secondary small text-center">Menunggu lokasi...</div>

                    <div class="row g-2">
                        <div class="col-6">
                            <button onclick="kirimAbsen('masuk')" id="btn-masuk" class="btn btn-primary btn-absen"
                                disabled>
                                <i class="bi bi-box-arrow-in-right me-1"></i> Absen Masuk
                            </button>
                        </div>
                        <div class="col-6">
                            <button onclick="kirimAbsen('pulang')" id="btn-pulang" class="btn btn-danger btn-absen"
                                disabled>
                                <i class="bi bi-box-arrow-left me-1"></i> Absen Pulang
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="toastAbsen" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive"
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
        let map, marker, circle;
        let currentLat, currentLng;
        const sekolahLat = <?= $data['latitude_sekolah'] ?? 0 ?>;
        const sekolahLng = <?= $data['longitude_sekolah'] ?? 0 ?>;
        const sekolahRadius = <?= $data['radius_absen'] ?? 100 ?>;

        function initMap() {
            if (sekolahLat == 0 || sekolahLng == 0) {
                document.getElementById('status-location').className = 'alert alert-danger text-center';
                document.getElementById('status-location').innerHTML = 'Lokasi sekolah belum diatur oleh Admin!';
                return;
            }

            map = L.map('map').setView([sekolahLat, sekolahLng], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

            circle = L.circle([sekolahLat, sekolahLng], {
                color: 'red',
                fillColor: '#f03',
                fillOpacity: 0.2,
                radius: sekolahRadius
            }).addTo(map);

            L.marker([sekolahLat, sekolahLng]).addTo(map).bindPopup("Lokasi Sekolah").openPopup();

            getLocation();
        }

        function getLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.watchPosition(showPosition, showError, { enableHighAccuracy: true });
            } else {
                alert("Geolocation is not supported by this browser.");
            }
        }

        function showPosition(position) {
            currentLat = position.coords.latitude;
            currentLng = position.coords.longitude;

            if (marker) map.removeLayer(marker);
            marker = L.marker([currentLat, currentLng]).addTo(map).bindPopup("Lokasi Anda").openPopup();

            const distance = getDistanceFromLatLonInKm(sekolahLat, sekolahLng, currentLat, currentLng) * 1000;

            const statusEl = document.getElementById('status-location');
            const btnMasuk = document.getElementById('btn-masuk');
            const btnPulang = document.getElementById('btn-pulang');

            if (distance <= sekolahRadius) {
                statusEl.className = 'alert alert-success text-center small';
                statusEl.innerHTML = `<i class="bi bi-geo-alt-fill"></i> Anda berada di dalam radius (${Math.round(distance)}m)`;
                btnMasuk.disabled = false;
                btnPulang.disabled = false;
            } else {
                statusEl.className = 'alert alert-warning text-center small';
                statusEl.innerHTML = `<i class="bi bi-exclamation-triangle-fill"></i> Anda berada di luar jangkauan (${Math.round(distance)}m)`;
                btnMasuk.disabled = true;
                btnPulang.disabled = true;
            }
        }

        function getDistanceFromLatLonInKm(lat1, lon1, lat2, lon2) {
            var R = 6371; // Radius of the earth in km
            var dLat = deg2rad(lat2 - lat1);  // deg2rad below
            var dLon = deg2rad(lon2 - lon1);
            var a =
                Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
            var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            var d = R * c; // Distance in km
            return d;
        }

        function deg2rad(deg) {
            return deg * (Math.PI / 180)
        }

        function showError(error) {
            const statusEl = document.getElementById('status-location');
            statusEl.className = 'alert alert-danger text-center';
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    statusEl.innerHTML = "Izin lokasi ditolak via browser."
                    break;
                case error.POSITION_UNAVAILABLE:
                    statusEl.innerHTML = "Informasi lokasi tidak tersedia."
                    break;
                case error.TIMEOUT:
                    statusEl.innerHTML = "Waktu permintaan lokasi habis."
                    break;
                case error.UNKNOWN_ERROR:
                    statusEl.innerHTML = "Terjadi kesalahan yang tidak diketahui."
                    break;
            }
        }

        function kirimAbsen(tipe) {
            if (!currentLat || !currentLng) {
                alert("Lokasi belum ditemukan!");
                return;
            }

            const btn = document.getElementById(tipe == 'masuk' ? 'btn-masuk' : 'btn-pulang');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Loading...';
            btn.disabled = true;

            const formData = new FormData();
            formData.append('latitude', currentLat);
            formData.append('longitude', currentLng);
            formData.append('tipe', tipe);

            fetch('api_absen_guru.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    const toastEl = document.getElementById('toastAbsen');
                    const toastMsg = document.getElementById('toastMessage');

                    toastEl.classList.remove('bg-success', 'bg-danger', 'bg-warning');
                    if (data.status == 'success') toastEl.classList.add('bg-success');
                    else if (data.status == 'warning') toastEl.classList.add('bg-warning');
                    else toastEl.classList.add('bg-danger');

                    toastMsg.innerText = data.message;
                    const toast = new bootstrap.Toast(toastEl);
                    toast.show();

                    btn.innerHTML = originalText;
                    btn.disabled = false;
                })
                .catch(error => {
                    console.error('Error:', error);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    alert('Terjadi kesalahan koneksi!');
                });
        }

        document.addEventListener('DOMContentLoaded', initMap);
    </script>
</body>

</html>