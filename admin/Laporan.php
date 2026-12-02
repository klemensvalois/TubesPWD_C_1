<?php
require '../config.php';
need('admin');
require '../includes/layout.php';

$conn = db();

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
        
        if ($tanggapan !== '' && $status === 'baru') {
            $status = 'diproses';
        }

        $stmt_upd = mysqli_prepare($conn, "UPDATE lms_admin.laporan SET status = ?, tanggapan = ?, dibaca = 0 WHERE id = ?");
        mysqli_stmt_bind_param($stmt_upd, 'ssi', $status, $tanggapan, $id);
        mysqli_stmt_execute($stmt_upd);
        mysqli_stmt_close($stmt_upd);

        flash('Laporan diperbarui dan tanggapan terkirim ke pelapor.');
        
    } elseif ($aksi === 'del' && $id > 0) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM lms_admin.laporan WHERE id = ?");
        mysqli_stmt_bind_param($stmt_del, 'i', $id);
        mysqli_stmt_execute($stmt_del);
        mysqli_stmt_close($stmt_del);
        
        flash('Laporan dihapus.');
    }

    $url_back = 'admin/laporan.php';
    if (!empty($_POST['f'])) {
        $url_back .= '?s=' . urlencode($_POST['f']);
    }
    
    go($url_back);
}

$filter = $_GET['s'] ?? '';
$daftar = [];

if (isset($daftar_status[$filter])) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM lms_admin.laporan WHERE status = ? ORDER BY id DESC");
    mysqli_stmt_bind_param($stmt, 's', $filter);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($res)) {
        $daftar[] = $row;
    }
    mysqli_stmt_close($stmt);
} else {
    $filter = '';
    $res = mysqli_query($conn, "SELECT * FROM lms_admin.laporan ORDER BY FIELD(status,'baru','diproses','selesai'), id DESC");
    
    while ($row = mysqli_fetch_assoc($res)) {
        $daftar[] = $row;
    }
}

$jumlah = ['baru' => 0, 'diproses' => 0, 'selesai' => 0];
$res_jumlah = mysqli_query($conn, "SELECT status, COUNT(*) AS n FROM lms_admin.laporan GROUP BY status");
while ($c = mysqli_fetch_assoc($res_jumlah)) {
    $jumlah[$c['status']] = (int) $c['n'];
}

top('Laporan Bantuan Teknis', 'admin/laporan.php', false, ['laporan.css']);
?>

<div class="lp-wrap">
    <div class="lp-top">
        <h1>Laporan Bantuan Teknis</h1>
    </div>

    <div class="lp-panel">
        <div class="lp-filter-row">
            <span class="lp-filter-lbl">Filter:</span>
            
            <?php if ($filter === '') { ?>
                <a class="lp-btn lp-btn-active" href="laporan.php">Semua</a>
            <?php } else { ?>
                <a class="lp-btn" href="laporan.php">Semua</a>
            <?php } ?>
            
            <?php foreach ($daftar_status as $k => $label) { ?>
                <?php if ($filter === $k) { ?>
                    <a class="lp-btn lp-btn-active" href="laporan.php?s=<?php echo e($k); ?>">
                        <?php echo e($label); ?> (<?php echo $jumlah[$k]; ?>)
                    </a>
                <?php } else { ?>
                    <a class="lp-btn" href="laporan.php?s=<?php echo e($k); ?>">
                        <?php echo e($label); ?> (<?php echo $jumlah[$k]; ?>)
                    </a>
                <?php } ?>
            <?php } ?>
        </div>
    </div>

    <div class="lp-panel">
        <?php if (!$daftar) { ?>
            <p style="margin:0; color:#6b7280;">Belum ada laporan.</p>
        <?php } else { ?>
        <table class="lp-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pelapor</th>
                    <th>Kategori</th>
                    <th>Perangkat</th>
                    <th>Deskripsi</th>
                    <th>Status &amp; Tanggapan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftar as $r) { ?>
                    <?php
                    $sudah_ditanggapi = trim((string) $r['tanggapan']) !== '';
                    
                    if ($r['status'] === 'baru') {
                        $class_row = 'lp-row-baru';
                    } else {
                        $class_row = '';
                    }
                    ?>
                <tr class="<?php echo $class_row; ?>">
                    <td><?php echo e(date('d M Y H:i', strtotime($r['dibuat']))); ?></td>
                    <td>
                        <b><?php echo e($r['nama']); ?></b><br />
                        <small style="color:#6b7280;"><?php echo e(ucfirst($r['pelapor_role'])); ?> &middot; <?php echo e($r['nomor_id']); ?></small><br />
                        <small style="color:#6b7280;"><?php echo e($r['email']); ?></small>
                    </td>
                    <td>
                        <?php 
                        if (isset($daftar_kategori[$r['kategori']])) {
                            echo e($daftar_kategori[$r['kategori']]);
                        } else {
                            echo e($r['kategori']);
                        }
                        ?>
                    </td>
                    <td><?php echo e(str_replace(['desktop', 'mobile'], ['Komputer', 'Ponsel/Tablet'], $r['perangkat'])); ?></td>
                    <td><?php echo nl2br(e($r['pesan'])); ?></td>
                    <td>
                        <div style="margin-bottom:8px;">
                            <span class="lp-badge <?php echo e($r['status']); ?>">
                                <?php 
                                if (isset($daftar_status[$r['status']])) {
                                    echo e($daftar_status[$r['status']]);
                                } else {
                                    echo e($r['status']);
                                }
                                ?>
                            </span>
                            <?php if ($sudah_ditanggapi) { ?>
                                <span class="lp-badge dibalas">Sudah ditanggapi</span>
                                <?php if ((int) ($r['dibaca'] ?? 0) === 1) { ?>
                                    <small style="color:#6b7280;">&middot; sudah dibaca user</small>
                                <?php } else { ?>
                                    <small style="color:#6b7280;">&middot; belum dibaca user</small>
                                <?php } ?>
                            <?php } else { ?>
                                <small style="color:#6b7280;">&middot; belum ditanggapi</small>
                            <?php } ?>
                        </div>

                        <form method="post" action="laporan.php" class="lp-form-inline">
                            <?php echo csrf(); ?>
                            <input type="hidden" name="a" value="upd" />
                            <input type="hidden" name="i" value="<?php echo (int) $r['id']; ?>" />
                            <input type="hidden" name="f" value="<?php echo e($filter); ?>" />
                            
                            <select name="status">
                                <?php foreach ($daftar_status as $k => $label) { ?>
                                    <?php
                                    if ($r['status'] === $k) {
                                        $sel = ' selected="selected"';
                                    } else {
                                        $sel = '';
                                    }
                                    ?>
                                    <option value="<?php echo e($k); ?>"<?php echo $sel; ?>><?php echo e($label); ?></option>
                                <?php } ?>
                            </select>
                            
                            <textarea name="tanggapan" rows="2" placeholder="Tanggapan admin"><?php echo e($r['tanggapan']); ?></textarea>
                            
                            <div class="lp-form-actions">
                                <button type="submit" class="lp-btn lp-btn-sm">Kirim Tanggapan</button>
                            </div>
                        </form>
                        
                        <form method="post" action="laporan.php" style="margin-top:8px;" onsubmit="return confirm('Hapus laporan ini?');">
                            <?php echo csrf(); ?>
                            <input type="hidden" name="a" value="del" />
                            <input type="hidden" name="i" value="<?php echo (int) $r['id']; ?>" />
                            <input type="hidden" name="f" value="<?php echo e($filter); ?>" />
                            <button class="lp-btn lp-btn-sm lp-btn-danger" type="submit">Hapus Laporan</button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</div>

<?php bottom(); ?>