<?php
require '../config.php';
need('mahasiswa');
require '../includes/layout.php';

$conn     = db();
$id_mhs   = (int) $_SESSION['u']['id'];
$id_tugas = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_tugas <= 0) {
    flash('Tugas tidak ditemukan.');
    go('dashboard.php');
}

$stmt_tugas = mysqli_prepare($conn, "SELECT t.*, " . DL . " AS dl, k.id AS kelas_id, k.kode AS kode_kelas, k.nama AS nama_kelas, d.nama AS nama_dosen FROM lms_dosen.tugas t JOIN lms_admin.kelas k ON k.id = t.kelas_id JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ? LEFT JOIN lms_dosen.dosen d ON d.id = t.dosen_id WHERE t.id = ?");
mysqli_stmt_bind_param($stmt_tugas, 'iii', $id_mhs, $id_mhs, $id_tugas);
mysqli_stmt_execute($stmt_tugas);
$res_tugas = mysqli_stmt_get_result($stmt_tugas);
$tugas = mysqli_fetch_assoc($res_tugas);
mysqli_stmt_close($stmt_tugas);

if (!$tugas) {
    flash('Anda tidak memiliki akses ke tugas ini.');
    go('dashboard.php');
}

$stmt_kumpul = mysqli_prepare($conn, "SELECT * FROM lms_mahasiswa.pengumpulan WHERE tugas_id = ? AND mhs_id = ?");
mysqli_stmt_bind_param($stmt_kumpul, 'ii', $id_tugas, $id_mhs);
mysqli_stmt_execute($stmt_kumpul);
$res_kumpul = mysqli_stmt_get_result($stmt_kumpul);
$kumpul = mysqli_fetch_assoc($res_kumpul);
mysqli_stmt_close($stmt_kumpul);

$stmt_nilai = mysqli_prepare($conn, "SELECT * FROM lms_dosen.nilai WHERE tugas_id = ? AND mhs_id = ?");
mysqli_stmt_bind_param($stmt_nilai, 'ii', $id_tugas, $id_mhs);
mysqli_stmt_execute($stmt_nilai);
$res_nilai = mysqli_stmt_get_result($stmt_nilai);
$nilai = mysqli_fetch_assoc($res_nilai);
mysqli_stmt_close($stmt_nilai);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    
    $catatan  = trim($_POST['catatan'] ?? '');
    $fileBaru = null;

    if (!empty($_FILES['file_tugas']['name'])) {
        $fileBaru = upload($_FILES['file_tugas']);
        if ($fileBaru === null) {
            flash('Upload gagal. Pastikan ukuran maksimal 5 MB dan format file diizinkan.');
            go('mahasiswa/detail_tugas.php?id=' . $id_tugas);
        }
    }

    if ($kumpul) {
        $namaFileSimpan = $kumpul['file'];
        
        if ($fileBaru !== null) {
            if (!empty($kumpul['file'])) {
                $pathLama = __DIR__ . '/../uploads/' . $kumpul['file'];
                if (is_file($pathLama)) {
                    unlink($pathLama);
                }
            }
            $namaFileSimpan = $fileBaru;
        }

        $stmt_upd = mysqli_prepare($conn, "UPDATE lms_mahasiswa.pengumpulan SET file = ?, catatan = ?, waktu = NOW() WHERE tugas_id = ? AND mhs_id = ?");
        mysqli_stmt_bind_param($stmt_upd, 'ssii', $namaFileSimpan, $catatan, $id_tugas, $id_mhs);
        mysqli_stmt_execute($stmt_upd);
        mysqli_stmt_close($stmt_upd);

        flash('Pengumpulan tugas berhasil diperbarui.');
    } else {
        if ($fileBaru === null) {
            flash('Silakan pilih file tugas terlebih dahulu.');
            go('mahasiswa/detail_tugas.php?id=' . $id_tugas);
        }

        $stmt_ins = mysqli_prepare($conn, "INSERT INTO lms_mahasiswa.pengumpulan (tugas_id, mhs_id, file, catatan, waktu) VALUES (?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($stmt_ins, 'iiss', $id_tugas, $id_mhs, $fileBaru, $catatan);
        mysqli_stmt_execute($stmt_ins);
        mysqli_stmt_close($stmt_ins);

        flash('Tugas berhasil dikumpulkan.');
    }

    go('mahasiswa/detail_tugas.php?id=' . $id_tugas);
}

if (isset($tugas['deskripsi'])) {
    $ket_t = $tugas['deskripsi'];
} elseif (isset($tugas['isi'])) {
    $ket_t = $tugas['isi'];
} elseif (isset($tugas['keterangan'])) {
    $ket_t = $tugas['keterangan'];
} else {
    $ket_t = '';
}

top($tugas['judul'], 'dashboard.php', false);
?>

<div class="box">
    <p class="course-bc">
        <a href="<?php echo BASE; ?>/dashboard.php">Home</a> &nbsp;/&nbsp;
        <a href="<?php echo BASE . '/mahasiswa/kelas.php?id=' . (int) $tugas['kelas_id']; ?>"><?php echo e($tugas['nama_kelas']); ?></a> &nbsp;/&nbsp;
        <span>Week <?php echo (int) $tugas['week']; ?></span> &nbsp;/&nbsp;
        <span><?php echo e($tugas['judul']); ?></span>
    </p>

    <div class="assign-head">
        <span class="act-icon act-icon-tugas">&#9998;</span>
        <div class="assign-head-info">
            <h1><?php echo e($tugas['judul']); ?></h1>
        </div>
        <?php if ($kumpul) { ?>
            <span class="badge-done">&#10003; Done</span>
        <?php } ?>
    </div>

    <div class="act-meta" style="margin-top: 12px;">
        <div><strong>Due:</strong> <?php echo e(hari($tugas['dl']) . ', ' . date('H:i', strtotime($tugas['dl']))); ?></div>
        <?php if ($ket_t !== '') { ?>
            <div class="act-meta-desc"><?php echo nl2br(e($ket_t)); ?></div>
        <?php } ?>
    </div>

    <h2 style="margin-top: 22px; margin-bottom: 10px; font-size: 18px;">Submission status</h2>

    <table class="tbl status-tbl">
        <tr>
            <th>Submission status</th>
            <?php if ($kumpul) { ?>
                <td class="st-ok">Submitted for grading</td>
            <?php } else { ?>
                <td class="st-none">No attempt</td>
            <?php } ?>
        </tr>
        <tr>
            <th>Grading status</th>
            <td>
                <?php if ($nilai) { ?>
                    <strong><?php echo e($nilai['nilai']); ?> / 100</strong>
                    <?php if (!empty($nilai['catatan'])) { ?>
                        <br /><small class="mut">Komentar dosen: <?php echo e($nilai['catatan']); ?></small>
                    <?php } ?>
                <?php } else { ?>
                    Not graded
                <?php } ?>
            </td>
        </tr>
        <tr>
            <th>Last modified</th>
            <td>
                <?php if ($kumpul) { ?>
                    <?php echo e(hari($kumpul['waktu']) . ', ' . date('H:i', strtotime($kumpul['waktu']))); ?>
                <?php } else { ?>
                    -
                <?php } ?>
            </td>
        </tr>
        <tr>
            <th>File submissions</th>
            <td>
                <?php if ($kumpul && !empty($kumpul['file'])) { ?>
                    <a href="<?php echo BASE . '/uploads/' . e($kumpul['file']); ?>" target="_blank"><?php echo e($kumpul['file']); ?></a>
                    <small class="mut"> &mdash; <?php echo e($kumpul['waktu']); ?></small>
                <?php } else { ?>
                    <span class="mut">-</span>
                <?php } ?>
            </td>
        </tr>
        <tr>
            <th>Submission comments</th>
            <td>
                <?php if ($kumpul && !empty($kumpul['catatan'])) { ?>
                    <?php echo nl2br(e($kumpul['catatan'])); ?>
                <?php } else { ?>
                    <span class="mut">Tidak ada catatan</span>
                <?php } ?>
            </td>
        </tr>
    </table>
</div>

<div class="box">
    <?php if ($kumpul) { ?>
        <h3 style="margin-bottom: 10px;">Edit submission (Update Tugas)</h3>
    <?php } else { ?>
        <h3 style="margin-bottom: 10px;">Add submission (Kumpulkan Tugas)</h3>
    <?php } ?>

    <form method="post" action="detail_tugas.php?id=<?php echo $id_tugas; ?>" enctype="multipart/form-data">
        <?php echo csrf(); ?>

        <p style="margin-bottom: 12px;">
            <label for="file_tugas">
                <?php if ($kumpul) { ?>
                    Ganti File Tugas (kosongkan jika hanya memperbarui catatan):
                <?php } else { ?>
                    Pilih File Tugas (PDF, DOC/DOCX, PPT, ZIP, TXT, JPG/PNG, maks. 5 MB):
                <?php } ?>
            </label><br />
            <input type="file" id="file_tugas" name="file_tugas" />
        </p>

        <p style="margin-bottom: 12px;">
            <label for="catatan">Catatan untuk Dosen (opsional):</label><br />
            <textarea id="catatan" name="catatan" rows="3" cols="50"><?php echo e($kumpul['catatan'] ?? ''); ?></textarea>
        </p>

        <p>
            <?php if ($kumpul) { ?>
                <button type="submit" class="blue">Save changes</button>
            <?php } else { ?>
                <button type="submit" class="blue">Submit assignment</button>
            <?php } ?>
            <a class="btn" href="<?php echo BASE . '/mahasiswa/kelas.php?id=' . (int) $tugas['kelas_id']; ?>" style="margin-left: 8px;">Kembali ke Kelas</a>
        </p>
    </form>
</div>

<?php
bottom();
?>