<?php
require_once 'libs/SimpleXLSXGen.php';
use Shuchkin\SimpleXLSXGen;

$data = [
    ['No', 'NIS', 'Nama Siswa', 'Kelas', 'No Whatsapp', 'Id_Telegram', 'Email'],
    ['1', '4522210093', 'Muhammad Bintang Nugraha', '10 RPL-1', '6285155344998', '', 'bintangnugraha.dev@gmail.com']
];

$xlsx = SimpleXLSXGen::fromArray($data);
$xlsx->downloadAs('Template_Import_Siswa.xlsx');
