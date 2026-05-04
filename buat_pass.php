<?php
$pass_admin = password_hash("admin", PASSWORD_DEFAULT);
$pass_guru = password_hash("guru", PASSWORD_DEFAULT);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Hash Password</title>
</head>

<body
    style="margin:0; overflow:hidden; font-family:sans-serif; display:flex; justify-content:center; align-items:center; height:100vh;">

    <div>
        <h3>Copy kode di bawah ini ke Database:</h3>

        <b>Hash untuk admin:</b>
        <div><?= $pass_admin ?></div>

        <b>Hash untuk guru:</b>
        <div><?= $pass_guru ?></div>
    </div>

</body>

</html>