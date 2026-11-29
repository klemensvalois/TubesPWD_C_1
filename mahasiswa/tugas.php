<?php
require '../config.php';
need('mahasiswa');
require '../includes/layout.php';

$id_mhs   = (int) $_SESSION['u']['id'];
$id_tugas = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_tugas <= 0) {
    flash('Tugas tidak ditemukan.');
    go('dashboard.php');
}

// Ambil detail tugas + deadline efektif (DL) + info kelas
$tugas = q("SELECT t.*, " . DL . " AS dl,
                   k.id AS kelas_id, k.kode AS kode_kelas, k.nama AS nama_kelas,
                   d.nama AS nama_dosen
            FROM lms_dosen.tugas t
            JOIN lms_admin.kelas k ON k.id = t.kelas_id
            JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ?
            LEFT JOIN lms_dosen.dosen d ON d.id = t.dosen_id
            WHERE t.id = ?", [$id_mhs, $id_mhs, $id_tugas])->fetch();

if (!$tugas) {
    flash('Anda tidak memiliki akses ke tugas ini.');
    go('dashboard.php');
}

$kumpul = q("SELECT * FROM lms_mahasiswa.pengumpulan WHERE tugas_id = ? AND mhs_id = ?", [$id_tugas, $id_mhs])->fetch();
$nilai  = q("SELECT * FROM lms_dosen.nilai WHERE tugas_id = ? AND mhs_id = ?", [$id_tugas, $id_mhs])->fetch();

// Proses kirim baru atau update tugas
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
        // Update pengumpulan yang sudah ada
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

        q("UPDATE lms_mahasiswa.pengumpulan
           SET file = ?, catatan = ?, waktu = NOW()
           WHERE tugas_id = ? AND mhs_id = ?",
          [$namaFileSimpan, $catatan, $id_tugas, $id_mhs]);

        flash('Pengumpulan tugas berhasil diperbarui.');
    } else {
        // Pengumpulan pertama kali
        if ($fileBaru === null) {
            flash('Silakan pilih file tugas terlebih dahulu.');
            go('mahasiswa/detail_tugas.php?id=' . $id_tugas);
        }

        q("INSERT INTO lms_mahasiswa.pengumpulan (tugas_id, mhs_id, file, catatan, waktu)
           VALUES (?, ?, ?, ?, NOW())",
          [$id_tugas, $id_mhs, $fileBaru, $catatan]);

        flash('Tugas berhasil dikumpulkan.');
    }

    go('mahasiswa/detail_tugas.php?id=' . $id_tugas);
}

$ket_t = $tugas['deskripsi'] ?? ($tugas['isi'] ?? ($tugas['keterangan'] ?? ''));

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
            <td class="<?php echo $kumpul ? 'st-ok' : 'st-none'; ?>">
                <?php echo $kumpul ? 'Submitted for grading' : 'No attempt'; ?>
            </td>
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
                <?php echo $kumpul ? e(hari($kumpul['waktu']) . ', ' . date('H:i', strtotime($kumpul['waktu']))) : '-'; ?>
            </td>
        </tr>
        <tr>
            <th>File submissions</th>
            <td>
                <?php if ($kumpul && !empty($kumpul['file'])) { ?>
                    <a href="<?php echo BASE . '/uploads/' . e($kumpul['file']); ?>" target="_blank">
                        <?php echo e($kumpul['file']); ?>
                    </a>
                    <small class="mut"> &mdash; <?php echo e($kumpul['waktu']); ?></small>
                <?php } else { ?>
                    <span class="mut">-</span>
                <?php } ?>
            </td>
        </tr>
        <tr>
            <th>Submission comments</th>
            <td>
                <?php echo ($kumpul && !empty($kumpul['catatan'])) ? nl2br(e($kumpul['catatan'])) : '<span class="mut">Tidak ada catatan</span>'; ?>
            </td>
        </tr>
    </table>
</div>

<div class="box">
    <h3 style="margin-bottom: 10px;"><?php echo $kumpul ? 'Edit submission (Update Tugas)' : 'Add submission (Kumpulkan Tugas)'; ?></h3>

    <form method="post" action="detail_tugas.php?id=<?php echo $id_tugas; ?>" enctype="multipart/form-data">
        <?php echo csrf(); ?>
        <p style="margin-bottom: 12px;">
            <label for="file_tugas">
                <?php echo $kumpul ? 'Ganti File Tugas (kosongkan jika hanya memperbarui catatan):' : 'Pilih File Tugas (PDF, DOC/DOCX, PPT, ZIP, TXT, JPG/PNG, maks. 5 MB):'; ?>
            </label><br />
            <input type="file" id="file_tugas" name="file_tugas" />
        </p>

        <p style="margin-bottom: 12px;">
            <label for="catatan">Catatan untuk Dosen (opsional):</label><br />
            <textarea id="catatan" name="catatan" rows="3" cols="50"><?php echo e($kumpul['catatan'] ?? ''); ?></textarea>
        </p>

        <p>
            <button type="submit" class="blue">
                <?php echo $kumpul ? 'Save changes' : 'Submit assignment'; ?>
            </button>
            <a class="btn" href="<?php echo BASE . '/mahasiswa/kelas.php?id=' . (int) $tugas['kelas_id']; ?>" style="margin-left: 8px;">Kembali ke Kelas</a>
        </p>
    </form>
</div>

<?php
bottom();
?>