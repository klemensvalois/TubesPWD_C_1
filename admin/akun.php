<?php
require '../config.php';
need('admin');
require '../includes/layout.php';

$conn  = db();
$jenis = 'dosen';

if (isset($_GET['t']) && $_GET['t'] === 'mahasiswa') {
    $jenis = 'mahasiswa';
}

if ($jenis === 'mahasiswa') {
    $tabel     = 'lms_mahasiswa.mahasiswa';
    $kolom_id  = 'npm';
    $label_id  = 'NPM';
    $judul_hal = 'Mahasiswa';
    $label_btn = 'Students';
} else {
    $tabel     = 'lms_dosen.dosen';
    $kolom_id  = 'npp';
    $label_id  = 'NPP';
    $judul_hal = 'Dosen';
    $label_btn = 'Teachers';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $aksi = $_POST['a'] ?? '';

    try {
        if ($aksi === 'add') {
            $no_id  = trim($_POST['id_no'] ?? '');
            $nama   = trim($_POST['nama'] ?? '');
            $email  = trim($_POST['email'] ?? '');
            $fak_id = (int) ($_POST['fakultas_id'] ?? 0);
            $prd_id = (int) ($_POST['prodi_id'] ?? 0);
            $pass   = $_POST['pass'] ?? '';

            $adaYangKosong = ($no_id === '' || $nama === '' || $email === '' || $pass === '');

            if ($adaYangKosong) {
                throw new Exception('ID, nama, email, dan password wajib diisi.');
            }

            if ($fak_id <= 0 || $prd_id <= 0) {
                throw new Exception('Silakan pilih fakultas dan program studi.');
            }

            $stmt_prodi = mysqli_prepare($conn, "SELECT id FROM lms_admin.prodi WHERE id = ? AND fakultas_id = ?");
            mysqli_stmt_bind_param($stmt_prodi, 'ii', $prd_id, $fak_id);
            mysqli_stmt_execute($stmt_prodi);
            $res_prodi = mysqli_stmt_get_result($stmt_prodi);
            $cekProdi = mysqli_fetch_assoc($res_prodi);
            mysqli_stmt_close($stmt_prodi);

            if (!$cekProdi) {
                throw new Exception('Program studi tidak sesuai dengan fakultas yang dipilih.');
            }

            $hash = password_hash($pass, PASSWORD_DEFAULT);

            $sql_insert = "INSERT INTO {$tabel}({$kolom_id}, nama, email, fakultas_id, prodi_id, password) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert = mysqli_prepare($conn, $sql_insert);
            mysqli_stmt_bind_param($stmt_insert, 'sssiis', $no_id, $nama, $email, $fak_id, $prd_id, $hash);
            mysqli_stmt_execute($stmt_insert);
            mysqli_stmt_close($stmt_insert);

            flash('Akun berhasil ditambahkan.');
        } elseif ($aksi === 'upd') {
            $id     = (int) ($_POST['i'] ?? 0);
            $no_id  = trim($_POST['id_no'] ?? '');
            $nama   = trim($_POST['nama'] ?? '');
            $email  = trim($_POST['email'] ?? '');
            $fak_id = (int) ($_POST['fakultas_id'] ?? 0);
            $prd_id = (int) ($_POST['prodi_id'] ?? 0);
            $pass   = $_POST['pass'] ?? '';

            $dataTidakLengkap = ($id <= 0 || $no_id === '' || $nama === '' || $email === '');

            if ($dataTidakLengkap) {
                throw new Exception('Data edit tidak lengkap.');
            }

            if ($fak_id <= 0 || $prd_id <= 0) {
                throw new Exception('Silakan pilih fakultas dan program studi.');
            }

            $stmt_prodi = mysqli_prepare($conn, "SELECT id FROM lms_admin.prodi WHERE id = ? AND fakultas_id = ?");
            mysqli_stmt_bind_param($stmt_prodi, 'ii', $prd_id, $fak_id);
            mysqli_stmt_execute($stmt_prodi);
            $res_prodi = mysqli_stmt_get_result($stmt_prodi);
            $cekProdi = mysqli_fetch_assoc($res_prodi);
            mysqli_stmt_close($stmt_prodi);

            if (!$cekProdi) {
                throw new Exception('Program studi tidak sesuai dengan fakultas yang dipilih.');
            }

            $passwordDiisi = ($pass !== '');

            if ($passwordDiisi) {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $sql_upd = "UPDATE {$tabel} SET {$kolom_id} = ?, nama = ?, email = ?, fakultas_id = ?, prodi_id = ?, password = ? WHERE id = ?";
                $stmt_upd = mysqli_prepare($conn, $sql_upd);
                mysqli_stmt_bind_param($stmt_upd, 'sssiisi', $no_id, $nama, $email, $fak_id, $prd_id, $hash, $id);
                mysqli_stmt_execute($stmt_upd);
                mysqli_stmt_close($stmt_upd);
            } else {
                $sql_upd = "UPDATE {$tabel} SET {$kolom_id} = ?, nama = ?, email = ?, fakultas_id = ?, prodi_id = ? WHERE id = ?";
                $stmt_upd = mysqli_prepare($conn, $sql_upd);
                mysqli_stmt_bind_param($stmt_upd, 'sssiii', $no_id, $nama, $email, $fak_id, $prd_id, $id);
                mysqli_stmt_execute($stmt_upd);
                mysqli_stmt_close($stmt_upd);
            }

            flash('Akun berhasil diperbarui.');
        } elseif ($aksi === 'del') {
            $id = (int) ($_POST['i'] ?? 0);

            if ($id <= 0) {
                throw new Exception('ID akun tidak valid.');
            }

            $stmt_del = mysqli_prepare($conn, "DELETE FROM {$tabel} WHERE id = ?");
            mysqli_stmt_bind_param($stmt_del, 'i', $id);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);

            flash('Akun berhasil dihapus.');
        }
    } catch (Exception $ex) {
        flash($ex->getMessage());
    }

    go('admin/akun.php?t=' . $jenis);
}

$id_edit = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$data_edit = null;

if ($id_edit > 0) {
    $stmt_edit = mysqli_prepare($conn, "SELECT * FROM {$tabel} WHERE id = ?");
    mysqli_stmt_bind_param($stmt_edit, 'i', $id_edit);
    mysqli_stmt_execute($stmt_edit);
    $res_edit = mysqli_stmt_get_result($stmt_edit);
    $data_edit = mysqli_fetch_assoc($res_edit);
    mysqli_stmt_close($stmt_edit);
}

$buka_form = false;

if ($data_edit !== null) {
    $buka_form = true;
} elseif (isset($_GET['new']) && $_GET['new'] === '1') {
    $buka_form = true;
}

$daftar_fak = [];
$res_fak = mysqli_query($conn, "SELECT id, nama FROM lms_admin.fakultas ORDER BY nama ASC");
while ($row = mysqli_fetch_assoc($res_fak)) {
    $daftar_fak[] = $row;
}

$daftar_prodi = [];
$res_prodi_all = mysqli_query($conn, "SELECT id, fakultas_id, nama FROM lms_admin.prodi ORDER BY nama ASC");
while ($row = mysqli_fetch_assoc($res_prodi_all)) {
    $daftar_prodi[] = $row;
}

$map_fak = [];
foreach ($daftar_fak as $f) {
    $map_fak[(int) $f['id']] = $f['nama'];
}

$map_prodi = [];
foreach ($daftar_prodi as $p) {
    $map_prodi[(int) $p['id']] = $p['nama'];
}

$daftar_akun = [];
$res_akun = mysqli_query($conn, "SELECT * FROM {$tabel} ORDER BY id DESC");
while ($row = mysqli_fetch_assoc($res_akun)) {
    $daftar_akun[] = $row;
}

$val_id     = $data_edit['id'] ?? '';
$val_no_id  = $data_edit[$kolom_id] ?? '';
$val_nama   = $data_edit['nama'] ?? '';
$val_email  = $data_edit['email'] ?? '';
$val_fak_id = 0;
$val_prd_id = 0;

if (isset($data_edit['fakultas_id'])) {
    $val_fak_id = (int) $data_edit['fakultas_id'];
}

if (isset($data_edit['prodi_id'])) {
    $val_prd_id = (int) $data_edit['prodi_id'];
}

// Memanggil file CSS eksternal
top($judul_hal, 'admin/akun.php?t=' . $jenis, false, ['akun.css']);
?>

<div class="ak-wrap">
    <div class="ak-top">
        <h1><?php echo e($judul_hal); ?></h1>
        <a class="ak-btn ak-btn-primary" href="akun.php?t=<?php echo e($jenis); ?>&new=1">Tambah <?php echo e($judul_hal); ?></a>
    </div>

    <?php if ($buka_form) { ?>
    <div class="ak-card">
        <h2 style="margin: 0 0 20px 0; font-size: 16px; color: #1b365d;"><?php echo $data_edit ? 'Edit' : 'Tambah'; ?> <?php echo e($judul_hal); ?></h2>
        
        <form method="post" action="akun.php?t=<?php echo e($jenis); ?>">
            <?php echo csrf(); ?>
            <input type="hidden" name="a" value="<?php echo $data_edit ? 'upd' : 'add'; ?>" />
            <input type="hidden" name="i" value="<?php echo e($val_id); ?>" />
            
            <div class="ak-grid">
                <div class="ak-field">
                    <label><?php echo e($label_id); ?></label>
                    <input type="text" name="id_no" value="<?php echo e($val_no_id); ?>" required="required" />
                </div>
                <div class="ak-field">
                    <label>Nama</label>
                    <input type="text" name="nama" value="<?php echo e($val_nama); ?>" required="required" />
                </div>
            </div>

            <div class="ak-field">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo e($val_email); ?>" required="required" />
            </div>
            
            <div class="ak-grid">
                <div class="ak-field">
                    <label>Fakultas</label>
                    <select id="akun_fak" name="fakultas_id">
                        <option value="0">-- Pilih Fakultas --</option>
                        <?php foreach ($daftar_fak as $f) { ?>
                            <?php
                            $f_id = (int) $f['id'];
                            if ($f_id === $val_fak_id) {
                                $sel = ' selected="selected"';
                            } else {
                                $sel = '';
                            }
                            ?>
                            <option value="<?php echo $f_id; ?>"<?php echo $sel; ?>><?php echo e($f['nama']); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="ak-field">
                    <label>Prodi</label>
                    <select id="akun_prodi" name="prodi_id">
                        <option value="0">-- Pilih Prodi --</option>
                        <?php foreach ($daftar_prodi as $p) { ?>
                            <?php
                            $p_id  = (int) $p['id'];
                            $p_fak = (int) $p['fakultas_id'];
                            if ($p_id === $val_prd_id) {
                                $sel = ' selected="selected"';
                            } else {
                                $sel = '';
                            }
                            ?>
                            <option value="<?php echo $p_id; ?>" data-fak="<?php echo $p_fak; ?>"<?php echo $sel; ?>><?php echo e($p['nama']); ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>
            
            <div class="ak-field">
                <label>Password</label>
                <input type="password" name="pass" <?php echo $data_edit ? '' : 'required="required"'; ?> placeholder="<?php echo $data_edit ? 'Kosongkan jika tidak ingin mengubah password' : ''; ?>" />
            </div>
            
            <div style="margin-top: 20px; display: flex; gap: 10px;">
                <button type="submit" class="ak-btn ak-btn-primary">Simpan</button>
                <a class="ak-btn" href="akun.php?t=<?php echo e($jenis); ?>">Batal</a>
            </div>
        </form>
    </div>
    <?php } ?>

    <div class="ak-panel">
        <h2 style="margin: 0 0 16px 0; font-size: 16px; color: #111827;">Daftar <?php echo e($label_btn); ?></h2>
        <table class="ak-table">
            <thead>
                <tr>
                    <th><?php echo e($label_id); ?></th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Fakultas</th>
                    <th>Prodi</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftar_akun as $r) { ?>
                    <?php
                    $inisial  = ini($r['nama'] ?? '');
                    $f_id     = 0;
                    $p_id     = 0;

                    if (isset($r['fakultas_id'])) {
                        $f_id = (int) $r['fakultas_id'];
                    }

                    if (isset($r['prodi_id'])) {
                        $p_id = (int) $r['prodi_id'];
                    }

                    $fak_nama = '';
                    if (isset($map_fak[$f_id])) {
                        $fak_nama = $map_fak[$f_id];
                    }

                    $prd_nama = '';
                    if (isset($map_prodi[$p_id])) {
                        $prd_nama = $map_prodi[$p_id];
                    }

                    $umur_val = $r['umur'] ?? '-';
                    
                    $gen_val = '-';
                    if (isset($r['jk'])) {
                        $gen_val = $r['jk'];
                    } elseif (isset($r['gender'])) {
                        $gen_val = $r['gender'];
                    }

                    $link_ed = 'akun.php?t=' . $jenis . '&edit=' . (int) $r['id'];
                    ?>
                    <tr class="row"
                        data-pk="<?php echo (int) $r['id']; ?>"
                        data-id="<?php echo e($r[$kolom_id] ?? ''); ?>"
                        data-ini="<?php echo e($inisial); ?>"
                        data-nama="<?php echo e($r['nama'] ?? ''); ?>"
                        data-fak="<?php echo e($fak_nama); ?>"
                        data-prodi="<?php echo e($prd_nama); ?>"
                        data-umur="<?php echo e($umur_val); ?>"
                        data-gen="<?php echo e($gen_val); ?>"
                        data-edit="<?php echo e($link_ed); ?>">
                        <td>
                            <span style="display:flex; align-items:center;">
                                <span class="ak-av"><?php echo e($inisial); ?></span>
                                <?php echo e($r[$kolom_id] ?? ''); ?>
                            </span>
                        </td>
                        <td style="font-weight:600; color:#111827;"><?php echo e($r['nama'] ?? ''); ?></td>
                        <td><?php echo e($r['email'] ?? ''); ?></td>
                        <td><?php echo e($fak_nama); ?></td>
                        <td><?php echo e($prd_nama); ?></td>
                        <td style="text-align: right; white-space: nowrap;">
                            <a class="ak-btn-xs ak-btn-edit" style="text-decoration:none;" href="<?php echo e($link_ed); ?>">Edit</a>
                            
                            <form method="post" action="akun.php?t=<?php echo e($jenis); ?>" style="display:inline">
                                <?php echo csrf(); ?>
                                <input type="hidden" name="a" value="del" />
                                <input type="hidden" name="i" value="<?php echo (int) $r['id']; ?>" />
                                <button class="ak-btn-xs ak-btn-hapus" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <aside class="ak-detail" id="detail" style="display:none">
        <span id="d_id"></span>
        <p class="ak-big" id="d_av"></p>
        <b id="d_nama"></b><br />
        <small class="mut" id="d_sub"></small><br /><br />
        
        <a id="d_edit" class="ak-btn ak-btn-primary" style="text-decoration:none;" href="#">Edit</a>
        
        <form method="post" action="akun.php?t=<?php echo e($jenis); ?>" style="display:inline">
            <?php echo csrf(); ?>
            <input type="hidden" name="a" value="del" />
            <input type="hidden" id="d_i" name="i" value="" />
            <button class="ak-btn-xs ak-btn-hapus" type="submit" style="padding: 7px 14px; border:none; cursor:pointer;">Hapus</button>
        </form>
        
        <dl>
            <dt>Fakultas</dt><dd id="d_fak"></dd>
            <dt>Prodi</dt><dd id="d_prodi"></dd>
            <dt>Umur</dt><dd id="d_umur"></dd>
            <dt>Jenis Kelamin</dt><dd id="d_gen"></dd>
        </dl>
    </aside>
</div>

<?php
bottom();
?>