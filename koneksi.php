<?php
ob_start();

$host = "localhost";
$user = "root";
$pass = "";
$db = "absensi";

$conn = mysqli_connect($host, $user, $pass, $db);

$q_time = mysqli_query($conn, "SELECT timezone FROM pengaturan WHERE id=1");
$res_time = mysqli_fetch_assoc($q_time);
$timezone_aktif = $res_time['timezone'] ?? 'Asia/Jakarta';

date_default_timezone_set($timezone_aktif);

$now = new DateTime();
$mins = $now->getOffset() / 60;
$sgn = ($mins < 0 ? -1 : 1);
$mins = abs($mins);
$hrs = floor($mins / 60);
$mins -= $hrs * 60;
$offset = sprintf('%+d:%02d', $hrs * $sgn, $mins);
mysqli_query($conn, "SET time_zone='$offset'");

function tgl_indo($tanggal)
{
    $bulan = array(
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    );
    $timestamp = strtotime($tanggal);
    $hari_array = array(
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    );
    $hari = $hari_array[date('l', $timestamp)];
    $tgl = date('d', $timestamp);
    $bln = $bulan[(int) date('m', $timestamp)];
    $thn = date('Y', $timestamp);

    return "$hari, $tgl $bln $thn";
}
?>