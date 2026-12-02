<?php
require '../config.php';
need('mahasiswa');
require '../includes/layout.php';

$conn   = db();
$id_mhs = $_SESSION['u']['id'];

if (isset($_GET['s']) && $_GET['s'] === 'matkul') {
    $sort = 'matkul';
} else {
    $sort = 'tanggal';
}

if ($sort === 'matkul') {
    $order = 'k.nama, dl';
} else {
    $order = 'dl';
}

$sql = "SELECT t.id, t.judul, k.nama AS kelas, k.tahun_ajaran AS ta, " . DL . " AS dl,
               (SELECT COUNT(*) FROM lms_mahasiswa.pengumpulan g WHERE g.tugas_id = t.id AND g.mhs_id = ?) AS sdh
        FROM lms_dosen.tugas t
        JOIN lms_admin.kelas k ON k.id = t.kelas_id
        JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ?
        ORDER BY " . $order;

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'iii', $id_mhs, $id_mhs, $id_mhs);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$rows = [];
while ($row = mysqli_fetch_assoc($res)) {
    $rows[] = $row;
}
mysqli_stmt_close($stmt);

$marks = [];
foreach ($rows as $r) {
    $bulanDeadline = date('Ym', strtotime($r['dl']));
    $bulanSekarang = date('Ym');

    if ($bulanDeadline === $bulanSekarang) {
        $tgl = (int) date('j', strtotime($r['dl']));
        $marks[$tgl] = true;
    }
}

top('Dashboard', 'mahasiswa/dashboard.php', false);

if ($sort === 'matkul') {
    $sel_matkul = ' selected="selected"';
} else {
    $sel_matkul = '';
}

echo '<div class="split"><div class="l">';
echo '<form method="get" action="dashboard.php" class="bar2">';
echo '<select name="s" onchange="this.form.submit()" style="width:200px">';
echo '<option value="tanggal">Urutkan berdasarkan: Tanggal</option>';
echo '<option value="matkul"' . $sel_matkul . '>Urutkan berdasarkan: Mata kuliah</option>';
echo '</select>';
echo '<input id="filter" placeholder="Cari" type="text" />';
echo '</form>';

echo '<div class="box">';

$grup_terakhir = '';

foreach ($rows as $r) {
    if ($sort === 'matkul') {
        $grup = $r['kelas'];
    } else {
        $grup = hari($r['dl']);
    }

    if ($grup !== $grup_terakhir) {
        echo '<div class="dgroup">' . e($grup) . '</div>';
        $grup_terakhir = $grup;
    }

    if ($r['sdh']) {
        $badge = '<span class="tag ex">Terkumpul</span>';
    } else {
        $badge = '<span class="tm">' . date('H:i', strtotime($r['dl'])) . '</span>';
    }

    echo '<a class="dl-item" href="' . BASE . '/mahasiswa/detail_tugas.php?id=' . (int) $r['id'] . '">';
    echo '<span class="ic red">&#9635;</span>';
    echo '<span class="tt">' . e($r['judul']) . '<small>Batas Pengumpulan- ' . e($r['kelas']) . ' (' . e($r['ta']) . ')</small></span>';
    echo $badge . ' &rsaquo;</a>';
}

if (!$rows) {
    echo 'Belum ada tugas.';
}

echo '</div>';
cal($marks);
echo '</div>';
panel($id_mhs, 'mahasiswa');
echo '</div>';
bottom();
?>