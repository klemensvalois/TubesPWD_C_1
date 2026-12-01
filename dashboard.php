<?php
require 'config.php';
if (empty($_SESSION['u'])) {
    go('index.xhtml');
}
require 'includes/layout.php';

$u   = $_SESSION['u'];
$id  = (int) $u['id'];
$h   = (int) date('G');
$sal = $h < 11 ? 'Pagi' : ($h < 15 ? 'Siang' : ($h < 18 ? 'Sore' : 'Malam'));

if ($u['role'] === 'admin') {

    // ===== PROSES TANGGAPAN (harus sebelum ada output HTML) =====
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['balas_id'])) {
        $st = in_array($_POST['status'] ?? '', ['diproses', 'selesai'], true) ? $_POST['status'] : 'selesai';
        q("UPDATE lms_admin.laporan SET tanggapan=?, status=?, dibaca=0 WHERE id=?",
          [trim($_POST['tanggapan']), $st, (int) $_POST['balas_id']]);
        go('dashboard.php');
    }

    top('Dashboard', 'dashboard.php');
    echo '<div class="stats" style="grid-template-columns:repeat(3,1fr);">';
    foreach (['Mahasiswa' => 'lms_mahasiswa.mahasiswa', 'Dosen' => 'lms_dosen.dosen', 'Kelas aktif' => 'lms_admin.kelas'] as $n => $t) {
        echo '<div class="stat">' . $n . '<b>' . q("SELECT COUNT(*) c FROM $t")->fetch()['c'] . '</b></div>';
    }
    echo '</div>';

    echo '<h2>Mahasiswa terbaru</h2>';
    $r = q("SELECT nama, npm, email FROM lms_mahasiswa.mahasiswa ORDER BY id DESC LIMIT 5")->fetchAll();
    if (!$r) {
        echo '<div class="empty"><svg width="200" height="120" viewBox="0 0 200 120"><ellipse cx="100" cy="85" rx="55" ry="28" fill="#ddd" /><circle cx="62" cy="70" r="18" fill="#ccc" /><path d="M20 100h160" stroke="#333" /><text x="150" y="30" font-size="16">Z</text><text x="168" y="14" font-size="12">z</text></svg><h3>Belum ada mahasiswa saat ini</h3><p>Mahasiswa akan muncul di sini setelah mereka mendaftar di kampus Anda.</p></div>';
    } else {
        echo '<table><tr><th>Nama</th><th>NPM</th><th>Email</th></tr>';
        foreach ($r as $x) {
            echo '<tr><td>' . e($x['nama']) . '</td><td>' . e($x['npm']) . '</td><td>' . e($x['email']) . '</td></tr>';
        }
        echo '</table>';
    }

    echo '<p><a class="btn blue" href="' . BASE . '/admin/akun.php?t=mahasiswa&amp;new=1">Tambah Mahasiswa</a></p>';

    // ===== DAFTAR LAPORAN + FORM TANGGAPAN =====
    $belum = q("SELECT COUNT(*) c FROM lms_admin.laporan WHERE tanggapan IS NULL OR tanggapan=''")->fetch()['c'];
    echo '<h2>Laporan masuk (' . (int) $belum . ' belum ditanggapi)</h2>';

    $lap = q("SELECT * FROM lms_admin.laporan ORDER BY (tanggapan IS NULL OR tanggapan='') DESC, id DESC")->fetchAll();
    if (!$lap) {
        echo '<div class="box">Belum ada laporan masuk.</div>';
    }
    foreach ($lap as $x) {
        echo '<div class="box">';
        echo '<b>' . e($x['nama']) . '</b> (' . e($x['nomor_id']) . ', ' . e($x['pelapor_role']) . ') &middot; ' . e($x['kategori']);
        echo '<p>' . nl2br(e($x['pesan'])) . '</p>';
        if (trim((string) $x['tanggapan']) !== '') {
            echo '<p>&#10004; Sudah ditanggapi (' . e($x['status']) . '): ' . nl2br(e($x['tanggapan'])) . '</p>';
        } else {
            echo '<form method="post" action="dashboard.php">
                    <input type="hidden" name="balas_id" value="' . (int) $x['id'] . '" />
                    <textarea name="tanggapan" required="required" rows="3" style="width:100%;"></textarea>
                    <select name="status"><option value="diproses">Diproses</option><option value="selesai" selected="selected">Selesai</option></select>
                    <button type="submit" class="blue">Kirim Tanggapan</button>
                  </form>';
        }
        echo '</div>';
    }

    bottom();
    exit;
}

top('Home', 'dashboard.php', false);

if ($u['role'] === 'mahasiswa') {
    $ks = q("SELECT k.*, d.nama dosen FROM lms_admin.kelas k JOIN lms_admin.kelas_mhs km ON km.kelas_id=k.id AND km.mhs_id=? LEFT JOIN lms_dosen.dosen d ON d.id=k.dosen_id", [$id])->fetchAll();
} else {
    $ks = q("SELECT k.*, d.nama dosen FROM lms_admin.kelas k LEFT JOIN lms_dosen.dosen d ON d.id=k.dosen_id WHERE k.dosen_id=?", [$id])->fetchAll();
}

// nomor_id dan fungsi banner sudah tersedia dari includes/layout.php
$nomor_id = nomor_id_user($u);

$first = explode(' ', $u['nama'])[0];
echo '<div class="split"><div class="l"><div class="hello">Halo, Selamat ' . $sal . ' ' . e($first) . '</div><div class="sub">Kamu sudah berhasil melewati semester-semester sebelumnya; tantangan hari ini juga pasti lewat.</div>';

/* Banner: muncul kalau admin sudah menanggapi laporan */
echo banner_tanggapan($nomor_id, $u['role']);

foreach ($ks as $k) {
    $href = BASE . ($u['role'] === 'dosen' ? '/dosen/kelas.php?id=' . (int) $k['id'] : '/mahasiswa/kelas.php?id=' . (int) $k['id']);
    echo '<a class="course" href="' . $href . '"><div class="hd"></div><div class="bd"><b>' . e($k['nama']) . ' (' . e($k['tahun_ajaran']) . ')</b><small>' . e($k['nama']) . ' (' . e($k['tahun_ajaran']) . ')</small><em>Dosen: ' . e($k['dosen']) . '</em></div></a>';
}

if (!$ks) {
    echo '<div class="box">Belum ada kelas. Hubungi admin untuk didaftarkan.</div>';
}

echo '</div>';
panel($id, $u['role']);
echo '</div>';
bottom();
?>
