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

// 1. Ambil detail tugas & pastikan mahasiswa terdaftar di kelas tersebut
$tugas = q("SELECT t.*, k.kode AS kode_kelas, k.nama AS nama_kelas, d.nama AS nama_dosen
            FROM lms_dosen.tugas t
            JOIN lms_admin.kelas k ON k.id = t.kelas_id
            JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ?
            LEFT JOIN lms_dosen.dosen d ON d.id = t.dosen_id
            WHERE t.id = ?", [$id_mhs, $id_tugas])->fetch();

if (!$tugas) {
    flash('Anda tidak memiliki akses ke tugas ini.');
    go('dashboard.php');
}

// 2. Cek apakah mahasiswa sudah pernah mengumpulkan & apakah sudah dinilai
$kumpul = q("SELECT * FROM lms_mahasiswa.pengumpulan WHERE tugas_id = ? AND mhs_id = ?", [$id_tugas, $id_mhs])->fetch();
$nilai  = q("SELECT * FROM lms_dosen.nilai WHERE tugas_id = ? AND mhs_id = ?", [$id_tugas, $id_mhs])->fetch();

// 3. Proses kirim baru atau update tugas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $catatan = trim($_POST['catatan'] ?? '');
    $fileBaru = null;

    if (!empty($_FILES['file_tugas']['name'])) {
        $fileBaru = upload($_FILES['file_tugas']);
        if ($fileBaru === null) {
            flash('Upload gagal. Pastikan ukuran file maksimal 5 MB dan format sesuai ketentuan.');
            go('mahasiswa/detail_tugas.php?id=' . $id_tugas);
        }
    }

    if ($kumpul) {
        // Mode UPDATE tugas yang sudah pernah dikumpulkan
        $namaFileSimpan = $kumpul['file'];
        if ($fileBaru !== null) {
            // Hapus file lama dari folder uploads/ agar tidak menumpuk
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
        // Mode KUMPUL BARU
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

top('Detail Tugas', 'mahasiswa/tugas.php');
?>

<div class="box">
    <p><a href="<?php echo BASE; ?>/dashboard.php">&larr; Kembali ke Dashboard</a></p>

    <h2><?php echo e($tugas['judul']); ?></h2>
    <p class="mut">
        <?php echo e($tugas['nama_kelas'] . ' (' . $tugas['kode_kelas'] . ')'); ?>
        &middot; Week <?php echo (int) $tugas['week']; ?>
        &middot; Dosen: <?php echo e($tugas['nama_dosen'] ?? '-'); ?>
    </p>

    <table class="tbl" style="margin-top: 12px;">
        <tr>
            <th style="width: 180px;">Batas Waktu (Deadline)</th>
            <td><?php echo e($tugas['deadline']); ?></td>
        </tr>
        <tr>
            <th>Status Pengumpulan</th>
            <td>
                <?php if ($kumpul) { ?>
                    <span class="tag ok">Sudah Dikumpulkan</span>
                    <small class="mut">(Terakhir diperbarui: <?php echo e($kumpul['waktu']); ?>)</small>
                <?php } else { ?>
                    <span class="tag late">Belum Dikumpulkan</span>
                <?php } ?>
            </td>
        </tr>
        <tr>
            <th>File Jawaban Anda</th>
            <td>
                <?php if ($kumpul && !empty($kumpul['file'])) { ?>
                    <a class="btn" href="<?php echo BASE . '/uploads/' . e($kumpul['file']); ?>" target="_blank">Lihat / Unduh File Saat Ini</a>
                <?php } else { ?>
                    <span class="mut">Belum ada file yang diunggah</span>
                <?php } ?>
            </td>
        </tr>
        <tr>
            <th>Nilai &amp; Komentar Dosen</th>
            <td>
                <?php if ($nilai) { ?>
                    <strong><?php echo e($nilai['nilai']); ?></strong>
                    <?php if (!empty($nilai['catatan'])) { ?>
                        <br /><small class="mut">Catatan dosen: <?php echo e($nilai['catatan']); ?></small>
                    <?php } ?>
                <?php } else { ?>
                    <span class="mut">Belum dinilai</span>
                <?php } ?>
            </td>
        </tr>
    </table>

    <?php if (!empty($tugas['deskripsi'])) { ?>
        <div style="margin-top: 16px;">
            <h3>Instruksi Tugas</h3>
            <p><?php echo nl2br(e($tugas['deskripsi'])); ?></p>
        </div>
    <?php } ?>
</div>

<div class="box">
    <h3><?php echo $kumpul ? 'Update Pengumpulan Tugas' : 'Kumpulkan Tugas'; ?></h3>

    <form method="post" action="detail_tugas.php?id=<?php echo $id_tugas; ?>" enctype="multipart/form-data">
        <?php echo csrf(); ?>
        <fieldset>
            <legend><?php echo $kumpul ? 'Perbarui File atau Catatan' : 'Unggah File Jawaban'; ?></legend>

            <p>
                <label for="file_tugas">
                    <?php echo $kumpul ? 'Ganti File Tugas (kosongkan jika hanya mengubah catatan):' : 'Pilih File Tugas (PDF, DOC/DOCX, PPT, ZIP, TXT, JPG/PNG, maks. 5 MB):'; ?>
                </label><br />
                <input type="file" id="file_tugas" name="file_tugas" />
            </p>

            <p>
                <label for="catatan">Catatan untuk Dosen (opsional):</label><br />
                <textarea id="catatan" name="catatan" rows="3" cols="50"><?php echo e($kumpul['catatan'] ?? ''); ?></textarea>
            </p>

            <p>
                <button type="submit" class="blue">
                    <?php echo $kumpul ? 'Simpan Perubahan Tugas' : 'Kumpulkan Tugas'; ?>
                </button>
            </p>
        </fieldset>
    </form>
</div>

<?php
bottom();
?>