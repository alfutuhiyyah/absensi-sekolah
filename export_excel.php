<?php
include "koneksi.php";

$mode = isset($_GET['mode']) ? $_GET['mode'] : 'harian';
$tgl_harian = isset($_GET['tgl_harian']) ? $_GET['tgl_harian'] : date('Y-m-d');
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-d');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');
$kelas_filter = isset($_GET['kelas']) ? $_GET['kelas'] : '';

$filename = "Laporan_" . strtoupper($mode) . "_" . ($kelas_filter ? $kelas_filter : "Semua_Kelas") . "_" . date('Ymd') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=$filename");

$q_set = mysqli_query($conn, "SELECT * FROM pengaturan WHERE id=1");
$sett = mysqli_fetch_assoc($q_set);
$libur_pekanan = $sett['libur_pekanan'];

function hitungHariKerjaExcel($start, $end, $libur_p, $conn)
{
    $count = 0;
    $period = new DatePeriod(new DateTime($start), new DateInterval('P1D'), (new DateTime($end))->modify('+1 day'));
    $libur_manual = [];
    $q_lib = mysqli_query($conn, "SELECT tanggal FROM libur_manual WHERE tanggal BETWEEN '$start' AND '$end'");
    while ($l = mysqli_fetch_assoc($q_lib)) {
        $libur_manual[] = $l['tanggal'];
    }
    foreach ($period as $date) {
        $hari = $date->format('N');
        $tgl_str = $date->format('Y-m-d');
        $is_weekend = ($libur_p == 'minggu' && $hari == 7) || ($libur_p == 'sabtu_minggu' && ($hari == 6 || $hari == 7));
        if (!$is_weekend && !in_array($tgl_str, $libur_manual)) {
            $count++;
        }
    }
    return $count;
}

if ($mode == 'harian') {
    $sql = "SELECT s.nis, s.nama, s.kelas, a.waktu_masuk, a.waktu_pulang, a.keterangan, a.status_kehadiran
            FROM siswa s
            LEFT JOIN absensi a ON s.nis = a.nis AND DATE(a.waktu_masuk) = '$tgl_harian'
            WHERE 1=1";
} else {
    $hari_efektif = hitungHariKerjaExcel($tgl_awal, $tgl_akhir, $libur_pekanan, $conn);
    $sql = "SELECT s.nis, s.nama, s.kelas,
            COUNT(CASE WHEN a.keterangan = 'Hadir' AND a.status_kehadiran = 'Tepat Waktu' THEN 1 END) as jml_hadir,
            COUNT(CASE WHEN a.status_kehadiran = 'Terlambat' THEN 1 END) as jml_telat,
            COUNT(CASE WHEN a.keterangan = 'Izin' THEN 1 END) as jml_izin,
            COUNT(CASE WHEN a.keterangan = 'Sakit' THEN 1 END) as jml_sakit
            FROM siswa s
            LEFT JOIN absensi a ON s.nis = a.nis AND DATE(a.waktu_masuk) BETWEEN '$tgl_awal' AND '$tgl_akhir'
            WHERE 1=1";
}

if ($kelas_filter != '') {
    $sql .= " AND s.kelas = '$kelas_filter'";
}
if ($mode == 'rekap') {
    $sql .= " GROUP BY s.nis";
}
$sql .= " ORDER BY s.nama ASC";
$query = mysqli_query($conn, $sql);
?>

<table border="1">
    <tr>
        <th colspan="<?= ($mode == 'harian') ? '6' : '8' ?>" style="font-size: 16px;">LAPORAN PRESENSI
            <?= strtoupper($mode) ?>
        </th>
    </tr>
    <tr>
        <th colspan="<?= ($mode == 'harian') ? '6' : '8' ?>">
            Periode: <?= ($mode == 'harian') ? $tgl_harian : $tgl_awal . " s/d " . $tgl_akhir ?>
            <?= ($mode == 'rekap') ? " | Hari Efektif: $hari_efektif Hari" : "" ?>
        </th>
    </tr>
    <thead>
        <tr style="background-color: #f2f2f2;">
            <th>No</th>
            <th>NIS</th>
            <th>Nama Siswa</th>
            <th>Kelas</th>
            <?php if ($mode == 'harian'): ?>
                <th>Jam Masuk</th>
                <th>Jam Pulang</th>
                <th>Status</th>
            <?php else: ?>
                <th>Hadir</th>
                <th>Telat</th>
                <th>Izin</th>
                <th>Sakit</th>
                <th>Alpha</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        while ($row = mysqli_fetch_assoc($query)):
            if ($mode == 'harian'):
                $jam_m = $row['waktu_masuk'] ? date('H:i', strtotime($row['waktu_masuk'])) : '-';
                $jam_p = $row['waktu_pulang'] ? date('H:i', strtotime($row['waktu_pulang'])) : '-';
                $status = (!$row['waktu_masuk']) ? "Alpha" : (($row['status_kehadiran'] == 'Terlambat') ? 'Telat' : $row['keterangan']);
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>'<?= $row['nis'] ?></td>
                    <td><?= $row['nama'] ?></td>
                    <td><?= $row['kelas'] ?></td>
                    <td><?= $jam_m ?></td>
                    <td><?= $jam_p ?></td>
                    <td><?= strtoupper($status) ?></td>
                </tr>
            <?php else:
                $total_in = $row['jml_hadir'] + $row['jml_telat'] + $row['jml_izin'] + $row['jml_sakit'];
                $jml_alpha = max(0, $hari_efektif - $total_in);
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>'<?= $row['nis'] ?></td>
                    <td><?= $row['nama'] ?></td>
                    <td><?= $row['kelas'] ?></td>
                    <td><?= $row['jml_hadir'] ?></td>
                    <td><?= $row['jml_telat'] ?></td>
                    <td><?= $row['jml_izin'] ?></td>
                    <td><?= $row['jml_sakit'] ?></td>
                    <td style="color: red;"><?= $jml_alpha ?></td>
                </tr>
            <?php endif; endwhile; ?>
    </tbody>
</table>