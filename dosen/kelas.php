<?php
require '../config.php';
need('dosen');
require '../includes/layout.php';

$id_dosen = $_SESSION['u']['id'];
$id_kelas = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$kelas = q("SELECT * FROM lms_admin.kelas WHERE id=? AND dosen_id=?", [$id_kelas, $id_dosen])->fetch();
if (!$kelas) {
    $kelas = q("SELECT * FROM lms_admin.kelas WHERE dosen_id=? ORDER BY id DESC LIMIT 1", [$id_dosen])->fetch();
    $id_kelas = $kelas ? (int) $kelas['id'] : 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kelas) {
    chk();
    $aksi = $_POST['a'] ?? '';
    $week = max(1, (int) ($_POST['week'] ?? 1));
    $jml_now = max(1, (int) ($kelas['jml_week'] ?? 1));
    $dir = dirname(__DIR__) . '/uploads/materi';

    if ($aksi === 'addweek') {
        q("UPDATE lms_admin.kelas SET jml_week = jml_week + 1 WHERE id=? AND dosen_id=?", [$id_kelas, $id_dosen]);
        flash('Week baru ditambahkan.');
    } elseif ($aksi === 'delweek') {
        if ($jml_now <= 1) {
            flash('Minimal harus ada 1 week.');
        } else {
            $m_cek = q("SELECT COUNT(*) c FROM lms_dosen.materi WHERE kelas_id=? AND dosen_id=? AND week=?", [$id_kelas, $id_dosen, $jml_now])->fetch()['c'];
            $t_cek = q("SELECT COUNT(*) c FROM lms_dosen.tugas WHERE kelas_id=? AND dosen_id=? AND week=?", [$id_kelas, $id_dosen, $jml_now])->fetch()['c'];
            if ((int) $m_cek > 0 || (int) $t_cek > 0) {
                flash('Week ' . $jml_now . ' masih ada isinya.');
            } else {
                q("UPDATE lms_admin.kelas SET jml_week = jml_week - 1 WHERE id=? AND dosen_id=?", [$id_kelas, $id_dosen]);
                flash('Week ' . $jml_now . ' dihapus.');
            }
        }
    } elseif ($aksi === 'addmateri') {
        $judul = trim($_POST['judul'] ?? '');
        $isi   = trim($_POST['isi'] ?? '');
        if ($judul === '') {
            flash('Judul materi wajib diisi.');
        } else {
            $ext      = '';
            $err_file = isset($_FILES['berkas']['error']) ? (int) $_FILES['berkas']['error'] : UPLOAD_ERR_NO_FILE;
            $ada_file = ($err_file !== UPLOAD_ERR_NO_FILE && !empty($_FILES['berkas']['name']));

            if ($ada_file) {
                if ($err_file !== UPLOAD_ERR_OK) {
                    flash('Gagal mengunggah file. Pastikan ukuran tidak melebihi batas server.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                if ((int) $_FILES['berkas']['size'] > 20 * 1024 * 1024) {
                    flash('Ukuran file maksimal 20 MB.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                $ext   = strtolower(pathinfo($_FILES['berkas']['name'], PATHINFO_EXTENSION));
                $boleh = [
                    'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'md',
                    'ppt', 'pptx', 'odp', 'xls', 'xlsx', 'ods', 'csv', 'json', 'xml', 'sql',
                    'jpg', 'jpeg', 'png', 'gif', 'webp', 'drawio',
                    'mp4', 'webm', 'mkv', 'mp3', 'wav', 'm4a',
                    'zip', 'rar', '7z', 'tar', 'gz',
                    'c', 'cpp', 'h', 'py', 'java', 'css', 'pkt', 'psd', 'ai', 'fig'
                ];
                if ($ext === '' || !in_array($ext, $boleh, true)) {
                    flash('Format file .' . $ext . ' tidak diizinkan demi keamanan. Kompres file kode web (.php/.html/.js) ke .zip.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
            }

            q("INSERT INTO lms_dosen.materi(kelas_id, dosen_id, week, judul, isi) VALUES(?, ?, ?, ?, ?)", [$id_kelas, $id_dosen, $week, $judul, $isi]);
            $id_baru = (int) q("SELECT LAST_INSERT_ID() AS id")->fetch()['id'];
            if ($ada_file && $id_baru > 0) {
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                move_uploaded_file($_FILES['berkas']['tmp_name'], $dir . '/m_' . $id_baru . '.' . $ext);
            }
            flash('Materi ditambahkan ke Week ' . $week . '.');
        }
    } elseif ($aksi === 'updmateri') {
        $id_m  = (int) ($_POST['i'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $isi   = trim($_POST['isi'] ?? '');

        $cek_m = q("SELECT id FROM lms_dosen.materi WHERE id=? AND kelas_id=? AND dosen_id=?", [$id_m, $id_kelas, $id_dosen])->fetch();
        if (!$cek_m || $judul === '') {
            flash('Data materi atau judul tidak valid.');
        } else {
            $ext      = '';
            $err_file = isset($_FILES['berkas']['error']) ? (int) $_FILES['berkas']['error'] : UPLOAD_ERR_NO_FILE;
            $ada_file = ($err_file !== UPLOAD_ERR_NO_FILE && !empty($_FILES['berkas']['name']));

            if ($ada_file) {
                if ($err_file !== UPLOAD_ERR_OK) {
                    flash('Gagal mengunggah file baru. Pastikan ukuran tidak melebihi batas upload server.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                if ((int) $_FILES['berkas']['size'] > 20 * 1024 * 1024) {
                    flash('Ukuran file maksimal 20 MB.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
                $ext   = strtolower(pathinfo($_FILES['berkas']['name'], PATHINFO_EXTENSION));
                $boleh = [
                    'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'md',
                    'ppt', 'pptx', 'odp', 'xls', 'xlsx', 'ods', 'csv', 'json', 'xml', 'sql',
                    'jpg', 'jpeg', 'png', 'gif', 'webp', 'drawio',
                    'mp4', 'webm', 'mkv', 'mp3', 'wav', 'm4a',
                    'zip', 'rar', '7z', 'tar', 'gz',
                    'c', 'cpp', 'h', 'py', 'java', 'css', 'pkt', 'psd', 'ai', 'fig'
                ];
                if ($ext === '' || !in_array($ext, $boleh, true)) {
                    flash('Format file .' . $ext . ' tidak diizinkan demi keamanan. Kompres file kode web (.php/.html/.js) ke .zip.');
                    go('dosen/kelas.php?id=' . $id_kelas);
                }
            }

            q("UPDATE lms_dosen.materi SET judul=?, isi=? WHERE id=? AND kelas_id=? AND dosen_id=?",
              [$judul, $isi, $id_m, $id_kelas, $id_dosen]);

            if ($ada_file) {
                // Hapus file lampiran lama (misal m_3.pdf) sebelum menyimpan file baru (misal m_3.jpg)
                $lama = glob($dir . '/m_' . $id_m . '.*');
                if ($lama) {
                    for ($k = 0; $k < count($lama); $k++) {
                        if (is_file($lama[$k])) {
                            unlink($lama[$k]);
                        }
                    }
                }
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                move_uploaded_file($_FILES['berkas']['tmp_name'], $dir . '/m_' . $id_m . '.' . $ext);
            }

            flash('Materi berhasil diperbarui.');
            go('dosen/kelas.php?id=' . $id_kelas . '&buka_m=' . $id_m);
        }
    } elseif ($aksi === 'delmateri') {
        $id_m  = (int) ($_POST['i'] ?? 0);
        $cek_m = q("SELECT id FROM lms_dosen.materi WHERE id=? AND kelas_id=? AND dosen_id=?", [$id_m, $id_kelas, $id_dosen])->fetch();
        if ($cek_m) {
            $lama = glob($dir . '/m_' . $id_m . '.*');
            if ($lama) {
                for ($k = 0; $k < count($lama); $k++) {
                    if (is_file($lama[$k])) {
                        unlink($lama[$k]);
                    }
                }
            }
            q("DELETE FROM lms_dosen.materi WHERE id=? AND dosen_id=?", [$id_m, $id_dosen]);
            flash('Materi dihapus.');
        } else {
            flash('Materi tidak ditemukan.');
        }
    } elseif ($aksi === 'addtugas') {
        $judul = trim($_POST['judul'] ?? '');
        $desc  = trim($_POST['desc'] ?? '');
        $ts_dl = strtotime($_POST['dl'] ?? '');
        if ($judul === '' || !$ts_dl) {
            flash('Judul dan deadline wajib diisi.');
        } else {
            q("INSERT INTO lms_dosen.tugas(kelas_id, dosen_id, week, judul, deskripsi, deadline) VALUES(?, ?, ?, ?, ?, ?)", [$id_kelas, $id_dosen, $week, $judul, $desc, date('Y-m-d H:i:s', $ts_dl)]);
            flash('Tugas ditambahkan ke Week ' . $week . '.');
        }
    } elseif ($aksi === 'updtugas') {
        $id_t  = (int) ($_POST['i'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $desc  = trim($_POST['desc'] ?? '');
        $ts_dl = strtotime($_POST['dl'] ?? '');
        if ($judul === '' || !$ts_dl) {
            flash('Judul dan deadline wajib diisi.');
        } else {
            q("UPDATE lms_dosen.tugas SET judul=?, deskripsi=?, deadline=? WHERE id=? AND kelas_id=? AND dosen_id=?",
              [$judul, $desc, date('Y-m-d H:i:s', $ts_dl), $id_t, $id_kelas, $id_dosen]);
            flash('Tugas diperbarui.');
            go('dosen/kelas.php?id=' . $id_kelas . '&buka_t=' . $id_t);
        }
    } elseif ($aksi === 'deltugas') {
        q("DELETE FROM lms_dosen.tugas WHERE id=? AND dosen_id=?", [(int) ($_POST['i'] ?? 0), $id_dosen]);
        flash('Tugas dihapus.');
    } elseif ($aksi === 'ext') {
        $id_tugas = (int) ($_POST['i'] ?? 0);
        $ts_dl    = strtotime($_POST['dl'] ?? '');
        $dicari   = trim($_POST['who'] ?? '');
        $alasan   = trim($_POST['alasan'] ?? '');

        $tugas = q("SELECT id FROM lms_dosen.tugas WHERE id=? AND kelas_id=? AND dosen_id=?", [$id_tugas, $id_kelas, $id_dosen])->fetch();
        if (!$tugas || !$ts_dl || $dicari === '') {
            flash('Data perpanjangan tidak valid.');
        } else {
            $mhs = q("SELECT m.id
                      FROM lms_mahasiswa.mahasiswa m
                      JOIN lms_admin.kelas_mhs km ON km.mhs_id = m.id
                      WHERE km.kelas_id = ? AND (m.npm = ? OR m.email = ?)", [$id_kelas, $dicari, $dicari])->fetch();
            if (!$mhs) {
                flash('Mahasiswa tidak ditemukan atau tidak terdaftar di kelas ini.');
            } else {
                q("INSERT INTO lms_dosen.perpanjangan(tugas_id, mhs_id, deadline_baru, alasan) VALUES(?, ?, ?, ?)",
                  [$id_tugas, (int) $mhs['id'], date('Y-m-d H:i:s', $ts_dl), $alasan]);
                flash('Waktu tambahan berhasil diberikan.');
            }
        }
        go('dosen/kelas.php?id=' . $id_kelas . '&buka_t=' . $id_tugas);
    } elseif ($aksi === 'delext') {
        $id_ext = (int) ($_POST['i'] ?? 0);
        $row_ext = q("SELECT p.tugas_id FROM lms_dosen.perpanjangan p
                      JOIN lms_dosen.tugas t ON t.id = p.tugas_id
                      WHERE p.id=? AND t.kelas_id=? AND t.dosen_id=?", [$id_ext, $id_kelas, $id_dosen])->fetch();
        q("DELETE p FROM lms_dosen.perpanjangan p
           JOIN lms_dosen.tugas t ON t.id = p.tugas_id
           WHERE p.id=? AND t.kelas_id=? AND t.dosen_id=?", [(int) ($_POST['i'] ?? 0), $id_kelas, $id_dosen]);
        flash('Waktu tambahan dicabut.');
        $t_back = $row_ext ? (int) $row_ext['tugas_id'] : 0;
        go('dosen/kelas.php?id=' . $id_kelas . ($t_back > 0 ? ('&buka_t=' . $t_back) : ''));
    }
    go('dosen/kelas.php?id=' . $id_kelas);
}

top('Kelas', 'dosen/kelas.php');

if (!$kelas) {
    echo '<div class="box">Belum ada kelas yang diampu.</div>';
    bottom();
    exit;
}

$jml_week = max(1, (int) ($kelas['jml_week'] ?? 1));
$add_m    = isset($_GET['add_m']) ? (int) $_GET['add_m'] : 0;
$add_t    = isset($_GET['add_t']) ? (int) $_GET['add_t'] : 0;
$edit_m   = isset($_GET['edit_m']) ? (int) $_GET['edit_m'] : 0;
$edit_t   = isset($_GET['edit_t']) ? (int) $_GET['edit_t'] : 0;
$ext_t    = isset($_GET['ext_t']) ? (int) $_GET['ext_t'] : 0;
$buka_m   = isset($_GET['buka_m']) ? (int) $_GET['buka_m'] : 0;
$buka_t   = isset($_GET['buka_t']) ? (int) $_GET['buka_t'] : 0;

if ($edit_m > 0 && $buka_m === 0) {
    $buka_m = $edit_m;
}
if (($edit_t > 0 || $ext_t > 0) && $buka_t === 0) {
    $buka_t = ($edit_t > 0) ? $edit_t : $ext_t;
}

$materi   = q("SELECT * FROM lms_dosen.materi WHERE kelas_id=? AND dosen_id=? ORDER BY id ASC", [$id_kelas, $id_dosen])->fetchAll();
$tugas    = q("SELECT * FROM lms_dosen.tugas WHERE kelas_id=? AND dosen_id=? ORDER BY id ASC", [$id_kelas, $id_dosen])->fetchAll();
$ext_rows = q("SELECT p.*, m.npm, m.nama
               FROM lms_dosen.perpanjangan p
               JOIN lms_dosen.tugas t ON t.id = p.tugas_id
               JOIN lms_mahasiswa.mahasiswa m ON m.id = p.mhs_id
               WHERE t.kelas_id = ? AND t.dosen_id = ?
               ORDER BY p.id DESC", [$id_kelas, $id_dosen])->fetchAll();

$ext_by_tugas = [];
foreach ($ext_rows as $xr) {
    $ext_by_tugas[(int) $xr['tugas_id']][] = $xr;
}

$n_m = count($materi);
$n_t = count($tugas);
?>
<?php
$m_aktif = null;
if ($buka_m > 0) {
    for ($i = 0; $i < $n_m; $i++) {
        if ((int) $materi[$i]['id'] === $buka_m) {
            $m_aktif = $materi[$i];
            break;
        }
    }
}

$t_aktif = null;
if ($buka_t > 0) {
    for ($i = 0; $i < $n_t; $i++) {
        if ((int) $tugas[$i]['id'] === $buka_t) {
            $t_aktif = $tugas[$i];
            break;
        }
    }
}
?>

<div class="box">
    <b><?php echo e($kelas['nama']); ?></b> <small>(<?php echo e($kelas['kode']); ?> &mdash; <?php echo e($kelas['tahun_ajaran']); ?>)</small>
    <?php if (!$m_aktif && !$t_aktif) { ?>
        <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" style="display:inline;margin-left:10px">
            <?php echo csrf(); ?>
            <input type="hidden" name="a" value="addweek" />
            <button type="submit">+ Tambah Week</button>
        </form>
        <?php if ($jml_week > 1) { ?>
            <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" style="display:inline;margin-left:6px">
                <?php echo csrf(); ?>
                <input type="hidden" name="a" value="delweek" />
                <button class="del" type="submit">Hapus Week <?php echo $jml_week; ?></button>
            </form>
        <?php } ?>
    <?php } ?>
</div>

<?php if ($m_aktif) {
    $mid    = (int) $m_aktif['id'];
    $f_cek  = glob(dirname(__DIR__) . '/uploads/materi/m_' . $mid . '.*');
    $f_nama = ($f_cek && isset($f_cek[0])) ? basename($f_cek[0]) : '';
?>
    <div class="box dk-focus-page">
        <p class="dk-bc">
            <a href="kelas.php?id=<?php echo $id_kelas; ?>"><?php echo e($kelas['nama']); ?></a>
            <span class="dk-bc-sep">/</span>
            <a href="kelas.php?id=<?php echo $id_kelas; ?>#week-<?php echo (int) $m_aktif['week']; ?>">Week <?php echo (int) $m_aktif['week']; ?></a>
            <span class="dk-bc-sep">/</span>
            <span class="dk-bc-cur"><?php echo e($m_aktif['judul']); ?></span>
        </p>

        <div class="dk-focus-head">
            <div class="dk-focus-title-wrap">
                <span class="dk-icon-mat" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="8" y1="7" x2="19" y2="7"></line>
                        <line x1="8" y1="12" x2="19" y2="12"></line>
                        <line x1="8" y1="17" x2="15" y2="17"></line>
                        <circle cx="4.5" cy="7" r="1" fill="currentColor" stroke="none"></circle>
                        <circle cx="4.5" cy="12" r="1" fill="currentColor" stroke="none"></circle>
                        <circle cx="4.5" cy="17" r="1" fill="currentColor" stroke="none"></circle>
                    </svg>
                </span>
                <div>
                    <h2 class="dk-focus-title"><?php echo e($m_aktif['judul']); ?></h2>
                    <small class="mut">Materi &middot; Week <?php echo (int) $m_aktif['week']; ?></small>
                </div>
            </div>
        </div>

        <div class="dk-meta-box dk-meta-full">
            <?php if ($m_aktif['isi'] !== '') { ?>
                <div class="dk-focus-body"><?php echo nl2br(e($m_aktif['isi'])); ?></div>
            <?php } ?>
            <p class="<?php echo ($m_aktif['isi'] !== '') ? 'dk-lampiran-row' : ''; ?>">
                <b>Lampiran :</b>
                <?php if ($f_nama !== '') { ?>
                    <a href="<?php echo BASE . '/uploads/materi/' . e($f_nama); ?>" target="_blank"><?php echo e($f_nama); ?></a>
                <?php } else { ?>
                    <span class="mut">Tidak ada lampiran file.</span>
                <?php } ?>
            </p>
        </div>

        <div class="dk-focus-actions">
            <a class="btn" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_m=<?php echo $mid; ?>&amp;edit_m=<?php echo $mid; ?>">Edit</a>
            <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" style="display:inline;margin:0">
                <?php echo csrf(); ?>
                <input type="hidden" name="a" value="delmateri" />
                <input type="hidden" name="i" value="<?php echo $mid; ?>" />
                <button class="del" type="submit">Hapus</button>
            </form>
        </div>

        <?php if ($edit_m === $mid) { ?>
            <div class="wk-form-card is-materi">
                <div class="wk-form-head">
                    <div class="wk-form-title">
                        <span class="wk-badge materi">Edit Materi</span>
                        <span>Edit Materi &mdash; <?php echo e($m_aktif['judul']); ?></span>
                    </div>
                    <a class="wk-close" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_m=<?php echo $mid; ?>" title="Tutup">&#215;</a>
                </div>
                <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" enctype="multipart/form-data">
                    <?php echo csrf(); ?>
                    <input type="hidden" name="a" value="updmateri" />
                    <input type="hidden" name="i" value="<?php echo $mid; ?>" />

                    <div class="wk-field">
                        <label for="em_judul">Judul Materi</label>
                        <input type="text" id="em_judul" name="judul" value="<?php echo e($m_aktif['judul']); ?>" required="required" />
                    </div>

                    <div class="wk-field">
                        <label for="em_isi">Isi / Catatan / Tautan</label>
                        <textarea id="em_isi" name="isi" rows="3" cols="50"><?php echo e($m_aktif['isi']); ?></textarea>
                    </div>

                    <div class="wk-field">
                        <label for="em_file">Ganti Lampiran File (Opsional)</label>
                        <input type="file" id="em_file" name="berkas" class="upload-hidden" />
                        <div class="upload-drop" data-upload-for="em_file">
                            <div class="upload-prompt">
                                <strong>Klik untuk memilih file baru</strong> atau seret file ke sini
                                <span class="upload-hint">
                                    <?php echo ($f_nama !== '') ? ('Lampiran sebelumnya: ' . e($f_nama) . ' &middot; Biarkan kosong jika tidak ingin mengganti') : 'Mendukung dokumen, slide, gambar, video, audio, kode, &amp; arsip (Maks. 20 MB)'; ?>
                                </span>
                            </div>
                            <div class="upload-preview">
                                <div class="upload-meta">
                                    <span class="upload-name"></span>
                                    <small class="upload-size"></small>
                                </div>
                                <button type="button" class="upload-clear">Hapus</button>
                            </div>
                        </div>
                    </div>

                    <div class="wk-form-foot">
                        <a class="btn-wk-cancel" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_m=<?php echo $mid; ?>">Batal</a>
                        <button type="submit" class="btn-wk-save">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        <?php } ?>
    </div>

<?php } elseif ($t_aktif) {
    $tid        = (int) $t_aktif['id'];
    $daftar_ext = $ext_by_tugas[$tid] ?? [];
?>
    <div class="box dk-focus-page">
        <p class="dk-bc">
            <a href="kelas.php?id=<?php echo $id_kelas; ?>"><?php echo e($kelas['nama']); ?></a>
            <span class="dk-bc-sep">/</span>
            <a href="kelas.php?id=<?php echo $id_kelas; ?>#week-<?php echo (int) $t_aktif['week']; ?>">Week <?php echo (int) $t_aktif['week']; ?></a>
            <span class="dk-bc-sep">/</span>
            <span class="dk-bc-cur"><?php echo e($t_aktif['judul']); ?></span>
        </p>

        <div class="dk-focus-head">
            <div class="dk-focus-title-wrap">
                <span class="dk-icon-tgs" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                    </svg>
                </span>
                <div>
                    <h2 class="dk-focus-title"><?php echo e($t_aktif['judul']); ?></h2>
                    <small class="mut">Tugas &middot; Week <?php echo (int) $t_aktif['week']; ?></small>
                </div>
            </div>
        </div>

        <div class="dk-meta-box dk-meta-full">
            <p><b>Due:</b> <?php echo e(date('d M Y, H:i', strtotime($t_aktif['deadline']))); ?></p>
            <?php if ($t_aktif['deskripsi'] !== '') { ?>
                <div class="dk-focus-body"><?php echo nl2br(e($t_aktif['deskripsi'])); ?></div>
            <?php } ?>
            <?php foreach ($daftar_ext as $x) { ?>
                <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" style="margin-top:8px;display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                    <?php echo csrf(); ?>
                    <input type="hidden" name="a" value="delext" />
                    <input type="hidden" name="i" value="<?php echo (int) $x['id']; ?>" />
                    <span class="tag ext"><?php echo e($x['npm'] . ' ' . $x['nama'] . ' -> ' . $x['deadline_baru']); ?></span>
                    <?php if (!empty($x['alasan'])) { ?>
                        <small>(<?php echo e($x['alasan']); ?>)</small>
                    <?php } ?>
                    <button class="del" type="submit" style="padding:0 8px">Cabut</button>
                </form>
            <?php } ?>
        </div>

        <div class="dk-focus-actions">
            <a class="btn" href="nilai.php?t=<?php echo $tid; ?>">Nilai</a>
            <a class="btn" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_t=<?php echo $tid; ?>&amp;edit_t=<?php echo $tid; ?>">Edit</a>
            <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" style="display:inline;margin:0">
                <?php echo csrf(); ?>
                <input type="hidden" name="a" value="deltugas" />
                <input type="hidden" name="i" value="<?php echo $tid; ?>" />
                <button class="del" type="submit">Hapus</button>
            </form>
        </div>

        <?php if ($edit_t === $tid) { ?>
            <div class="wk-form-card is-tugas">
                <div class="wk-form-head">
                    <div class="wk-form-title">
                        <span class="wk-badge tugas">Edit Tugas</span>
                        <span>Edit Tugas &mdash; <?php echo e($t_aktif['judul']); ?></span>
                    </div>
                    <a class="wk-close" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_t=<?php echo $tid; ?>" title="Tutup">&#215;</a>
                </div>
                <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>">
                    <?php echo csrf(); ?>
                    <input type="hidden" name="a" value="updtugas" />
                    <input type="hidden" name="i" value="<?php echo $tid; ?>" />

                    <div class="wk-grid-2">
                        <div class="wk-field">
                            <label for="et_judul">Judul Tugas</label>
                            <input type="text" id="et_judul" name="judul" value="<?php echo e($t_aktif['judul']); ?>" required="required" />
                        </div>
                        <div class="wk-field">
                            <label for="et_dl">Deadline</label>
                            <input type="datetime-local" id="et_dl" name="dl" value="<?php echo date('Y-m-d\TH:i', strtotime($t_aktif['deadline'])); ?>" required="required" />
                        </div>
                    </div>

                    <div class="wk-field">
                        <label for="et_desc">Deskripsi / Instruksi Tugas</label>
                        <textarea id="et_desc" name="desc" rows="3" cols="50"><?php echo e($t_aktif['deskripsi']); ?></textarea>
                    </div>

                    <div class="wk-form-foot">
                        <a class="btn-wk-cancel" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_t=<?php echo $tid; ?>">Batal</a>
                        <button type="submit" class="btn-wk-save">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        <?php } ?>
    </div>

<?php } else {
    for ($w = 1; $w <= $jml_week; $w++) {
        $ada_isi = false;
        ?>
        <div class="box" id="week-<?php echo $w; ?>">
            <div class="dk-week-top">
                <button type="button" class="dk-week-toggle" data-week="<?php echo $w; ?>" aria-expanded="true">
                    <span class="dk-week-chev">&#9662;</span>
                    <span>Week <?php echo $w; ?></span>
                </button>
                <div class="dk-week-right">
                    <a class="btn" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;add_m=<?php echo $w; ?>">+ Materi</a>
                    <a class="btn" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;add_t=<?php echo $w; ?>">+ Tugas</a>
                </div>
            </div>

            <div class="dk-week-body">
                <?php if ($add_m === $w) { ?>
                    <div class="wk-form-card is-materi">
                        <div class="wk-form-head">
                            <div class="wk-form-title">
                                <span class="wk-badge materi">Materi</span>
                                <span>Tambah Materi &mdash; Week <?php echo $w; ?></span>
                            </div>
                            <a class="wk-close" href="kelas.php?id=<?php echo $id_kelas; ?>" title="Tutup">&#215;</a>
                        </div>
                        <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>" enctype="multipart/form-data">
                            <?php echo csrf(); ?>
                            <input type="hidden" name="a" value="addmateri" />
                            <input type="hidden" name="week" value="<?php echo $w; ?>" />

                            <div class="wk-field">
                                <label for="m_judul">Judul Materi</label>
                                <input type="text" id="m_judul" name="judul" placeholder="Contoh: Modul 2 - Normalisasi Database" required="required" />
                            </div>

                            <div class="wk-field">
                                <label for="m_isi">Isi / Catatan / Tautan</label>
                                <textarea id="m_isi" name="isi" rows="3" cols="50" placeholder="Tuliskan ringkasan materi atau tautan pendukung..."></textarea>
                            </div>

                            <div class="wk-field">
                                <label for="m_file">Lampiran File (Opsional)</label>
                                <input type="file" id="m_file" name="berkas" class="upload-hidden" />
                                <div class="upload-drop" data-upload-for="m_file">
                                    <div class="upload-prompt">
                                        <strong>Klik untuk memilih file</strong> atau seret file ke sini
                                        <span class="upload-hint">Mendukung dokumen, slide, gambar, video, audio, kode, &amp; arsip (Maks. 20 MB &middot; File kode web kompres ke .zip)</span>
                                    </div>
                                    <div class="upload-preview">
                                        <div class="upload-meta">
                                            <span class="upload-name"></span>
                                            <small class="upload-size"></small>
                                        </div>
                                        <button type="button" class="upload-clear">Hapus</button>
                                    </div>
                                </div>
                            </div>

                            <div class="wk-form-foot">
                                <a class="btn-wk-cancel" href="kelas.php?id=<?php echo $id_kelas; ?>">Batal</a>
                                <button type="submit" class="btn-wk-save">Simpan Materi</button>
                            </div>
                        </form>
                    </div>
                <?php } ?>

                <?php if ($add_t === $w) { ?>
                    <div class="wk-form-card is-tugas">
                        <div class="wk-form-head">
                            <div class="wk-form-title">
                                <span class="wk-badge tugas">Tugas</span>
                                <span>Tambah Tugas &mdash; Week <?php echo $w; ?></span>
                            </div>
                            <a class="wk-close" href="kelas.php?id=<?php echo $id_kelas; ?>" title="Tutup">&#215;</a>
                        </div>
                        <form method="post" action="kelas.php?id=<?php echo $id_kelas; ?>">
                            <?php echo csrf(); ?>
                            <input type="hidden" name="a" value="addtugas" />
                            <input type="hidden" name="week" value="<?php echo $w; ?>" />

                            <div class="wk-grid-2">
                                <div class="wk-field">
                                    <label for="t_judul">Judul Tugas</label>
                                    <input type="text" id="t_judul" name="judul" placeholder="Contoh: Tugas Praktikum 2" required="required" />
                                </div>
                                <div class="wk-field">
                                    <label for="t_dl">Deadline</label>
                                    <input type="datetime-local" id="t_dl" name="dl" required="required" />
                                </div>
                            </div>

                            <div class="wk-field">
                                <label for="t_desc">Deskripsi / Instruksi Tugas</label>
                                <textarea id="t_desc" name="desc" rows="3" cols="50" placeholder="Jelaskan ketentuan pengerjaan dan format pengumpulan..."></textarea>
                            </div>

                            <div class="wk-form-foot">
                                <a class="btn-wk-cancel" href="kelas.php?id=<?php echo $id_kelas; ?>">Batal</a>
                                <button type="submit" class="btn-wk-save">Simpan Tugas</button>
                            </div>
                        </form>
                    </div>
                <?php } ?>

                <?php
                for ($i = 0; $i < $n_m; $i++) {
                    $m = $materi[$i];
                    if ((int) $m['week'] === $w) {
                        $ada_isi = true;
                        $mid = (int) $m['id'];
                        $f_cek = glob(dirname(__DIR__) . '/uploads/materi/m_' . $mid . '.*');
                        $f_nama = ($f_cek && isset($f_cek[0])) ? basename($f_cek[0]) : '';
                        ?>
                        <div class="dk-item-card">
                            <div class="dk-item-row">
                                <div class="dk-item-main">
                                    <span class="dk-icon-mat" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="8" y1="7" x2="19" y2="7"></line>
                                            <line x1="8" y1="12" x2="19" y2="12"></line>
                                            <line x1="8" y1="17" x2="15" y2="17"></line>
                                            <circle cx="4.5" cy="7" r="1" fill="currentColor" stroke="none"></circle>
                                            <circle cx="4.5" cy="12" r="1" fill="currentColor" stroke="none"></circle>
                                            <circle cx="4.5" cy="17" r="1" fill="currentColor" stroke="none"></circle>
                                        </svg>
                                    </span>
                                    <div>
                                        <a class="dk-item-title" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_m=<?php echo $mid; ?>">
                                            <?php echo e($m['judul']); ?>
                                        </a>
                                        <?php if ($f_nama !== '') { ?>
                                            <span class="dk-item-sub">(Lampiran: <?php echo e($f_nama); ?>)</span>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>

                            <?php if ($m['isi'] !== '') { ?>
                                <p class="dk-item-desc"><?php echo nl2br(e($m['isi'])); ?></p>
                            <?php } ?>
                        </div>
                        <?php
                    }
                }

                for ($i = 0; $i < $n_t; $i++) {
                    $t = $tugas[$i];
                    if ((int) $t['week'] === $w) {
                        $ada_isi = true;
                        $tid = (int) $t['id'];
                        ?>
                        <div class="dk-item-card">
                            <div class="dk-item-row">
                                <div class="dk-item-main">
                                    <span class="dk-icon-tgs" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                        </svg>
                                    </span>
                                    <div>
                                        <a class="dk-item-title" href="kelas.php?id=<?php echo $id_kelas; ?>&amp;buka_t=<?php echo $tid; ?>">
                                            <?php echo e($t['judul']); ?>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="dk-meta-box">
                                <p><b>Due:</b> <?php echo e(date('d M Y, H:i', strtotime($t['deadline']))); ?></p>
                                <?php if ($t['deskripsi'] !== '') { ?>
                                    <p><?php echo nl2br(e($t['deskripsi'])); ?></p>
                                <?php } ?>
                            </div>
                        </div>
                        <?php
                    }
                }

                if (!$ada_isi && $add_m !== $w && $add_t !== $w) {
                    echo '<p class="mut" style="margin-top:8px">Belum ada materi atau tugas di week ini.</p>';
                }
                ?>
            </div>
        </div>
        <?php
    }
}
?>

<script>
(function () {
    var kelasId = <?php echo (int) $id_kelas; ?>;
    var activeAddWeek = <?php echo (int) max($add_m, $add_t); ?>;
    var storageKey = 'lms_dk_collapsed_' + kelasId;
    var collapsed = {};

    try {
        collapsed = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
    } catch (e) {
        collapsed = {};
    }

    if (activeAddWeek > 0) {
        collapsed[activeAddWeek] = false;
        try {
            localStorage.setItem(storageKey, JSON.stringify(collapsed));
        } catch (e) {}
    }

    document.querySelectorAll('.dk-week-toggle').forEach(function (btn) {
        var wk = btn.getAttribute('data-week');
        var box = btn.closest('.box');
        var body = box ? box.querySelector('.dk-week-body') : null;
        if (!body) return;

        function applyState(isCollapsed) {
            body.style.display = isCollapsed ? 'none' : '';
            btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            box.classList.toggle('is-collapsed', isCollapsed);
        }

        applyState(Boolean(collapsed[wk]));

        btn.addEventListener('click', function () {
            var nextState = body.style.display !== 'none';
            collapsed[wk] = nextState;
            applyState(nextState);
            try {
                localStorage.setItem(storageKey, JSON.stringify(collapsed));
            } catch (e) {}
        });
    });
})();
</script>

<?php
bottom();
?>