<?php
require 'config.php';

if (empty($_SESSION['u'])) {
    go('index.xhtml');
}

require 'includes/layout.php';

$u    = $_SESSION['u'];
$id   = (int) $u['id'];
$h    = (int) date('G');
$conn = db();

if ($h < 11) {
    $sal = 'Pagi';
} elseif ($h < 15) {
    $sal = 'Siang';
} elseif ($h < 18) {
    $sal = 'Sore';
} else {
    $sal = 'Malam';
}

if ($u['role'] === 'admin') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['balas_id'])) {
        if (isset($_POST['status']) && in_array($_POST['status'], ['diproses', 'selesai'], true)) {
            $status = $_POST['status'];
        } else {
            $status = 'selesai';
        }
        
        $tanggapan = trim($_POST['tanggapan']);
        $balas_id  = (int) $_POST['balas_id'];

        $stmt = mysqli_prepare($conn, "UPDATE lms_admin.laporan SET tanggapan = ?, status = ?, dibaca = 0 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ssi', $tanggapan, $status, $balas_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        go('dashboard.php');
    }

    top('Dashboard', 'dashboard.php');
    echo '<div class="stats" style="grid-template-columns:repeat(3,1fr);">';

    $daftar_stat = [
        'Mahasiswa'   => 'lms_mahasiswa.mahasiswa',
        'Dosen'       => 'lms_dosen.dosen',
        'Kelas aktif' => 'lms_admin.kelas',
    ];

    foreach ($daftar_stat as $nama => $tabel) {
        $res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM $tabel");
        $row = mysqli_fetch_assoc($res);
        echo '<div class="stat">' . $nama . '<b>' . $row['c'] . '</b></div>';
    }
    echo '</div>';

    echo '<h2>Mahasiswa terbaru</h2>';
    
    $res_mhs = mysqli_query($conn, "SELECT nama, npm, email FROM lms_mahasiswa.mahasiswa ORDER BY id DESC LIMIT 5");
    $mahasiswa = [];
    while ($row = mysqli_fetch_assoc($res_mhs)) {
        $mahasiswa[] = $row;
    }

    if (!$mahasiswa) {
        echo '<div class="empty"><svg width="200" height="120" viewBox="0 0 200 120"><ellipse cx="100" cy="85" rx="55" ry="28" fill="#ddd" /><circle cx="62" cy="70" r="18" fill="#ccc" /><path d="M20 100h160" stroke="#333" /><text x="150" y="30" font-size="16">Z</text><text x="168" y="14" font-size="12">z</text></svg><h3>Belum ada mahasiswa saat ini</h3><p>Mahasiswa akan muncul di sini setelah mereka mendaftar di kampus Anda.</p></div>';
    } else {
        echo '<table><tr><th>Nama</th><th>NPM</th><th>Email</th></tr>';
        foreach ($mahasiswa as $x) {
            echo '<tr><td>' . e($x['nama']) . '</td><td>' . e($x['npm']) . '</td><td>' . e($x['email']) . '</td></tr>';
        }
        echo '</table>';
    }

    echo '<p><a class="btn blue" href="' . BASE . '/admin/akun.php?t=mahasiswa&amp;new=1">Tambah Mahasiswa</a></p>';

    $res_belum = mysqli_query($conn, "SELECT COUNT(*) AS c FROM lms_admin.laporan WHERE tanggapan IS NULL OR tanggapan = ''");
    $row_belum = mysqli_fetch_assoc($res_belum);
    $belum = $row_belum['c'];

    echo '<h2>Laporan masuk (' . (int) $belum . ' belum ditanggapi)</h2>';

    $res_lap = mysqli_query($conn, "SELECT * FROM lms_admin.laporan ORDER BY (tanggapan IS NULL OR tanggapan = '') DESC, id DESC");
    $laporan = [];
    while ($row = mysqli_fetch_assoc($res_lap)) {
        $laporan[] = $row;
    }

    if (!$laporan) {
        echo '<div class="box">Belum ada laporan masuk.</div>';
    }

    foreach ($laporan as $x) {
        echo '<div class="box">';
        echo '<b>' . e($x['nama']) . '</b> (' . e($x['nomor_id']) . ', ' . e($x['pelapor_role']) . ') &middot; ' . e($x['kategori']);
        echo '<p>' . nl2br(e($x['pesan'])) . '</p>';
        
        if (trim((string) $x['tanggapan']) !== '') {
            echo '<p>&#10004; Sudah ditanggapi (' . e($x['status']) . '): ' . nl2br(e($x['tanggapan'])) . '</p>';
        } else {
            echo '<form method="post" action="dashboard.php">
                    <input type="hidden" name="balas_id" value="' . (int) $x['id'] . '" />
                    <textarea name="tanggapan" required="required" rows="3" style="width:100%;"></textarea>
                    <select name="status">
                        <option value="diproses">Diproses</option>
                        <option value="selesai" selected="selected">Selesai</option>
                    </select>
                    <button type="submit" class="blue">Kirim Tanggapan</button>
                  </form>';
        }
        echo '</div>';
    }

    bottom();
    exit;
}

top('Home', 'dashboard.php', false);

$daftarKelas = [];

if ($u['role'] === 'mahasiswa') {
    $stmt = mysqli_prepare($conn, "SELECT k.*, d.nama dosen FROM lms_admin.kelas k JOIN lms_admin.kelas_mhs km ON km.kelas_id=k.id AND km.mhs_id=? LEFT JOIN lms_dosen.dosen d ON d.id=k.dosen_id");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $daftarKelas[] = $row;
    }
    mysqli_stmt_close($stmt);
} else {
    $stmt = mysqli_prepare($conn, "SELECT k.*, d.nama dosen FROM lms_admin.kelas k LEFT JOIN lms_dosen.dosen d ON d.id=k.dosen_id WHERE k.dosen_id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $daftarKelas[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$nomor_id = nomor_id_user($u);

$potonganNama = explode(' ', $u['nama']);
$namaDepan    = $potonganNama[0];

echo '<div class="split"><div class="l"><div class="hello">Halo, Selamat ' . $sal . ' ' . e($namaDepan) . '</div><div class="sub">Kamu sudah berhasil melewati semester-semester sebelumnya; tantangan hari ini juga pasti lewat.</div>';

echo banner_tanggapan($nomor_id, $u['role']);

foreach ($daftarKelas as $k) {
    if ($u['role'] === 'dosen') {
        $href = BASE . '/dosen/kelas.php?id=' . (int) $k['id'];
    } else {
        $href = BASE . '/mahasiswa/kelas.php?id=' . (int) $k['id'];
    }
    
    echo '<a class="course" href="' . $href . '"><div class="hd"></div><div class="bd"><b>' . e($k['nama']) . ' (' . e($k['tahun_ajaran']) . ')</b><small>' . e($k['nama']) . ' (' . e($k['tahun_ajaran']) . ')</small><em>Dosen: ' . e($k['dosen']) . '</em></div></a>';
}

if (!$daftarKelas) {
    echo '<div class="box">Belum ada kelas. Hubungi admin untuk didaftarkan.</div>';
}

echo '</div>';
panel($id, $u['role']);
echo '</div>';

bottom();
?>