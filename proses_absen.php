<?php
include 'koneksi.php';

$q_setting = mysqli_query($conn, "SELECT * FROM pengaturan WHERE id=1");
$pengaturan = mysqli_fetch_assoc($q_setting);

date_default_timezone_set($pengaturan['timezone']);

if (isset($_POST['nis'])) {
    $nis_input = mysqli_real_escape_string($conn, $_POST['nis']);
    $tgl_hari_ini = date('Y-m-d');
    $jam_sekarang = date('H:i:s');

    $query_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE nis = '$nis_input' OR rfid_uid = '$nis_input'");

    if (mysqli_num_rows($query_siswa) > 0) {
        $siswa = mysqli_fetch_assoc($query_siswa);
        $nis = $siswa['nis'];
        $nama = $siswa['nama'];
        $hp = $siswa['no_hp_ortu'];
        $foto = $siswa['foto'];
        $kelas = $siswa['kelas'];

        $cek_absen = mysqli_query($conn, "SELECT * FROM absensi WHERE nis = '$nis' AND DATE(waktu_masuk) = '$tgl_hari_ini'");
        $data_absen = mysqli_fetch_assoc($cek_absen);

        function buatPesan($template, $nama, $jam, $status_telat)
        {
            $p = str_replace("[nama]", $nama, $template);
            $p = str_replace("[jam]", $jam, $p);
            $txt_telat = ($status_telat == 'Terlambat') ? ' (Terlambat)' : '';
            $p = str_replace("[telat]", $txt_telat, $p);
            return $p;
        }

        if (!$data_absen) {
            $status = ($jam_sekarang > $pengaturan['jam_masuk']) ? 'Terlambat' : 'Tepat Waktu';
            $insert = mysqli_query($conn, "INSERT INTO absensi (nis, waktu_masuk, status_kehadiran) VALUES ('$nis', NOW(), '$status')");

            if ($insert) {
                $pesan = buatPesan($pengaturan['pesan_masuk'], $nama, date('H:i'), $status);
                proses_kirim_wa($hp, $pesan, $pengaturan, $nis);

                echo json_encode(["status" => "success", "nama" => $nama, "kelas" => $kelas, "foto" => $foto, "pesan" => "Absensi Berhasil!"]);
            }
        } else {
            // Sudah ada data absen masuk (pagi)

            // Cek apakah scanner di jam istirahat 1
            $start_ist1 = $pengaturan['jam_ist1_mulai'];
            $end_ist1 = $pengaturan['jam_ist1_selesai'];
            // Tambahkan buffer 30 menit setelah selesai istirahat untuk toleransi keterlambatan
            $end_ist1_buffer = date('H:i:s', strtotime($end_ist1 . ' +30 minutes'));

            if ($jam_sekarang >= $start_ist1 && $jam_sekarang <= $end_ist1_buffer) {
                if ($data_absen['waktu_ist1'] == NULL) {
                    $status_ist1 = ($jam_sekarang > $end_ist1) ? 'Terlambat' : 'Tepat Waktu';
                    mysqli_query($conn, "UPDATE absensi SET waktu_ist1 = NOW(), status_ist1 = '$status_ist1' WHERE id = '" . $data_absen['id'] . "'");

                    $msg_status = "Masuk Istirahat 1 ($status_ist1)";
                    echo json_encode(["status" => "success", "nama" => $nama, "kelas" => $kelas, "foto" => $foto, "pesan" => $msg_status]);
                } else {
                    echo json_encode(["status" => "warning", "nama" => $nama, "kelas" => $kelas, "foto" => $foto, "pesan" => "Sudah Absen Istirahat 1!"]);
                }
                exit;
            }

            // Cek apakah scanner di jam istirahat 2
            $start_ist2 = $pengaturan['jam_ist2_mulai'];
            $end_ist2 = $pengaturan['jam_ist2_selesai'];
            $end_ist2_buffer = date('H:i:s', strtotime($end_ist2 . ' +30 minutes'));

            if ($jam_sekarang >= $start_ist2 && $jam_sekarang <= $end_ist2_buffer) {
                if ($data_absen['waktu_ist2'] == NULL) {
                    $status_ist2 = ($jam_sekarang > $end_ist2) ? 'Terlambat' : 'Tepat Waktu';
                    mysqli_query($conn, "UPDATE absensi SET waktu_ist2 = NOW(), status_ist2 = '$status_ist2' WHERE id = '" . $data_absen['id'] . "'");

                    $msg_status = "Masuk Istirahat 2 ($status_ist2)";
                    echo json_encode(["status" => "success", "nama" => $nama, "kelas" => $kelas, "foto" => $foto, "pesan" => $msg_status]);
                } else {
                    echo json_encode(["status" => "warning", "nama" => $nama, "kelas" => $kelas, "foto" => $foto, "pesan" => "Sudah Absen Istirahat 2!"]);
                }
                exit;
            }

            // Cek Pulang
            if ($jam_sekarang >= $pengaturan['jam_pulang_min']) {

                if ($data_absen['waktu_pulang'] == NULL || $data_absen['waktu_pulang'] == '00:00:00') {
                    mysqli_query($conn, "UPDATE absensi SET waktu_pulang = NOW() WHERE id = '" . $data_absen['id'] . "'");

                    $pesan = buatPesan($pengaturan['pesan_pulang'], $nama, date('H:i'), 'Tepat Waktu');
                    proses_kirim_wa($hp, $pesan, $pengaturan, $nis);

                    echo json_encode(["status" => "success", "nama" => $nama, "kelas" => $kelas, "foto" => $foto, "pesan" => "Absen Pulang Berhasil!"]);
                } else {
                    echo json_encode(["status" => "warning", "nama" => $nama, "kelas" => $kelas, "foto" => $foto, "pesan" => "Sudah melakukan absensi pulang!"]);
                }

            } else {
                echo json_encode(["status" => "warning", "nama" => $nama, "kelas" => $kelas, "foto" => $foto, "pesan" => "Belum waktunya pulang!"]);
            }
        }
    } else {
        echo json_encode(["status" => "error", "nama" => "Gagal", "pesan" => "Siswa Tidak Ditemukan!"]);
    }
}

function proses_kirim_wa($hp, $pesan, $p, $nis)
{
    global $conn;
    $pesan_db = mysqli_real_escape_string($conn, $pesan);
    if ($p['wa_mode'] == 1) {
        mysqli_query($conn, "INSERT INTO wa_queue (nis, target, message) VALUES ('$nis', '$hp', '$pesan_db')");
    } else {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $p['wa_api_url'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => array('target' => $hp, 'message' => $pesan),
            CURLOPT_HTTPHEADER => array("Authorization: " . $p['wa_token']),
        ));
        curl_exec($curl);
        curl_close($curl);
    }
}
?>