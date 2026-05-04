<?php
require 'koneksi.php';

$sql = file_get_contents('migration_e_tilang.sql');

if (mysqli_multi_query($conn, $sql)) {
    do {
        // Store first result set
        if ($result = mysqli_store_result($conn)) {
            mysqli_free_result($result);
        }
    } while (mysqli_next_result($conn));
    echo "Migration Success";
} else {
    echo "Error: " . mysqli_error($conn);
}
?>