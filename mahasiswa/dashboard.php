<?php
require '../config.php';
need('mahasiswa');
require '../includes/layout.php';

date_default_timezone_set('Asia/Jakarta');

$koneksi        = db();
$id_mahasiswa   = (int) $_SESSION['u']['id'];
$nama_mahasiswa = $_SESSION['u']['nama'];

// Pastikan tabel materi_selesai sudah ada agar query progres selalu aman
mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS lms_mahasiswa.materi_selesai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    materi_id INT NOT NULL,
    mhs_id INT NOT NULL,
    waktu DATETIME NOT NULL,
    UNIQUE KEY uq_materi_mhs (materi_id, mhs_id)
)");

// 1. Ambil semua tugas mahasiswa beserta status kumpul & nilai
$query_tugas = "SELECT t.id, t.kelas_id, t.week, t.judul, k.kode AS kode_kelas, k.nama AS nama_kelas,
                       k.tahun_ajaran AS ta, " . DL . " AS dl,
                       (SELECT COUNT(*) FROM lms_mahasiswa.pengumpulan g
                        WHERE g.tugas_id = t.id AND g.mhs_id = ?) AS sudah_kumpul,
                       (SELECT n.nilai FROM lms_dosen.nilai n
                        WHERE n.tugas_id = t.id AND n.mhs_id = ? LIMIT 1) AS nilai_tugas
                FROM lms_dosen.tugas t
                JOIN lms_admin.kelas k ON k.id = t.kelas_id
                JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ?
                ORDER BY dl ASC";

$perintah_tugas = mysqli_prepare($koneksi, $query_tugas);
mysqli_stmt_bind_param($perintah_tugas, 'iiii', $id_mahasiswa, $id_mahasiswa, $id_mahasiswa, $id_mahasiswa);
mysqli_stmt_execute($perintah_tugas);
$hasil_tugas  = mysqli_stmt_get_result($perintah_tugas);
$daftar_tugas = mysqli_fetch_all($hasil_tugas, MYSQLI_ASSOC);
mysqli_stmt_close($perintah_tugas);

// 2. Ambil progres belajar per mata kuliah
$query_kelas = "SELECT k.id, k.kode, k.nama, k.tahun_ajaran,
                       (SELECT COUNT(*) FROM lms_dosen.materi m WHERE m.kelas_id = k.id) AS total_materi,
                       (SELECT COUNT(*) FROM lms_mahasiswa.materi_selesai ms
                        JOIN lms_dosen.materi m ON m.id = ms.materi_id
                        WHERE m.kelas_id = k.id AND ms.mhs_id = ?) AS materi_dibaca,
                       (SELECT COUNT(*) FROM lms_dosen.tugas t WHERE t.kelas_id = k.id) AS total_tugas,
                       (SELECT COUNT(*) FROM lms_mahasiswa.pengumpulan g
                        JOIN lms_dosen.tugas t ON t.id = g.tugas_id
                        WHERE t.kelas_id = k.id AND g.mhs_id = ?) AS tugas_kumpul
                FROM lms_admin.kelas k
                JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id
                WHERE km.mhs_id = ?
                ORDER BY k.nama ASC";

$perintah_kelas = mysqli_prepare($koneksi, $query_kelas);
mysqli_stmt_bind_param($perintah_kelas, 'iii', $id_mahasiswa, $id_mahasiswa, $id_mahasiswa);
mysqli_stmt_execute($perintah_kelas);
$hasil_kelas  = mysqli_stmt_get_result($perintah_kelas);
$daftar_kelas = mysqli_fetch_all($hasil_kelas, MYSQLI_ASSOC);
mysqli_stmt_close($perintah_kelas);

// 3. Hitung statistik ringkasan & cari tugas terdekat untuk countdown
$waktu_sekarang   = time();
$jumlah_belum     = 0;
$jumlah_terkumpul = 0;
$jumlah_terlewat  = 0;
$total_nilai      = 0;
$jumlah_dinilai   = 0;
$tugas_terdekat   = null;
$data_kalender    = [];

foreach ($daftar_tugas as $tugas) {
    $waktu_deadline = strtotime($tugas['dl']);
    $waktu_mulai    = $waktu_deadline - 3600;
    $sudah          = ((int) $tugas['sudah_kumpul'] > 0);
    $lewat          = (!$sudah && $waktu_deadline < $waktu_sekarang);

    if ($sudah) {
        $jumlah_terkumpul++;
    } elseif ($lewat) {
        $jumlah_terlewat++;
        $jumlah_belum++;
    } else {
        $jumlah_belum++;
        if ($tugas_terdekat === null) {
            $tugas_terdekat = $tugas;
        }
    }

    if ($tugas['nilai_tugas'] !== null && $tugas['nilai_tugas'] !== '') {
        $total_nilai += (float) $tugas['nilai_tugas'];
        $jumlah_dinilai++;
    }

    $link_gcal = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
               . '&text=' . rawurlencode('[' . $tugas['kode_kelas'] . '] ' . $tugas['judul'])
               . '&dates=' . date('Ymd\THis', $waktu_mulai) . '/' . date('Ymd\THis', $waktu_deadline)
               . '&ctz=Asia/Jakarta'
               . '&details=' . rawurlencode('Deadline tugas LMS: ' . $tugas['judul'] . ' - ' . $tugas['nama_kelas']);

    $data_kalender[] = [
        'id_tugas'     => (int) $tugas['id'],
        'judul_tugas'  => $tugas['judul'],
        'nama_kelas'   => $tugas['nama_kelas'],
        'kode_kelas'   => $tugas['kode_kelas'],
        'tanggal'      => date('Y-m-d', $waktu_deadline),
        'jam'          => date('H:i', $waktu_deadline),
        'sudah_kumpul' => $sudah,
        'lewat'        => $lewat,
        'link_tugas'   => BASE . '/mahasiswa/detail_tugas.php?id=' . (int) $tugas['id'],
        'link_gcal'    => $link_gcal
    ];
}

// Hitung rata-rata nilai dan progres baca materi
$rata_nilai = ($jumlah_dinilai > 0) ? number_format($total_nilai / $jumlah_dinilai, 1) : '-';

$semua_materi  = 0;
$semua_dibaca  = 0;
$periode_aktif = (count($daftar_kelas) > 0) ? $daftar_kelas[0]['tahun_ajaran'] : date('Y');

foreach ($daftar_kelas as $kelas) {
    $semua_materi += (int) $kelas['total_materi'];
    $semua_dibaca += (int) $kelas['materi_dibaca'];
}
$persen_materi = ($semua_materi > 0) ? round(($semua_dibaca / $semua_materi) * 100) : 0;

top('Dashboard', 'mahasiswa/dashboard.php', false);
?>

<div class="split">
    <div class="l dash-mhs">

        <!-- HEADER SAMBUTAN -->
        <div class="mhs-header">
            <div>
                <h1>Halo, <?php echo e($nama_mahasiswa); ?></h1>
                <p class="mhs-sub">Periode <strong><?php echo e($periode_aktif); ?></strong> &middot; <?php echo count($daftar_kelas); ?> mata kuliah aktif</p>
            </div>
            <a class="mhs-tombol" href="<?php echo BASE; ?>/mahasiswa/grades.php">Lihat Nilai &rsaquo;</a>
        </div>

        <!-- BANNER HITUNG MUNDUR DEADLINE TERDEKAT -->
        <?php if ($tugas_terdekat !== null) { ?>
            <div class="mhs-banner-fokus">
                <div class="fokus-info">
                    <span class="fokus-label">Deadline Terdekat</span>
                    <strong><?php echo e($tugas_terdekat['judul']); ?></strong>
                    <small><?php echo e($tugas_terdekat['nama_kelas']); ?> &middot; Week <?php echo (int) $tugas_terdekat['week']; ?> &middot; <?php echo e(hari($tugas_terdekat['dl']) . ', ' . date('H:i', strtotime($tugas_terdekat['dl']))); ?></small>
                </div>
                <div class="fokus-kanan">
                    <div class="fokus-timer" id="hitung-mundur" data-target="<?php echo strtotime($tugas_terdekat['dl']); ?>">Menghitung...</div>
                    <a class="mhs-tombol tombol-emas" href="<?php echo BASE . '/mahasiswa/detail_tugas.php?id=' . (int) $tugas_terdekat['id']; ?>">Kerjakan Sekarang</a>
                </div>
            </div>
        <?php } else { ?>
            <div class="mhs-banner-aman">
                <div>
                    <strong>Semua deadline mendatang sudah aman</strong>
                    <small><?php echo ($jumlah_terlewat > 0) ? ('Masih ada ' . $jumlah_terlewat . ' tugas yang melewati batas waktu.') : 'Tidak ada tugas yang belum dikumpulkan saat ini.'; ?></small>
                </div>
                <span class="tag-aman"><?php echo $jumlah_terkumpul; ?> Terkumpul</span>
            </div>
        <?php } ?>

        <!-- STRIP 4 RINGKASAN BELAJAR -->
        <div class="mhs-strip-ringkas">
            <div class="ringkas-item">
                <span class="ringkas-label">Belum Kumpul</span>
                <strong class="ringkas-angka<?php echo ($jumlah_belum > 0) ? ' angka-merah' : ''; ?>"><?php echo $jumlah_belum; ?></strong>
                <span class="ringkas-ket"><?php echo $jumlah_terlewat; ?> lewat deadline</span>
            </div>
            <div class="ringkas-item">
                <span class="ringkas-label">Sudah Kumpul</span>
                <strong class="ringkas-angka angka-hijau"><?php echo $jumlah_terkumpul; ?></strong>
                <span class="ringkas-ket">dari <?php echo count($daftar_tugas); ?> total tugas</span>
            </div>
            <div class="ringkas-item">
                <span class="ringkas-label">Rata-rata Nilai</span>
                <strong class="ringkas-angka"><?php echo $rata_nilai; ?></strong>
                <span class="ringkas-ket"><?php echo $jumlah_dinilai; ?> tugas dinilai</span>
            </div>
            <div class="ringkas-item">
                <span class="ringkas-label">Materi Dibaca</span>
                <strong class="ringkas-angka"><?php echo $persen_materi; ?>%</strong>
                <span class="ringkas-ket"><?php echo $semua_dibaca . ' / ' . $semua_materi; ?> materi</span>
            </div>
        </div>

        <!-- PROGRES PER MATA KULIAH (KLIK UNTUK FILTER TUGAS) -->
        <?php if (count($daftar_kelas) > 0) { ?>
            <div class="mhs-panel">
                <div class="panel-atas">
                    <div>
                        <h2>Progres Mata Kuliah</h2>
                        <p class="panel-ket">Klik mata kuliah untuk menyaring daftar tugas di bawah</p>
                    </div>
                    <button type="button" class="mhs-tombol-kecil" id="tombol-reset-kelas" style="display:none;">Tampilkan Semua Kelas</button>
                </div>

                <div class="grid-kelas">
                    <?php foreach ($daftar_kelas as $kelas) {
                        $persen_baca = ((int) $kelas['total_materi'] > 0)
                            ? round(((int) $kelas['materi_dibaca'] / (int) $kelas['total_materi']) * 100)
                            : 0;
                    ?>
                        <button type="button" class="kartu-kelas" data-id-kelas="<?php echo (int) $kelas['id']; ?>" data-nama-kelas="<?php echo e($kelas['nama']); ?>">
                            <div class="kelas-baris-atas">
                                <span class="kode-mk"><?php echo e($kelas['kode']); ?></span>
                                <span class="angka-persen"><?php echo $persen_baca; ?>%</span>
                            </div>
                            <strong class="nama-mk"><?php echo e($kelas['nama']); ?></strong>
                            <div class="batang-progres">
                                <div class="isi-progres" style="width: <?php echo $persen_baca; ?>%;"></div>
                            </div>
                            <span class="ket-mk">
                                Materi: <?php echo (int) $kelas['materi_dibaca'] . '/' . (int) $kelas['total_materi']; ?>
                                &middot; Tugas: <?php echo (int) $kelas['tugas_kumpul'] . '/' . (int) $kelas['total_tugas']; ?>
                            </span>
                        </button>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <!-- DAFTAR TUGAS INTERAKTIF (TAB FILTER + CARI LANGSUNG) -->
        <div class="mhs-panel">
            <div class="panel-atas">
                <div>
                    <h2>Daftar Tugas <span class="label-filter-mk" id="label-filter-mk"></span></h2>
                    <p class="panel-ket">Filter cepat berdasarkan status atau ketik judul tugas</p>
                </div>
                <input type="text" id="kotak-cari-tugas" class="kotak-cari" placeholder="Cari tugas atau matkul..." />
            </div>

            <div class="baris-tab" id="baris-tab-status">
                <button type="button" class="tombol-tab aktif" data-filter="semua">Semua (<?php echo count($daftar_tugas); ?>)</button>
                <button type="button" class="tombol-tab" data-filter="belum">Belum Kumpul (<?php echo $jumlah_belum; ?>)</button>
                <button type="button" class="tombol-tab" data-filter="terkumpul">Terkumpul (<?php echo $jumlah_terkumpul; ?>)</button>
                <button type="button" class="tombol-tab" data-filter="terlewat">Terlewat (<?php echo $jumlah_terlewat; ?>)</button>
            </div>

            <div class="daftar-kartu-tugas" id="wadah-daftar-tugas">
                <?php if (count($daftar_tugas) === 0) { ?>
                    <div class="info-kosong">Belum ada tugas yang terdaftar pada kelas kamu.</div>
                <?php } else {
                    foreach ($daftar_tugas as $tugas) {
                        $waktu_deadline = strtotime($tugas['dl']);
                        $sudah          = ((int) $tugas['sudah_kumpul'] > 0);
                        $lewat          = (!$sudah && $waktu_deadline < $waktu_sekarang);

                        if ($sudah) {
                            $status_kunci = 'terkumpul';
                            $class_garis  = 'garis-hijau';
                            $badge_html   = '<span class="badge-status badge-hijau">Terkumpul</span>';
                        } elseif ($lewat) {
                            $status_kunci = 'terlewat';
                            $class_garis  = 'garis-merah';
                            $badge_html   = '<span class="badge-status badge-merah">Terlewat</span>';
                        } else {
                            $status_kunci = 'belum';
                            $class_garis  = 'garis-kuning';
                            $badge_html   = '<span class="badge-status badge-kuning">Belum Kumpul</span>';
                        }

                        $teks_cari = strtolower($tugas['judul'] . ' ' . $tugas['nama_kelas'] . ' ' . $tugas['kode_kelas']);
                ?>
                    <a class="kartu-tugas <?php echo $class_garis; ?>"
                       href="<?php echo BASE . '/mahasiswa/detail_tugas.php?id=' . (int) $tugas['id']; ?>"
                       data-status="<?php echo $status_kunci; ?>"
                       data-kelas="<?php echo (int) $tugas['kelas_id']; ?>"
                       data-cari="<?php echo e($teks_cari); ?>">
                        <div class="tugas-kiri">
                            <span class="kode-mk"><?php echo e($tugas['kode_kelas']); ?> &middot; W<?php echo (int) $tugas['week']; ?></span>
                            <strong><?php echo e($tugas['judul']); ?></strong>
                            <small><?php echo e($tugas['nama_kelas']); ?> &middot; Batas: <?php echo e(hari($tugas['dl']) . ', ' . date('H:i', $waktu_deadline)); ?></small>
                        </div>
                        <div class="tugas-kanan">
                            <?php if ($tugas['nilai_tugas'] !== null && $tugas['nilai_tugas'] !== '') { ?>
                                <span class="badge-nilai">Nilai: <?php echo e($tugas['nilai_tugas']); ?></span>
                            <?php } ?>
                            <?php echo $badge_html; ?>
                        </div>
                    </a>
                <?php }
                } ?>
                <div class="info-kosong" id="pesan-filter-kosong" style="display:none;">Tidak ada tugas yang cocok dengan filter ini.</div>
            </div>
        </div>

        <!-- KALENDER INTERAKTIF -->
        <div class="mhs-panel kalender-kotak">
            <div class="kalender-header">
                <div class="kalender-navigasi">
                    <button type="button" class="kalender-tombol-panah" id="tombol-bulan-lalu" title="Bulan sebelumnya">&lsaquo;</button>
                    <strong id="judul-bulan">Kalender</strong>
                    <button type="button" class="kalender-tombol-panah" id="tombol-bulan-depan" title="Bulan berikutnya">&rsaquo;</button>
                    <button type="button" class="kalender-tombol" id="tombol-hari-ini">Hari Ini</button>
                </div>
                <div class="kalender-keterangan">
                    <span><i class="titik-status status-belum"></i>Belum kumpul</span>
                    <span><i class="titik-status status-selesai"></i>Terkumpul</span>
                </div>
            </div>

            <div class="kalender-nama-hari">
                <span>MIN</span><span>SEN</span><span>SEL</span><span>RAB</span><span>KAM</span><span>JUM</span><span>SAB</span>
            </div>
            <div class="kalender-grid" id="grid-tanggal"></div>

            <div class="kalender-detail">
                <div class="detail-judul" id="judul-detail">Pilih tanggal untuk melihat jadwal tugas</div>
                <div id="isi-detail"></div>
            </div>
        </div>

    </div>
    <?php panel($id_mahasiswa, 'mahasiswa'); ?>
</div>

<script type="text/javascript">//<![CDATA[
(function () {
    // ===== 1. HITUNG MUNDUR REAL-TIME =====
    var elemenTimer = document.getElementById('hitung-mundur');
    if (elemenTimer) {
        var targetDetik = parseInt(elemenTimer.getAttribute('data-target'), 10);

        function perbaruiTimer() {
            var sisa = targetDetik - Math.floor(Date.now() / 1000);
            if (sisa <= 0) {
                elemenTimer.textContent = 'Batas waktu berakhir';
                return;
            }
            var hari  = Math.floor(sisa / 86400);
            var jam   = Math.floor((sisa % 86400) / 3600);
            var menit = Math.floor((sisa % 3600) / 60);
            var detik = sisa % 60;

            var pad = function (n) { return (n < 10 ? '0' : '') + n; };
            var teks = (hari > 0 ? hari + ' hari ' : '') + pad(jam) + ':' + pad(menit) + ':' + pad(detik);
            elemenTimer.textContent = 'Sisa ' + teks;
        }

        perbaruiTimer();
        setInterval(perbaruiTimer, 1000);
    }

    // ===== 2. FILTER TAB, FILTER KELAS & PENCARIAN LANGSUNG =====
    var filterStatusAktif = 'semua';
    var filterKelasAktif  = '';
    var kotakCari         = document.getElementById('kotak-cari-tugas');
    var tombolResetKelas  = document.getElementById('tombol-reset-kelas');
    var labelFilterMk     = document.getElementById('label-filter-mk');
    var pesanKosong       = document.getElementById('pesan-filter-kosong');
    var semuaKartuTugas   = document.querySelectorAll('#wadah-daftar-tugas .kartu-tugas');
    var semuaTombolTab    = document.querySelectorAll('#baris-tab-status .tombol-tab');
    var semuaKartuKelas   = document.querySelectorAll('.grid-kelas .kartu-kelas');

    function terapkanFilterTugas() {
        var kataKunci = kotakCari ? kotakCari.value.toLowerCase().trim() : '';
        var jumlahTampil = 0;

        for (var i = 0; i < semuaKartuTugas.length; i++) {
            var kartu  = semuaKartuTugas[i];
            var status = kartu.getAttribute('data-status');
            var kelas  = kartu.getAttribute('data-kelas');
            var teks   = kartu.getAttribute('data-cari');

            var cocokStatus = (filterStatusAktif === 'semua')
                           || (filterStatusAktif === 'belum' && (status === 'belum' || status === 'terlewat'))
                           || (status === filterStatusAktif);
            var cocokKelas  = (filterKelasAktif === '' || kelas === filterKelasAktif);
            var cocokCari   = (kataKunci === '' || teks.indexOf(kataKunci) !== -1);

            if (cocokStatus && cocokKelas && cocokCari) {
                kartu.style.display = 'flex';
                jumlahTampil++;
            } else {
                kartu.style.display = 'none';
            }
        }

        if (pesanKosong) {
            pesanKosong.style.display = (semuaKartuTugas.length > 0 && jumlahTampil === 0) ? 'block' : 'none';
        }
    }

    for (var t = 0; t < semuaTombolTab.length; t++) {
        semuaTombolTab[t].onclick = function () {
            for (var x = 0; x < semuaTombolTab.length; x++) {
                semuaTombolTab[x].className = 'tombol-tab';
            }
            this.className = 'tombol-tab aktif';
            filterStatusAktif = this.getAttribute('data-filter');
            terapkanFilterTugas();
        };
    }

    for (var k = 0; k < semuaKartuKelas.length; k++) {
        semuaKartuKelas[k].onclick = function () {
            var idKlik   = this.getAttribute('data-id-kelas');
            var namaKlik = this.getAttribute('data-nama-kelas');

            if (filterKelasAktif === idKlik) {
                filterKelasAktif = '';
                this.className = 'kartu-kelas';
                if (labelFilterMk) labelFilterMk.textContent = '';
                if (tombolResetKelas) tombolResetKelas.style.display = 'none';
            } else {
                for (var y = 0; y < semuaKartuKelas.length; y++) {
                    semuaKartuKelas[y].className = 'kartu-kelas';
                }
                filterKelasAktif = idKlik;
                this.className = 'kartu-kelas dipilih';
                if (labelFilterMk) labelFilterMk.textContent = '— ' + namaKlik;
                if (tombolResetKelas) tombolResetKelas.style.display = 'inline-flex';
            }
            terapkanFilterTugas();
        };
    }

    if (tombolResetKelas) {
        tombolResetKelas.onclick = function () {
            filterKelasAktif = '';
            for (var y = 0; y < semuaKartuKelas.length; y++) {
                semuaKartuKelas[y].className = 'kartu-kelas';
            }
            if (labelFilterMk) labelFilterMk.textContent = '';
            this.style.display = 'none';
            terapkanFilterTugas();
        };
    }

    if (kotakCari) {
        kotakCari.oninput = terapkanFilterTugas;
    }

    // ===== 3. KALENDER INTERAKTIF =====
    var daftarTugas = <?php echo json_encode($data_kalender, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    var namaBulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    var tugasPerTanggal = {};
    for (var i = 0; i < daftarTugas.length; i++) {
        var itemTugas = daftarTugas[i];
        if (!tugasPerTanggal[itemTugas.tanggal]) {
            tugasPerTanggal[itemTugas.tanggal] = [];
        }
        tugasPerTanggal[itemTugas.tanggal].push(itemTugas);
    }

    function duaDigit(angka) {
        return (angka < 10 ? '0' : '') + angka;
    }

    function amankanTeks(teks) {
        return String(teks)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    var hariIni        = new Date();
    var tahunTampil    = hariIni.getFullYear();
    var bulanTampil    = hariIni.getMonth();
    var tanggalHariIni = hariIni.getFullYear() + '-' + duaDigit(hariIni.getMonth() + 1) + '-' + duaDigit(hariIni.getDate());
    var tanggalDipilih = tanggalHariIni;

    var judulBulan    = document.getElementById('judul-bulan');
    var kotakKalender = document.getElementById('grid-tanggal');
    var judulDetail   = document.getElementById('judul-detail');
    var isiDetail     = document.getElementById('isi-detail');

    function tampilkanDetailTanggal(tanggalKunci) {
        tanggalDipilih = tanggalKunci;

        var bagian        = tanggalKunci.split('-');
        var labelTanggal  = parseInt(bagian[2], 10) + ' ' + namaBulan[parseInt(bagian[1], 10) - 1] + ' ' + bagian[0];
        var daftarHariIni = tugasPerTanggal[tanggalKunci] || [];

        judulDetail.innerHTML = 'Jadwal Tugas &middot; ' + amankanTeks(labelTanggal) + ' (' + daftarHariIni.length + ')';

        if (daftarHariIni.length === 0) {
            isiDetail.innerHTML = '<div class="detail-kosong">Tidak ada deadline tugas pada tanggal ini.</div>';
            return;
        }

        var htmlDetail = '';
        for (var j = 0; j < daftarHariIni.length; j++) {
            var item        = daftarHariIni[j];
            var classStatus = item.sudah_kumpul ? 'status-selesai' : 'status-belum';
            var teksStatus  = item.sudah_kumpul ? 'Terkumpul' : ('Deadline ' + item.jam);

            htmlDetail += '<div class="item-tugas">'
                        + '<div class="info-tugas">'
                        + '<strong>' + amankanTeks(item.judul_tugas) + '</strong>'
                        + '<small>' + amankanTeks(item.nama_kelas) + ' &middot; <span class="teks-status ' + classStatus + '">' + amankanTeks(teksStatus) + '</span></small>'
                        + '</div>'
                        + '<div class="aksi-tugas">'
                        + '<a class="kalender-tombol" href="' + amankanTeks(item.link_gcal) + '" target="_blank">+ Google Cal</a>'
                        + '<a class="kalender-tombol tombol-biru" href="' + amankanTeks(item.link_tugas) + '">Buka</a>'
                        + '</div>'
                        + '</div>';
        }
        isiDetail.innerHTML = htmlDetail;
    }

    function gambarKalender() {
        judulBulan.textContent = namaBulan[bulanTampil] + ' ' + tahunTampil;

        var hariPertama   = new Date(tahunTampil, bulanTampil, 1).getDay();
        var jumlahTanggal = new Date(tahunTampil, bulanTampil + 1, 0).getDate();
        var htmlKotak     = '';

        for (var kosong = 0; kosong < hariPertama; kosong++) {
            htmlKotak += '<div class="kotak-tanggal kotak-kosong"></div>';
        }

        for (var tgl = 1; tgl <= jumlahTanggal; tgl++) {
            var kunciTanggal  = tahunTampil + '-' + duaDigit(bulanTampil + 1) + '-' + duaDigit(tgl);
            var daftarTanggal = tugasPerTanggal[kunciTanggal] || [];

            var classKotak = 'kotak-tanggal';
            if (kunciTanggal === tanggalHariIni) classKotak += ' hari-ini';
            if (kunciTanggal === tanggalDipilih) classKotak += ' sedang-dipilih';

            var titikTugas = '';
            for (var m = 0; m < Math.min(daftarTanggal.length, 3); m++) {
                var warnaTitik = daftarTanggal[m].sudah_kumpul ? 'status-selesai' : 'status-belum';
                titikTugas += '<i class="titik-status ' + warnaTitik + '"></i>';
            }

            htmlKotak += '<button type="button" class="' + classKotak + '" data-tanggal="' + kunciTanggal + '">'
                       + '<span class="angka-tanggal">' + tgl + '</span>'
                       + (titikTugas ? '<span class="kumpulan-titik">' + titikTugas + '</span>' : '')
                       + '</button>';
        }

        kotakKalender.innerHTML = htmlKotak;

        var semuaTombolTanggal = kotakKalender.getElementsByTagName('button');
        for (var n = 0; n < semuaTombolTanggal.length; n++) {
            semuaTombolTanggal[n].onclick = function () {
                var tanggalKlik = this.getAttribute('data-tanggal');
                tampilkanDetailTanggal(tanggalKlik);
                gambarKalender();
            };
        }
    }

    document.getElementById('tombol-bulan-lalu').onclick = function () {
        bulanTampil--;
        if (bulanTampil < 0) { bulanTampil = 11; tahunTampil--; }
        gambarKalender();
    };
    document.getElementById('tombol-bulan-depan').onclick = function () {
        bulanTampil++;
        if (bulanTampil > 11) { bulanTampil = 0; tahunTampil++; }
        gambarKalender();
    };
    document.getElementById('tombol-hari-ini').onclick = function () {
        tahunTampil = hariIni.getFullYear();
        bulanTampil = hariIni.getMonth();
        tampilkanDetailTanggal(tanggalHariIni);
        gambarKalender();
    };

    gambarKalender();
    tampilkanDetailTanggal(tanggalHariIni);
})();
//]]></script>

<?php
bottom();
?>