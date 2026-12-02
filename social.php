<?php
require 'config.php';

if (empty($_SESSION['u'])) {
    go('index.xhtml');
}

require 'includes/layout.php';

$u       = $_SESSION['u'];
$my_role = $u['role'] ?? 'mahasiswa';
$my_id   = (int) ($u['id'] ?? 0);
$my_key  = $my_role . ':' . $my_id;
$conn    = db();

$contacts = [];

$res_dosen = mysqli_query($conn, "SELECT id, nama, npp AS kode FROM lms_dosen.dosen ORDER BY nama ASC");
while ($d = mysqli_fetch_assoc($res_dosen)) {
    $key = 'dosen:' . (int) $d['id'];
    if ($key !== $my_key) {
        if (isset($d['kode'])) {
            $kode = $d['kode'];
        } else {
            $kode = '';
        }
        $contacts[] = [
            'key'  => $key,
            'nama' => $d['nama'],
            'role' => 'dosen',
            'kode' => $kode,
        ];
    }
}

$res_mhs = mysqli_query($conn, "SELECT id, nama, npm AS kode FROM lms_mahasiswa.mahasiswa ORDER BY nama ASC");
while ($m = mysqli_fetch_assoc($res_mhs)) {
    $key = 'mahasiswa:' . (int) $m['id'];
    if ($key !== $my_key) {
        if (isset($m['kode'])) {
            $kode = $m['kode'];
        } else {
            $kode = '';
        }
        $contacts[] = [
            'key'  => $key,
            'nama' => $m['nama'],
            'role' => 'mahasiswa',
            'kode' => $kode,
        ];
    }
}

top('Social', 'social.php', true, ['social.css']);
?>

<div class="box">
    <div class="social-chat-wrap">
        <div class="social-sidebar">
            <div class="social-sidebar-top">
                <input type="text" id="socialSearch" class="social-search" placeholder="Cari nama, NPM, atau NPP..." />
                <div class="social-filter-tabs">
                    <button type="button" class="social-filter-btn active" data-role="all">Semua</button>
                    <button type="button" class="social-filter-btn" data-role="dosen">Dosen</button>
                    <button type="button" class="social-filter-btn" data-role="mahasiswa">Mahasiswa</button>
                </div>
            </div>
            <div class="social-user-list" id="socialUserList">
                <?php foreach ($contacts as $c): ?>
                    <div class="social-user-item"
                         data-role="<?= e($c['role']) ?>"
                         data-search="<?= e(strtolower($c['nama'] . ' ' . $c['kode'])) ?>"
                         onclick="openChat('<?= e($c['key']) ?>', '<?= e($c['nama']) ?>', '<?= e($c['role']) ?>', this)">
                        <div>
                            <span class="social-user-name"><?= e($c['nama']) ?></span>
                            <?php if (!empty($c['kode'])): ?>
                                <span class="social-user-sub"><?= e($c['kode']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="social-user-right">
                            <span class="social-unread-badge" id="unread-<?= e($c['key']) ?>" style="display:none;">0</span>
                            <span class="social-badge <?= $c['role'] === 'dosen' ? 'badge-dosen' : 'badge-mahasiswa' ?>">
                                <?= e($c['role']) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="social-main">
            <div class="social-chat-header" id="socialChatHeader">Pilih kontak untuk mulai chat</div>
            <div class="social-messages" id="socialMessages">
                <div class="social-empty">Pilih kontak untuk mulai chat</div>
            </div>
            <form class="social-form" id="socialChatForm">
                <input type="text" id="socialMsgInput" placeholder="Tulis pesan..." autocomplete="off" required="required" />
                <button type="submit">Kirim</button>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
    const currentUserKey = <?= json_encode($my_key) ?>;
</script>
<script type="text/javascript" src="<?= BASE ?>/js/social.js"></script>

<?php
bottom();
?>