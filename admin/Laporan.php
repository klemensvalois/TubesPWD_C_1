<?php
require '../config.php';
need('admin');
require '../includes/layout.php';

$daftar_status   = ['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'];
$daftar_kategori = [
    'profil' => 'Perubahan Data Profil / Ganti Password',
    'kelas'  => 'Pendaftaran Kelas Mata Kuliah',
    'tugas'  => 'Unggah Berkas Tugas',
    'nilai'  => 'Rekapitulasi Nilai',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $aksi = $_POST['a'] ?? '';
    $id   = (int) ($_POST['i'] ?? 0);

    if ($aksi === 'upd' && $id > 0) {
        $status    = $_POST['status'] ?? 'baru';
        $tanggapan = trim($_POST['tanggapan'] ?? '');

        if (!isset($daftar_status[$status])) {
            $status = 'baru';
        }
        // Kalau admin sudah menulis tanggapan tapi status masih "Baru", otomatis jadi "Diproses"
        if ($tanggapan !== '' && $status === 'baru') {
            $status = 'diproses';
        }

        // dibaca=0 -> user melihat penanda "ada tanggapan baru"
        q("UPDATE lms_admin.laporan SET status=?, tanggapan=?, dibaca=0 WHERE id=?",
          [$status, $tanggapan, $id]);
        flash('Laporan diperbarui dan tanggapan terkirim ke pelapor.');
    } elseif ($aksi === 'del' && $id > 0) {
        q("DELETE FROM lms_admin.laporan WHERE id=?", [$id]);
        flash('Laporan dihapus.');
    }
    go('admin/laporan.php' . (!empty($_POST['f']) ? '?s=' . urlencode($_POST['f']) : ''));
}

$filter = $_GET['s'] ?? '';
if (isset($daftar_status[$filter])) {
    $daftar = q("SELECT * FROM lms_admin.laporan WHERE status=? ORDER BY id DESC", [$filter])->fetchAll();
} else {
    $filter = '';
    // Yang masih Baru tampil paling atas
    $daftar = q("SELECT * FROM lms_admin.laporan ORDER BY FIELD(status,'baru','diproses','selesai'), id DESC")->fetchAll();
}

// Jumlah per status (untuk tombol filter)
$jumlah = ['baru' => 0, 'diproses' => 0, 'selesai' => 0];
foreach (q("SELECT status, COUNT(*) AS n FROM lms_admin.laporan GROUP BY status")->fetchAll() as $c) {
    $jumlah[$c['status']] = (int) $c['n'];
}

top('Laporan Bantuan Teknis', 'admin/laporan.php');
?>
<style>
    .lbadge { display:inline-block; font-size:11px; font-weight:600; padding:2px 8px; border-radius:10px; }
    .lbadge.baru     { background:#fdecea; color:#c5221f; }
    .lbadge.diproses { background:#fef7e0; color:#b06000; }
    .lbadge.selesai  { background:#e6f4ea; color:#137333; }
    .lbadge.dibalas  { background:#e8f0fe; color:#1967d2; }
    .row-baru { background:#fffaf7; }
</style>

<div class="box">
    Filter:
    <a class="btn<?php echo $filter === '' ? ' blue' : ''; ?>" href="laporan.php">Semua</a>
    <?php foreach ($daftar_status as $k => $label) { ?>
        <a class="btn<?php echo $filter === $k ? ' blue' : ''; ?>" href="laporan.php?s=<?php echo e($k); ?>">
            <?php echo e($label); ?> (<?php echo $jumlah[$k]; ?>)
        </a>
    <?php } ?>
</div>

<div class="box">
    <?php if (!$daftar) { ?>
        <p class="mut">Belum ada laporan.</p>
    <?php } else { ?>
    <table class="tbl">
        <tr>
            <th>Waktu</th>
            <th>Pelapor</th>
            <th>Kategori</th>
            <th>Perangkat</th>
            <th>Deskripsi</th>
            <th>Status &amp; Tanggapan</th>
        </tr>
        <?php foreach ($daftar as $r) {
            $sudah_ditanggapi = trim((string) $r['tanggapan']) !== '';
        ?>
        <tr class="<?php echo $r['status'] === 'baru' ? 'row-baru' : ''; ?>">
            <td><?php echo e(date('d M Y H:i', strtotime($r['dibuat']))); ?></td>
            <td>
                <b><?php echo e($r['nama']); ?></b><br />
                <small><?php echo e(ucfirst($r['pelapor_role'])); ?> &middot; <?php echo e($r['nomor_id']); ?></small><br />
                <small><?php echo e($r['email']); ?></small>
            </td>
            <td><?php echo e($daftar_kategori[$r['kategori']] ?? $r['kategori']); ?></td>
            <td><?php echo e(str_replace(['desktop', 'mobile'], ['Komputer', 'Ponsel/Tablet'], $r['perangkat'])); ?></td>
            <td><?php echo nl2br(e($r['pesan'])); ?></td>
            <td>
                <p style="margin:0 0 6px">
                    <span class="lbadge <?php echo e($r['status']); ?>"><?php echo e($daftar_status[$r['status']] ?? $r['status']); ?></span>
                    <?php if ($sudah_ditanggapi) { ?>
                        <span class="lbadge dibalas">Sudah ditanggapi</span>
                        <?php if ((int) ($r['dibaca'] ?? 0) === 1) { ?>
                            <small class="mut">&middot; sudah dibaca user</small>
                        <?php } else { ?>
                            <small class="mut">&middot; belum dibaca user</small>
                        <?php } ?>
                    <?php } else { ?>
                        <small class="mut">&middot; belum ditanggapi</small>
                    <?php } ?>
                </p>

                <form method="post" action="laporan.php">
                    <?php echo csrf(); ?>
                    <input type="hidden" name="a" value="upd" />
                    <input type="hidden" name="i" value="<?php echo (int) $r['id']; ?>" />
                    <input type="hidden" name="f" value="<?php echo e($filter); ?>" />
                    <select name="status">
                        <?php foreach ($daftar_status as $k => $label) {
                            $sel = ($r['status'] === $k) ? ' selected="selected"' : '';
                            echo '<option value="' . e($k) . '"' . $sel . '>' . e($label) . '</option>';
                        } ?>
                    </select>
                    <textarea name="tanggapan" rows="2" cols="22" placeholder="Tanggapan admin"><?php echo e($r['tanggapan']); ?></textarea>
                    <button type="submit">Kirim Tanggapan</button>
                </form>
                <form method="post" action="laporan.php" style="display:inline" onsubmit="return confirm('Hapus laporan ini?');">
                    <?php echo csrf(); ?>
                    <input type="hidden" name="a" value="del" />
                    <input type="hidden" name="i" value="<?php echo (int) $r['id']; ?>" />
                    <input type="hidden" name="f" value="<?php echo e($filter); ?>" />
                    <button class="del" type="submit">Hapus</button>
                </form>
            </td>
        </tr>
        <?php } ?>
    </table>
    <?php } ?>
</div>
<?php bottom(); ?>