<?php
include 'koneksi.php';

function describeTable($conn, $table)
{
    echo "Table: $table\n";
    $result = mysqli_query($conn, "DESCRIBE $table");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            print_r($row);
        }
    } else {
        echo "Error describing $table: " . mysqli_error($conn) . "\n";
    }
    echo "-----------------------------------\n";
}

describeTable($conn, 'users');
describeTable($conn, 'mata_pelajaran');
?>