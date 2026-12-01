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
        $status = $_POST['status'] ?? 'baru';
        if (!isset($daftar_status[$status])) {
            $status = 'baru';
        }
        q("UPDATE lms_admin.laporan SET status=?, tanggapan=? WHERE id=?",
          [$status, trim($_POST['tanggapan'] ?? ''), $id]);
        flash('Laporan diperbarui.');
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
    $daftar = q("SELECT * FROM lms_admin.laporan ORDER BY id DESC")->fetchAll();
}

top('Laporan Bantuan Teknis', 'admin/laporan.php');
?>
<div class="box">
    Filter:
    <a class="btn<?php echo $filter === '' ? ' blue' : ''; ?>" href="laporan.php">Semua</a>
    <?php foreach ($daftar_status as $k => $label) { ?>
        <a class="btn<?php echo $filter === $k ? ' blue' : ''; ?>" href="laporan.php?s=<?php echo e($k); ?>"><?php echo e($label); ?></a>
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
        <?php foreach ($daftar as $r) { ?>
        <tr>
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
                    <button type="submit">Simpan</button>
                </form>
                <form method="post" action="laporan.php" style="display:inline">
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