<?php
require 'config.php';

if (empty($_SESSION['u'])) {
    go('index.xhtml');
}

require 'includes/layout.php';

$u        = $_SESSION['u'];
$nomor_id = nomor_id_user($u);
$nama     = $u['nama'];
$role     = $u['role'];
$conn     = db();

$daftar_status   = ['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'];
$daftar_kategori = [
    'profil' => 'Perubahan Data Profil / Ganti Password',
    'kelas'  => 'Pendaftaran Kelas Mata Kuliah',
    'tugas'  => 'Unggah Berkas Tugas',
    'nilai'  => 'Rekapitulasi Nilai',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['kategori']) && array_key_exists($_POST['kategori'], $daftar_kategori)) {
        $kategori = $_POST['kategori'];
    } else {
        $kategori = 'profil';
    }
    
    $pesan     = trim($_POST['pesan'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $perangkat = implode(',', (array) ($_POST['perangkat'] ?? []));

    if (isset($_POST['nama']) && trim($_POST['nama']) !== '') {
        $nama_lap = trim($_POST['nama']);
    } else {
        $nama_lap = $nama;
    }

    if ($pesan !== '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO lms_admin.laporan (nomor_id, pelapor_role, nama, email, kategori, perangkat, pesan) VALUES (?,?,?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt, 'sssssss', $nomor_id, $role, $nama_lap, $email, $kategori, $perangkat, $pesan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    go('panduan.php');
}

$stmt_lap = mysqli_prepare($conn, "SELECT * FROM lms_admin.laporan WHERE nomor_id = ? AND pelapor_role = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt_lap, 'ss', $nomor_id, $role);
mysqli_stmt_execute($stmt_lap);
$res_lap = mysqli_stmt_get_result($stmt_lap);

$laporan = [];
while ($row = mysqli_fetch_assoc($res_lap)) {
    $laporan[] = $row;
}
mysqli_stmt_close($stmt_lap);

$baru = 0;
foreach ($laporan as $l) {
    if (trim((string) $l['tanggapan']) !== '' && (int) $l['dibaca'] === 0) {
        $baru++;
    }
}

if ($baru > 0) {
    $stmt_update = mysqli_prepare($conn, "UPDATE lms_admin.laporan SET dibaca = 1 WHERE nomor_id = ? AND pelapor_role = ? AND tanggapan <> ''");
    mysqli_stmt_bind_param($stmt_update, 'ss', $nomor_id, $role);
    mysqli_stmt_execute($stmt_update);
    mysqli_stmt_close($stmt_update);
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN"
  "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id" lang="id">
<head>
  <meta http-equiv="Content-Type" content="application/xhtml+xml; charset=utf-8" />
  <title>Panduan &amp; Bantuan LMS - Universitas Atma Jaya Yogyakarta</title>
  <link rel="stylesheet" type="text/css" href="css/variables.css" />
  <link rel="stylesheet" type="text/css" href="css/reset.css" />
  <link rel="stylesheet" type="text/css" href="css/forms-buttons.css" />
  <link rel="stylesheet" type="text/css" href="css/table-badges.css" />
  <style type="text/css">
    .notif { background: #e8f0fe; border: 1px solid #b6ccf5; border-left: 4px solid #1967d2; border-radius: 10px; padding: 12px 16px; margin-bottom: 18px; color: #174ea6; }
    .notif a { color: #174ea6; font-weight: 700; }
    .lb { display: inline-block; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 10px; }
    .lb.baru { background: #fdecea; color: #c5221f; }
    .lb.diproses { background: #fef7e0; color: #b06000; }
    .lb.selesai { background: #e6f4ea; color: #137333; }
    .lb.new { background: #1967d2; color: #fff; margin-left: 6px; }
    .lap-item { border: 1px solid #e0e2e7; border-radius: 10px; padding: 12px 14px; margin-bottom: 12px; }
    .lap-item.has-reply { border-left: 4px solid #1967d2; }
    .lap-meta { font-size: 12px; color: #70757a; margin: 4px 0 8px; }
    .lap-reply { background: #f1f6fd; border-radius: 8px; padding: 10px 12px; margin-top: 8px; }
    .lap-reply small { color: #70757a; }
  </style>
</head>
<body>
  <div style="max-width: 920px; margin: 28px auto; padding: 0 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
      <div>
        <h1>Panduan &amp; Layanan Bantuan LMS</h1>
        <p class="mut">Universitas Atma Jaya Yogyakarta &mdash; Fakultas Teknologi Industri</p>
      </div>
      <div>
        <a class="btn blue" href="dashboard.php">Kembali</a>
      </div>
    </div>

    <?php if ($baru > 0) { ?>
    <div class="notif">
      Ada <strong><?php echo (int) $baru; ?> tanggapan baru</strong> dari admin untuk laporan kamu.
      <a href="#laporan-saya">Lihat tanggapan</a>
    </div>
    <?php } ?>

    <div class="box">
      <h2>Tentang Sistem Pembelajaran</h2>
      <p>
        Sistem Learning Management System (LMS) ini digunakan untuk mendukung kegiatan perkuliahan
        antara <strong>Dosen</strong> dan <strong>Mahasiswa</strong>.
        Melalui halaman ini, pengguna dapat membaca ringkasan hak akses, panduan penggunaan fitur,
        serta mengirimkan pertanyaan teknis terkait penggunaan aplikasi.
      </p>
    </div>

    <div class="box">
      <h2>Ringkasan Peran dan Fitur Utama</h2>
      <table>
        <tr>
          <th rowspan="2">Peran Pengguna</th>
          <th colspan="2">Hak Akses &amp; Fitur Utama</th>
          <th rowspan="2">Keterangan Login</th>
        </tr>
        <tr>
          <th>Pengelolaan Data</th>
          <th>Aktivitas Akademik</th>
        </tr>
        <tr>
          <td><strong>Dosen</strong></td>
          <td>Memperbarui profil dan kata sandi akun</td>
          <td>Membagikan materi, membuat tugas, memperpanjang tenggat, dan memberi nilai</td>
          <td>Menggunakan <em>NPP</em> atau Email</td>
        </tr>
        <tr>
          <td><strong>Mahasiswa</strong></td>
          <td>Registrasi mandiri dan pembaruan data profil</td>
          <td>Melihat jadwal tugas, mengumpulkan berkas, dan memantau rekap nilai</td>
          <td>Menggunakan <em>NPM</em> atau Email</td>
        </tr>
        <tr>
          <td><strong>Admin</strong></td>
          <td>Mengelola akun dosen dan mahasiswa, serta data kelas</td>
          <td>Menerima, memproses, dan menanggapi laporan bantuan teknis dari dosen dan mahasiswa</td>
          <td>Menggunakan <em>Username</em> atau Email</td>
        </tr>
      </table>
    </div>

    <div class="box" id="laporan-saya">
      <h2>Laporan Saya</h2>
      <?php if (!$laporan) { ?>
        <p class="mut">Kamu belum mengirim laporan.</p>
      <?php } else { ?>
        <?php foreach ($laporan as $l) { 
            $ada_balasan  = trim((string) $l['tanggapan']) !== '';
            $baru_dibalas = $ada_balasan && (int) $l['dibaca'] === 0; 
        ?>
        <div class="lap-item<?php echo $ada_balasan ? ' has-reply' : ''; ?>">
          <span class="lb <?php echo e($l['status']); ?>">
            <?php 
            if (isset($daftar_status[$l['status']])) {
                echo e($daftar_status[$l['status']]);
            } else {
                echo e($l['status']);
            }
            ?>
          </span>
          <?php if ($baru_dibalas) { ?><span class="lb new">Tanggapan baru</span><?php } ?>
          
          <div class="lap-meta">
            <?php echo e(date('d M Y H:i', strtotime($l['dibuat']))); ?> &middot;
            <?php 
            if (isset($daftar_kategori[$l['kategori']])) {
                echo e($daftar_kategori[$l['kategori']]);
            } else {
                echo e($l['kategori']);
            }
            ?>
          </div>
          <div><?php echo nl2br(e($l['pesan'])); ?></div>

          <?php if ($ada_balasan) { ?>
            <div class="lap-reply">
              <small><strong>Tanggapan admin:</strong></small>
              <div><?php echo nl2br(e($l['tanggapan'])); ?></div>
            </div>
          <?php } else { ?>
            <div class="lap-reply"><small>Belum ada tanggapan dari admin.</small></div>
          <?php } ?>
        </div>
        <?php } ?>
      <?php } ?>
    </div>

    <div class="box">
      <h2>Formulir Bantuan Teknis</h2>
      <p class="mut">Gunakan formulir berikut untuk melaporkan kendala akun atau pengumpulan tugas.</p>
      <form method="post" action="panduan.php">
        <fieldset style="border: 1px solid #ddd; border-radius: 10px; padding: 16px; margin-bottom: 14px;">
          <legend style="font-weight: 700; padding: 0 8px; color: #16206b;">Identitas Pelapor</legend>
          
          <div class="row2">
            <label for="nama">Nama Lengkap
              <input type="text" id="nama" name="nama" value="<?php echo e($nama); ?>" />
            </label>
            <label for="nomor_id">NPM / NPP
              <input type="text" id="nomor_id" name="nomor_id" value="<?php echo e($nomor_id); ?>" readonly="readonly" />
            </label>
          </div>
          
          <label for="email">Alamat Email
            <input type="text" id="email" name="email" value="" />
          </label>
          
          <div>
            <p><strong>Status Pengguna:</strong></p>
            <label for="p_mhs" style="display: inline-block; margin-right: 16px;">
              <input type="radio" id="p_mhs" name="peran" value="mahasiswa"<?php echo $role === 'mahasiswa' ? ' checked="checked"' : ''; ?> style="width: auto; margin-right: 4px;" /> Mahasiswa
            </label>
            <label for="p_dsn" style="display: inline-block;">
              <input type="radio" id="p_dsn" name="peran" value="dosen"<?php echo $role === 'dosen' ? ' checked="checked"' : ''; ?> style="width: auto; margin-right: 4px;" /> Dosen
            </label>
          </div>
        </fieldset>

        <fieldset style="border: 1px solid #ddd; border-radius: 10px; padding: 16px; margin-bottom: 14px;">
          <legend style="font-weight: 700; padding: 0 8px; color: #16206b;">Detail Kendala</legend>
          
          <label for="kategori">Kategori Masalah
            <select id="kategori" name="kategori">
              <option value="profil" selected="selected">Perubahan Data Profil / Ganti Password</option>
              <option value="kelas">Pendaftaran Kelas Mata Kuliah</option>
              <option value="tugas">Unggah Berkas Tugas</option>
              <option value="nilai">Rekapitulasi Nilai</option>
            </select>
          </label>
          
          <div>
            <p><strong>Perangkat yang Digunakan:</strong></p>
            <label for="dev_pc" style="display: inline-block; margin-right: 16px;">
              <input type="checkbox" id="dev_pc" name="perangkat[]" value="desktop" checked="checked" style="width: auto; margin-right: 4px;" /> Komputer / Laptop
            </label>
            <label for="dev_hp" style="display: inline-block;">
              <input type="checkbox" id="dev_hp" name="perangkat[]" value="mobile" style="width: auto; margin-right: 4px;" /> Ponsel / Tablet
            </label>
          </div>
          
          <label for="pesan">Deskripsi Kendala
            <textarea id="pesan" name="pesan" rows="4" cols="50" required="required"></textarea>
          </label>
        </fieldset>

        <div>
          <button type="submit" class="blue">Kirim Laporan</button>
          <button type="reset" class="gray">Reset Form</button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>