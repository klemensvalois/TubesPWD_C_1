<?php
require '../config.php';
need('mahasiswa');

$id_tugas = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id_tugas > 0) {
    go('mahasiswa/detail_tugas.php?id=' . $id_tugas);
}

go('mahasiswa/dashboard.php');
?>