<?php
require 'config.php';
require 'includes/layout.php';

if (empty($_SESSION['u'])) {
    go('index.xhtml');
}

if (($_SESSION['u']['role'] ?? '') !== 'admin') {
    go('dashboard.php');
}

$error = '';
$nama  = '';
$npm   = '';
$email = '';
$telp  = '';
$fak   = 0;
$prodi = 0;
$conn  = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();

    $nama  = trim($_POST['nama'] ?? '');
    $npm   = trim($_POST['npm'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telp  = trim($_POST['telp'] ?? '');
    $fak   = (int) ($_POST['fak'] ?? 0);
    $prodi = (int) ($_POST['prodi'] ?? 0);
    $pw    = $_POST['pw'] ?? '';

    $adaYangKosong = ($nama === '' || $npm === '' || $email === '' || $pw === '');
    $npmValid      = preg_match('/^\d{6,12}$/', $npm);
    $emailValid    = filter_var($email, FILTER_VALIDATE_EMAIL);
    $pwCukup       = strlen($pw) >= 8;
    $fakProdiValid = ($fak > 0 && $prodi > 0);

    if ($adaYangKosong) {
        $error = 'Nama, NPM, email, dan password wajib diisi.';
    } elseif (!$npmValid) {
        $error = 'NPM harus berupa angka 6 sampai 12 digit.';
    } elseif (!$emailValid) {
        $error = 'Format email tidak valid.';
    } elseif (!$pwCukup) {
        $error = 'Password minimal 8 karakter.';
    } elseif (!$fakProdiValid) {
        $error = 'Silakan pilih fakultas dan program studi.';
    } else {
        $stmt_prodi = mysqli_prepare($conn, "SELECT id FROM lms_admin.prodi WHERE id = ? AND fakultas_id = ?");
        mysqli_stmt_bind_param($stmt_prodi, 'ii', $prodi, $fak);
        mysqli_stmt_execute($stmt_prodi);
        $res_prodi = mysqli_stmt_get_result($stmt_prodi);
        $cekProdi = mysqli_fetch_assoc($res_prodi);
        mysqli_stmt_close($stmt_prodi);

        $stmt_npm = mysqli_prepare($conn, "SELECT id FROM lms_mahasiswa.mahasiswa WHERE npm = ?");
        mysqli_stmt_bind_param($stmt_npm, 's', $npm);
        mysqli_stmt_execute($stmt_npm);
        $res_npm = mysqli_stmt_get_result($stmt_npm);
        $cekNpm = mysqli_fetch_assoc($res_npm);
        mysqli_stmt_close($stmt_npm);

        $stmt_email = mysqli_prepare($conn, "SELECT id FROM lms_mahasiswa.mahasiswa WHERE email = ?");
        mysqli_stmt_bind_param($stmt_email, 's', $email);
        mysqli_stmt_execute($stmt_email);
        $res_email = mysqli_stmt_get_result($stmt_email);
        $cekEmail = mysqli_fetch_assoc($res_email);
        mysqli_stmt_close($stmt_email);

        if (!$cekProdi) {
            $error = 'Program studi tidak sesuai dengan fakultas yang dipilih.';
        } elseif ($cekNpm) {
            $error = 'NPM sudah terdaftar.';
        } elseif ($cekEmail) {
            $error = 'Email sudah terdaftar.';
        } else {
            try {
                $hash = password_hash($pw, PASSWORD_BCRYPT);
                
                $stmt_insert = mysqli_prepare($conn, "INSERT INTO lms_mahasiswa.mahasiswa (npm, nama, email, telp, fakultas_id, prodi_id, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_insert, 'ssssiis', $npm, $nama, $email, $telp, $fak, $prodi, $hash);
                mysqli_stmt_execute($stmt_insert);
                mysqli_stmt_close($stmt_insert);

                go('index.xhtml?msg=' . urlencode('Registrasi berhasil, silakan login.'));
            } catch (Exception $ex) {
                $error = 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.';
            }
        }
    }
}

$fakultas = [];
$res_fak = mysqli_query($conn, "SELECT * FROM lms_admin.fakultas");
while ($row = mysqli_fetch_assoc($res_fak)) {
    $fakultas[] = $row;
}

$prodiList = [];
$res_prodi_all = mysqli_query($conn, "SELECT * FROM lms_admin.prodi");
while ($row = mysqli_fetch_assoc($res_prodi_all)) {
    $prodiList[] = $row;
}

auth_top('Registrasi');
?>

<form method="post" action="register.php" id="form-register">
    <h1>Registrasi Mahasiswa</h1>
    
    <?php
    if ($error !== '') {
        echo '<div class="flash bad">' . e($error) . '</div>';
    }
    echo csrf();
    ?>

    <fieldset>
        <legend>Data Akun Mahasiswa</legend>

        <p>
            <label for="reg_nama">Nama
                <input type="text" id="reg_nama" name="nama" value="<?php echo e($nama); ?>" />
            </label>
        </p>

        <p>
            <label for="reg_npm">NPM
                <input type="text" id="reg_npm" name="npm" value="<?php echo e($npm); ?>" />
            </label>
            <span id="pesan_npm"></span>
        </p>

        <p>
            <label for="reg_email">Email
                <input type="text" id="reg_email" name="email" value="<?php echo e($email); ?>" />
            </label>
            <span id="pesan_email"></span>
        </p>

        <p>
            <label for="reg_telp">No. telepon
                <input type="text" id="reg_telp" name="telp" value="<?php echo e($telp); ?>" />
            </label>
        </p>

        <p>
            <label for="reg_fak">Fakultas
                <select id="reg_fak" name="fak">
                    <?php foreach ($fakultas as $f) { ?>
                        <?php
                        if ($fak == $f['id']) {
                            $pilihFak = ' selected="selected"';
                        } else {
                            $pilihFak = '';
                        }
                        ?>
                        <option value="<?php echo $f['id']; ?>"<?php echo $pilihFak; ?>>
                            <?php echo e($f['nama']); ?>
                        </option>
                    <?php } ?>
                </select>
            </label>
        </p>

        <p>
            <label for="reg_prodi">Program studi
                <select id="reg_prodi" name="prodi">
                    <?php foreach ($prodiList as $p) { ?>
                        <?php
                        if ($prodi == $p['id']) {
                            $pilihProdi = ' selected="selected"';
                        } else {
                            $pilihProdi = '';
                        }
                        ?>
                        <option value="<?php echo $p['id']; ?>" data-fak="<?php echo $p['fakultas_id']; ?>"<?php echo $pilihProdi; ?>>
                            <?php echo e($p['nama']); ?>
                        </option>
                    <?php } ?>
                </select>
            </label>
        </p>

        <p>
            <label for="reg_pw">Password
                <input type="password" id="reg_pw" name="pw" />
            </label>
        </p>

        <p>
            <button type="submit" id="btn_daftar">Daftar</button>
        </p>
    </fieldset>

    <p><a href="index.xhtml">Kembali ke login</a></p>
</form>

<?php
bottom();
?>