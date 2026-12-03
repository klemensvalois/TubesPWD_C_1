<?php
require '../config.php';
need('admin');
require '../includes/layout.php';

$conn = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();

    $post = $_POST;
    $aksi = $post['a'] ?? '';

    try {
        if ($aksi === 'add') {
            $kode  = trim($post['kode'] ?? '');
            $nama  = trim($post['nama'] ?? '');
            $fakId = (int) ($post['fakultas_id'] ?? 0);
            $prdId = (int) ($post['prodi_id'] ?? 0);
            $dsnId = (int) ($post['dosen'] ?? 0);
            $ta    = trim($post['ta'] ?? '');

            if ($kode === '' || $nama === '') {
                throw new Exception('Kode dan nama mata kuliah wajib diisi.');
            }

            if ($fakId <= 0 || $prdId <= 0) {
                throw new Exception('Silakan pilih fakultas dan program studi untuk kelas ini.');
            }

            $stmt_prodi = mysqli_prepare($conn, "SELECT id FROM lms_admin.prodi WHERE id = ? AND fakultas_id = ?");
            mysqli_stmt_bind_param($stmt_prodi, 'ii', $prdId, $fakId);
            mysqli_stmt_execute($stmt_prodi);
            $res_prodi = mysqli_stmt_get_result($stmt_prodi);
            $cekProdi = mysqli_fetch_assoc($res_prodi);
            mysqli_stmt_close($stmt_prodi);

            if (!$cekProdi) {
                throw new Exception('Program studi tidak sesuai dengan fakultas yang dipilih.');
            }

            $stmt_add = mysqli_prepare($conn, "INSERT INTO lms_admin.kelas(kode, nama, dosen_id, fakultas_id, prodi_id, tahun_ajaran) VALUES(?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_add, 'ssiiis', $kode, $nama, $dsnId, $fakId, $prdId, $ta);
            mysqli_stmt_execute($stmt_add);
            mysqli_stmt_close($stmt_add);

        } elseif ($aksi === 'upd') {
            $id    = (int) ($post['i'] ?? 0);
            $kode  = trim($post['kode'] ?? '');
            $nama  = trim($post['nama'] ?? '');
            $fakId = (int) ($post['fakultas_id'] ?? 0);
            $prdId = (int) ($post['prodi_id'] ?? 0);
            $dsnId = (int) ($post['dosen'] ?? 0);
            $ta    = trim($post['ta'] ?? '');

            if ($id <= 0 || $kode === '' || $nama === '') {
                throw new Exception('Data edit tidak lengkap.');
            }

            $stmt_upd = mysqli_prepare($conn, "UPDATE lms_admin.kelas SET kode = ?, nama = ?, dosen_id = ?, fakultas_id = ?, prodi_id = ?, tahun_ajaran = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_upd, 'ssiiisi', $kode, $nama, $dsnId, $fakId, $prdId, $ta, $id);
            mysqli_stmt_execute($stmt_upd);
            mysqli_stmt_close($stmt_upd);

        } elseif ($aksi === 'addfak') {
            $namaFak = trim($post['nama'] ?? '');

            if ($namaFak === '') {
                throw new Exception('Nama fakultas tidak boleh kosong.');
            }

            $stmt = mysqli_prepare($conn, "INSERT INTO lms_admin.fakultas(nama) VALUES(?)");
            mysqli_stmt_bind_param($stmt, 's', $namaFak);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

        } elseif ($aksi === 'updfak') {
            $namaFak = trim($post['nama'] ?? '');

            if ($namaFak === '') {
                throw new Exception('Nama fakultas tidak boleh kosong.');
            }

            $id = (int) $post['i'];
            $stmt = mysqli_prepare($conn, "UPDATE lms_admin.fakultas SET nama = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $namaFak, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

        } elseif ($aksi === 'delfak') {
            $fakId = (int) $post['i'];

            $stmt_cek = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM lms_admin.prodi WHERE fakultas_id = ?");
            mysqli_stmt_bind_param($stmt_cek, 'i', $fakId);
            mysqli_stmt_execute($stmt_cek);
            $res_cek = mysqli_stmt_get_result($stmt_cek);
            $row_cek = mysqli_fetch_assoc($res_cek);
            mysqli_stmt_close($stmt_cek);

            $jmlProdi = (int) $row_cek['total'];

            if ($jmlProdi > 0) {
                throw new Exception('Fakultas tidak bisa dihapus karena masih memiliki program studi.');
            }

            $stmt_del = mysqli_prepare($conn, "DELETE FROM lms_admin.fakultas WHERE id = ?");
            mysqli_stmt_bind_param($stmt_del, 'i', $fakId);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);

        } elseif ($aksi === 'addprodi') {
            $fakId     = (int) ($post['fak'] ?? 0);
            $namaProdi = trim($post['nama'] ?? '');

            if ($fakId <= 0 || $namaProdi === '') {
                throw new Exception('Pilih fakultas dan isi nama prodi terlebih dahulu.');
            }

            $stmt = mysqli_prepare($conn, "INSERT INTO lms_admin.prodi(fakultas_id, nama) VALUES(?, ?)");
            mysqli_stmt_bind_param($stmt, 'is', $fakId, $namaProdi);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

        } elseif ($aksi === 'updprodi') {
            $fakId     = (int) ($post['fak'] ?? 0);
            $namaProdi = trim($post['nama'] ?? '');
            $id        = (int) $post['i'];

            if ($fakId <= 0 || $namaProdi === '') {
                throw new Exception('Pilih fakultas dan isi nama prodi terlebih dahulu.');
            }

            $stmt = mysqli_prepare($conn, "UPDATE lms_admin.prodi SET fakultas_id = ?, nama = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'isi', $fakId, $namaProdi, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

        } elseif ($aksi === 'delprodi') {
            $prodiId = (int) $post['i'];

            $stmt_mhs = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM lms_mahasiswa.mahasiswa WHERE prodi_id = ?");
            mysqli_stmt_bind_param($stmt_mhs, 'i', $prodiId);
            mysqli_stmt_execute($stmt_mhs);
            $res_mhs = mysqli_stmt_get_result($stmt_mhs);
            $row_mhs = mysqli_fetch_assoc($res_mhs);
            mysqli_stmt_close($stmt_mhs);
            $jmlMhs = (int) $row_mhs['total'];

            $stmt_dsn = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM lms_dosen.dosen WHERE prodi_id = ?");
            mysqli_stmt_bind_param($stmt_dsn, 'i', $prodiId);
            mysqli_stmt_execute($stmt_dsn);
            $res_dsn = mysqli_stmt_get_result($stmt_dsn);
            $row_dsn = mysqli_fetch_assoc($res_dsn);
            mysqli_stmt_close($stmt_dsn);
            $jmlDsn = (int) $row_dsn['total'];

            $stmt_kls = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM lms_admin.kelas WHERE prodi_id = ?");
            mysqli_stmt_bind_param($stmt_kls, 'i', $prodiId);
            mysqli_stmt_execute($stmt_kls);
            $res_kls = mysqli_stmt_get_result($stmt_kls);
            $row_kls = mysqli_fetch_assoc($res_kls);
            mysqli_stmt_close($stmt_kls);
            $jmlKls = (int) $row_kls['total'];

            if ($jmlMhs > 0 || $jmlDsn > 0 || $jmlKls > 0) {
                throw new Exception('Prodi tidak bisa dihapus karena masih dipakai.');
            }

            $stmt_del = mysqli_prepare($conn, "DELETE FROM lms_admin.prodi WHERE id = ?");
            mysqli_stmt_bind_param($stmt_del, 'i', $prodiId);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);

        } elseif ($aksi === 'del') {
            $id = (int) $post['i'];
            $stmt = mysqli_prepare($conn, "DELETE FROM lms_admin.kelas WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

        } elseif ($aksi === 'enroll') {
            $dicari   = trim($post['who']);
            $kelas_id = (int) $post['i'];

            $stmt_mhs = mysqli_prepare($conn, "SELECT id, prodi_id FROM lms_mahasiswa.mahasiswa WHERE npm = ? OR email = ?");
            mysqli_stmt_bind_param($stmt_mhs, 'ss', $dicari, $dicari);
            mysqli_stmt_execute($stmt_mhs);
            $res_mhs = mysqli_stmt_get_result($stmt_mhs);
            $mhs = mysqli_fetch_assoc($res_mhs);
            mysqli_stmt_close($stmt_mhs);

            $stmt_kls = mysqli_prepare($conn, "SELECT COALESCE(k.prodi_id, d.prodi_id) AS prodi_id FROM lms_admin.kelas k LEFT JOIN lms_dosen.dosen d ON d.id = k.dosen_id WHERE k.id = ?");
            mysqli_stmt_bind_param($stmt_kls, 'i', $kelas_id);
            mysqli_stmt_execute($stmt_kls);
            $res_kls = mysqli_stmt_get_result($stmt_kls);
            $kelas = mysqli_fetch_assoc($res_kls);
            mysqli_stmt_close($stmt_kls);

            if (!$mhs) {
                throw new Exception('Mahasiswa tidak ditemukan.');
            }

            if ($kelas && (int) $mhs['prodi_id'] !== (int) $kelas['prodi_id']) {
                throw new Exception('Prodi mahasiswa tidak sesuai dengan prodi kelas.');
            }

            $stmt_enr = mysqli_prepare($conn, "INSERT IGNORE INTO lms_admin.kelas_mhs VALUES(?, ?)");
            mysqli_stmt_bind_param($stmt_enr, 'ii', $kelas_id, $mhs['id']);
            mysqli_stmt_execute($stmt_enr);
            mysqli_stmt_close($stmt_enr);

        } elseif ($aksi === 'unenroll') {
            $kelas_id = (int) $post['i'];
            $mhs_id   = (int) $post['m'];

            $stmt = mysqli_prepare($conn, "DELETE FROM lms_admin.kelas_mhs WHERE kelas_id = ? AND mhs_id = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $kelas_id, $mhs_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        
        flash('Berhasil.');
    } catch (Exception $ex) {
        $pesanDatabase = ($aksi === 'add') ? 'Kode kelas sudah ada di tahun ajaran ini.' : 'Gagal memproses data di database.';
        
        if ($ex instanceof mysqli_sql_exception) {
            flash($pesanDatabase);
        } else {
            flash($ex->getMessage());
        }
    }

    go('admin/kelas.php');
}

$daftar_dosen = [];
$res_dosen = mysqli_query($conn, "SELECT id, nama FROM lms_dosen.dosen ORDER BY nama");
while ($row = mysqli_fetch_assoc($res_dosen)) {
    $daftar_dosen[] = $row;
}

top('Akademik: Fakultas, Prodi & Kelas', 'admin/kelas.php', false, ['akademik.css']);

$daftar_fak = [];
$res_fak = mysqli_query($conn, "SELECT * FROM lms_admin.fakultas ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($res_fak)) {
    $daftar_fak[] = $row;
}

$daftar_prodi = [];
$res_prodi = mysqli_query($conn, "SELECT p.*, f.nama AS nama_fak FROM lms_admin.prodi p LEFT JOIN lms_admin.fakultas f ON f.id = p.fakultas_id ORDER BY p.id ASC");
while ($row = mysqli_fetch_assoc($res_prodi)) {
    $daftar_prodi[] = $row;
}

$id_edit = isset($_GET['edit_kelas']) ? (int) $_GET['edit_kelas'] : 0;
$edit_kelas = null;
if ($id_edit > 0) {
    $stmt_edit = mysqli_prepare($conn, "SELECT * FROM lms_admin.kelas WHERE id = ?");
    mysqli_stmt_bind_param($stmt_edit, 'i', $id_edit);
    mysqli_stmt_execute($stmt_edit);
    $res_edit = mysqli_stmt_get_result($stmt_edit);
    $edit_kelas = mysqli_fetch_assoc($res_edit);
    mysqli_stmt_close($stmt_edit);
}
?>

<div class="akd-wrap">
    <div class="akd-top">
        <h1>Fakultas &amp; Prodi</h1>
    </div>

    <div class="akd-panel">
        <form method="post" action="kelas.php" class="akd-form-row">
            <?php echo csrf(); ?>
            <input type="hidden" name="a" value="addfak" />
            <div class="akd-field">
                <input type="text" name="nama" placeholder="Nama fakultas baru" required="required" />
            </div>
            <button type="submit" class="akd-btn akd-btn-primary" style="background:#e69116; border-color:#e69116; color:#fff;">Tambah fakultas</button>
        </form>
        
        <hr style="border:0; border-top:1px solid #e2e8f0; margin:20px 0;">
        
        <form method="post" action="kelas.php" class="akd-form-row">
            <?php echo csrf(); ?>
            <input type="hidden" name="a" value="addprodi" />
            <div class="akd-field" style="flex:0.5;">
                <select name="fak">
                    <?php foreach ($daftar_fak as $f) { ?>
                        <option value="<?php echo (int) $f['id']; ?>"><?php echo e($f['nama']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="akd-field">
                <input type="text" name="nama" placeholder="Nama prodi baru" required="required" />
            </div>
            <button type="submit" class="akd-btn akd-btn-primary" style="background:#e69116; border-color:#e69116; color:#fff;">Tambah prodi</button>
        </form>
        
        <h2 style="margin-top:30px;">Daftar Fakultas</h2>
        <table class="akd-table">
            <thead>
                <tr>
                    <th style="width:80%;">Nama Fakultas</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftar_fak as $f) { ?>
                    <tr>
                        <td>
                            <form method="post" action="kelas.php" style="display:flex; gap:10px; align-items:center;">
                                <?php echo csrf(); ?>
                                <input type="hidden" name="a" value="updfak" />
                                <input type="hidden" name="i" value="<?php echo (int) $f['id']; ?>" />
                                <input type="text" name="nama" value="<?php echo e($f['nama']); ?>" required="required" style="padding:6px 10px; border:1px solid #cbd3df; border-radius:4px; width:300px;" />
                                <button type="submit" class="akd-btn akd-btn-sm" style="background:#e69116; border-color:#e69116; color:#fff;">Simpan</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="kelas.php" style="display:inline">
                                <?php echo csrf(); ?>
                                <input type="hidden" name="a" value="delfak" />
                                <input type="hidden" name="i" value="<?php echo (int) $f['id']; ?>" />
                                <button class="akd-btn akd-btn-sm akd-btn-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        
        <h2 style="margin-top:30px;">Daftar Prodi</h2>
        <table class="akd-table">
            <thead>
                <tr>
                    <th style="width:30%;">Fakultas</th>
                    <th style="width:50%;">Nama Prodi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftar_prodi as $p) { ?>
                    <tr>
                        <td><?php echo e($p['nama_fak'] ?? ''); ?></td>
                        <td>
                            <form method="post" action="kelas.php" style="display:flex; gap:10px; align-items:center;">
                                <?php echo csrf(); ?>
                                <input type="hidden" name="a" value="updprodi" />
                                <input type="hidden" name="i" value="<?php echo (int) $p['id']; ?>" />
                                <select name="fak" style="padding:6px 10px; border:1px solid #cbd3df; border-radius:4px;">
                                    <?php foreach ($daftar_fak as $f) { ?>
                                        <?php
                                        if ((int) $f['id'] === (int) $p['fakultas_id']) {
                                            $sel = ' selected="selected"';
                                        } else {
                                            $sel = '';
                                        }
                                        ?>
                                        <option value="<?php echo (int) $f['id']; ?>"<?php echo $sel; ?>><?php echo e($f['nama']); ?></option>
                                    <?php } ?>
                                </select>
                                <input type="text" name="nama" value="<?php echo e($p['nama']); ?>" required="required" style="padding:6px 10px; border:1px solid #cbd3df; border-radius:4px; width:200px;" />
                                <button type="submit" class="akd-btn akd-btn-sm" style="background:#e69116; border-color:#e69116; color:#fff;">Simpan</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="kelas.php" style="display:inline">
                                <?php echo csrf(); ?>
                                <input type="hidden" name="a" value="delprodi" />
                                <input type="hidden" name="i" value="<?php echo (int) $p['id']; ?>" />
                                <button class="akd-btn akd-btn-sm akd-btn-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="akd-top" style="margin-top:40px;">
        <h1>Kelas</h1>
    </div>

    <div class="akd-panel">
        <h2><?php echo $edit_kelas ? 'Edit Kelas' : 'Buat kelas'; ?></h2>
        <form method="post" action="kelas.php">
            <?php echo csrf(); ?>
            <input type="hidden" name="a" value="<?php echo $edit_kelas ? 'upd' : 'add'; ?>" />
            <?php if ($edit_kelas) { ?>
                <input type="hidden" name="i" value="<?php echo (int) $edit_kelas['id']; ?>" />
            <?php } ?>
            <div class="akd-form-row">
                <div class="akd-field">
                    <label>Kode</label>
                    <input type="text" name="kode" value="<?php echo $edit_kelas ? e($edit_kelas['kode']) : ''; ?>" required="required" />
                </div>
                <div class="akd-field">
                    <label>Nama mata kuliah</label>
                    <input type="text" name="nama" value="<?php echo $edit_kelas ? e($edit_kelas['nama']) : ''; ?>" required="required" />
                </div>
            </div>
            <div class="akd-form-row">
                <div class="akd-field">
                    <label>Fakultas</label>
                    <select id="kls_fak" name="fakultas_id">
                        <option value="0">-- Pilih Fakultas --</option>
                        <?php foreach ($daftar_fak as $f) { ?>
                            <option value="<?php echo (int) $f['id']; ?>" <?php echo ($edit_kelas && $edit_kelas['fakultas_id'] == $f['id']) ? 'selected' : ''; ?>><?php echo e($f['nama']); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="akd-field">
                    <label>Prodi</label>
                    <select id="kls_prodi" name="prodi_id">
                        <option value="0">-- Pilih Prodi --</option>
                        <?php foreach ($daftar_prodi as $p) { ?>
                            <option value="<?php echo (int) $p['id']; ?>" data-fak="<?php echo (int) $p['fakultas_id']; ?>" <?php echo ($edit_kelas && $edit_kelas['prodi_id'] == $p['id']) ? 'selected' : ''; ?>><?php echo e($p['nama']); ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>
            <div class="akd-form-row">
                <div class="akd-field">
                    <label>Dosen</label>
                    <select name="dosen">
                        <?php foreach ($daftar_dosen as $d) { ?>
                            <option value="<?php echo (int) $d['id']; ?>" <?php echo ($edit_kelas && $edit_kelas['dosen_id'] == $d['id']) ? 'selected' : ''; ?>><?php echo e($d['nama']); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="akd-field">
                    <label>Tahun ajaran</label>
                    <input type="text" name="ta" value="<?php echo $edit_kelas ? e($edit_kelas['tahun_ajaran']) : 'Gasal TA 2026-2027'; ?>" />
                </div>
            </div>
            <button type="submit" class="akd-btn akd-btn-primary" style="background:#e69116; border-color:#e69116; color:#fff;"><?php echo $edit_kelas ? 'Simpan Perubahan' : 'Buat'; ?></button>
            <?php if ($edit_kelas) { ?>
                <a href="kelas.php" class="akd-btn" style="background:#f3f5f8; color:#1b365d; text-decoration:none; margin-left:8px;">Batal</a>
            <?php } ?>
        </form>
    </div>

    <?php
    $daftar_kelas = [];
    $res_kelas = mysqli_query($conn, "SELECT k.*, d.nama AS dosen, f.nama AS nama_fak, p.nama AS nama_prodi FROM lms_admin.kelas k LEFT JOIN lms_dosen.dosen d ON d.id = k.dosen_id LEFT JOIN lms_admin.fakultas f ON f.id = k.fakultas_id LEFT JOIN lms_admin.prodi p ON p.id = k.prodi_id ORDER BY k.id DESC");
    while ($row = mysqli_fetch_assoc($res_kelas)) {
        $daftar_kelas[] = $row;
    }

    foreach ($daftar_kelas as $k) {
        $peserta = [];
        $stmt_peserta = mysqli_prepare($conn, "SELECT m.id, m.npm, m.nama FROM lms_admin.kelas_mhs km JOIN lms_mahasiswa.mahasiswa m ON m.id = km.mhs_id WHERE km.kelas_id = ?");
        mysqli_stmt_bind_param($stmt_peserta, 'i', $k['id']);
        mysqli_stmt_execute($stmt_peserta);
        $res_peserta = mysqli_stmt_get_result($stmt_peserta);
        while ($row = mysqli_fetch_assoc($res_peserta)) {
            $peserta[] = $row;
        }
        mysqli_stmt_close($stmt_peserta);

        $n_peserta = count($peserta);
    ?>
        <div class="akd-card">
            <div class="akd-card-head">
                <div>
                    <h3 class="akd-card-title"><?php echo e($k['kode'] . ' - ' . $k['nama']); ?></h3>
                    <p class="akd-card-sub"><?php echo e($k['tahun_ajaran']); ?> &middot; Dosen: <?php echo e($k['dosen'] ?? '-'); ?></p>
                    <p class="akd-card-sub"><?php echo e($k['nama_fak'] ?? '-'); ?> &middot; <?php echo e($k['nama_prodi'] ?? '-'); ?></p>
                    <div style="margin-top:10px; display:flex; gap:8px;">
                        <form method="post" action="kelas.php" style="display:inline;">
                            <?php echo csrf(); ?>
                            <input type="hidden" name="a" value="del" />
                            <input type="hidden" name="i" value="<?php echo (int) $k['id']; ?>" />
                            <button class="akd-btn akd-btn-sm akd-btn-danger" type="submit" onclick="return confirm('Hapus kelas ini?')">Hapus kelas</button>
                        </form>
                        <a href="kelas.php?edit_kelas=<?php echo (int) $k['id']; ?>" class="akd-btn akd-btn-sm" style="background:#e69116; border-color:#e69116; color:#fff; text-decoration:none;">Edit kelas</a>
                    </div>
                </div>
            </div>
            
            <form method="post" action="kelas.php" class="akd-inline-form">
                <?php echo csrf(); ?>
                <input type="hidden" name="a" value="enroll" />
                <input type="hidden" name="i" value="<?php echo (int) $k['id']; ?>" />
                <input type="text" name="who" placeholder="NPM / email mahasiswa" />
                <button type="submit" class="akd-btn" style="background:#e69116; border-color:#e69116; color:#fff;">Daftarkan</button>
            </form>
            
            <?php if ($n_peserta > 0) { ?>
                <table class="akd-table" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>NPM</th>
                            <th>Nama</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($peserta as $m) { ?>
                            <tr>
                                <td><?php echo e($m['npm']); ?></td>
                                <td><?php echo e($m['nama']); ?></td>
                                <td>
                                    <form method="post" action="kelas.php" style="display:inline">
                                        <?php echo csrf(); ?>
                                        <input type="hidden" name="a" value="unenroll" />
                                        <input type="hidden" name="i" value="<?php echo (int) $k['id']; ?>" />
                                        <input type="hidden" name="m" value="<?php echo (int) $m['id']; ?>" />
                                        <button class="akd-btn akd-btn-sm akd-btn-danger" type="submit">Keluarkan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } else { ?>
                <p style="margin:10px 0 0 0; font-size:13px; color:#6b7280;">Belum ada mahasiswa terdaftar.</p>
            <?php } ?>
        </div>
    <?php
    }
    ?>
</div>

<?php
bottom();
?>