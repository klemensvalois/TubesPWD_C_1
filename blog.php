<?php
require 'config.php';

if (empty($_SESSION['u'])) {
    go('index.php');
}

require 'includes/layout.php';

top('Blog', 'blog.php', false, ['blog.css']);

$posts = [
    [
        'kategori' => 'Travel',
        'judul'    => 'Train Or Bus Journey? Which one suits?',
        'gambar'   => 'kereta-bus.jpg',
        'ringkasan'=> 'Perbandingan kenyamanan, waktu tempuh, dan biaya antara perjalanan kereta dan bus antarkota untuk berbagai kebutuhan perjalanan.'
    ],
    [
        'kategori' => 'Tips',
        'judul'    => 'Best Website to research for your next project',
        'gambar'   => 'best-website.png',
        'ringkasan'=> 'Kumpulan situs referensi dan riset praktis untuk membantu menyusun ide, data, serta alur kerja proyek baru secara lebih terarah.'
    ],
    [
        'kategori' => 'Sports',
        'judul'    => 'How to Be a Dancer in 2023 with proper skills?',
        'gambar'   => 'how-to-be-dancer.jpg',
        'ringkasan'=> 'Panduan dasar melatih ritme, kelenturan tubuh, dan konsistensi latihan agar teknik menari berkembang secara bertahap.'
    ],
    [
        'kategori' => 'Career',
        'judul'    => 'How to build strong portfolio and get a Job in UI/UX',
        'gambar'   => 'portofolio.jpg',
        'ringkasan'=> 'Langkah menyusun studi kasus desain yang jelas, menonjolkan proses berpikir, dan menyiapkan portofolio yang relevan untuk rekruter.'
    ],
    [
        'kategori' => 'Develop',
        'judul'    => 'How to start export import business from home?',
        'gambar'   => 'business.jpg',
        'ringkasan'=> 'Gambaran awal memulai usaha ekspor-impor dari rumah, mulai dari riset pasar, perizinan dasar, hingga koordinasi pengiriman barang.'
    ],
    [
        'kategori' => 'Campus',
        'judul'    => 'Belajar efektif: mengatur waktu tugas dan ujian',
        'gambar'   => 'belajar-efektif.jpg',
        'ringkasan'=> 'Strategi membagi prioritas tugas praktikum, catatan kuliah, dan jadwal belajar mingguan supaya tidak menumpuk menjelang ujian.'
    ],
];
?>

<div class="blog">
    <?php foreach ($posts as $p) { ?>
        <div>
            <div class="img">
                <img src="<?php echo BASE . '/images/' . e($p['gambar']); ?>" alt="<?php echo e($p['judul']); ?>" />
            </div>
            <small><?php echo e($p['kategori']); ?> &middot; 13 March 2023</small>
            <h3><?php echo e($p['judul']); ?></h3>
            <p><?php echo e($p['ringkasan']); ?></p>
            <a href="#">Read More...</a>
        </div>
    <?php } ?>
</div>

<?php
bottom();
?>