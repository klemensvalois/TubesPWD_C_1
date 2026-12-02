<?php

function ini($name)
{
    $parts = preg_split('/\s+/', trim($name));
    $awal  = substr($parts[0], 0, 1);
    $kedua = isset($parts[1]) ? substr($parts[1], 0, 1) : '';
    return strtoupper($awal . $kedua);
}

function hari($datetime)
{
    $days   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $months = [
        '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $t     = strtotime($datetime);
    $hari  = $days[(int) date('w', $t)];
    $tgl   = (int) date('j', $t);
    $bulan = $months[(int) date('n', $t)];
    $tahun = date('Y', $t);
    
    return $hari . ', ' . $tgl . ' ' . $bulan . ' ' . $tahun;
}

function nomor_id_user($user)
{
    if (empty($user['id'])) {
        return '';
    }
    
    $conn = db();
    try {
        if ($user['role'] === 'mahasiswa') {
            $stmt = mysqli_prepare($conn, "SELECT npm FROM lms_mahasiswa.mahasiswa WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $user['id']);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);
            return $row ? (string) $row['npm'] : '';
        }
        
        if ($user['role'] === 'dosen') {
            $stmt = mysqli_prepare($conn, "SELECT npp FROM lms_dosen.dosen WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $user['id']);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);
            return $row ? (string) $row['npp'] : '';
        }
    } catch (Throwable $e) {
        return '';
    }
    return '';
}

function jumlah_tanggapan_baru($nomor_id, $role)
{
    if ($nomor_id === '') {
        return 0;
    }
    
    $conn = db();
    try {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM lms_admin.laporan WHERE nomor_id = ? AND pelapor_role = ? AND tanggapan <> '' AND dibaca = 0");
        mysqli_stmt_bind_param($stmt, 'ss', $nomor_id, $role);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);
        return $row ? (int) $row['total'] : 0;
    } catch (Throwable $e) {
        return 0;
    }
}

function banner_tanggapan($nomor_id, $role)
{
    $n = jumlah_tanggapan_baru($nomor_id, $role);
    
    if ($n < 1) {
        return '';
    }
    
    return '<div style="background:#e8f0fe;border:1px solid #b6ccf5;border-left:4px solid #1967d2;'
         . 'border-radius:10px;padding:12px 16px;margin-bottom:18px;color:#174ea6">'
         . 'Admin sudah menanggapi laporan kamu (<strong>' . $n . ' tanggapan baru</strong>). '
         . '<a href="' . BASE . '/panduan.php#laporan-saya" style="color:#174ea6;font-weight:700">Lihat tanggapan</a>'
         . '</div>';
}

function menu($role)
{
    if ($role === 'admin') {
        return [
            'dashboard.php'              => ['Dashboard', '&#9635;'],
            'admin/akun.php?t=dosen'     => ['Teachers', '&#9776;'],
            'admin/akun.php?t=mahasiswa' => ['Students', '&#9776;'],
            'admin/kelas.php'            => ['Academic', '&#xf19d;'],
            'admin/laporan.php'          => ['Laporan', '&#9993;'],
        ];
    }

    if ($role === 'dosen') {
        $halamanDashboard = 'dosen/dashboard.php';
    } else {
        $halamanDashboard = 'mahasiswa/dashboard.php';
    }
    
    $menu = [
        'dashboard.php' => ['Home', '&#8962;'],
        $halamanDashboard  => ['Dashboard', '&#9635;'],
        'profile.php'   => ['Profile', '&#9786;'],
    ];

    if ($role === 'dosen') {
        $menu['dosen/kelas.php'] = ['Kelas', '&#9776;'];
        $menu['dosen/nilai.php'] = ['Grades', '&#9780;'];
    } else {
        $menu['mahasiswa/grades.php'] = ['Grades', '&#9780;'];
    }

    $menu['blog.php']    = ['Blog', '&#9998;'];
    $menu['social.php']  = ['Social', '&#9741;'];
    $menu['panduan.php'] = ['Panduan', '&#9432;'];
    
    return $menu;
}

function top($title, $active, $showTitle = true, $extraCss = [])
{
    $user   = $_SESSION['u'];
    $menu   = menu($user['role']);
    $label  = isset($menu[$active][0]) ? $menu[$active][0] : $title;
    $icon   = isset($menu[$active][1]) ? $menu[$active][1] : '';
    $conn   = db();

    if ($user['role'] === 'admin') {
        $sub = 'Staff IT Universitas Atma Jaya Yogyakarta';
    } else {
        $sub = ucfirst($user['role']);
    }

    // --- TAMBAHAN: Cek apakah file fisik foto di topbar ada ---
    $fotoFisikTop = __DIR__ . '/uploads/profil/' . ($user['foto'] ?? '');
    if (!empty($user['foto']) && is_file($fotoFisikTop)) {
        $fotoTop = BASE . '/uploads/profil/' . e($user['foto']);
    } else {
        $fotoTop = '';
    }

    $unreadSocial = 0;

    if (!empty($user['role']) && !empty($user['id']) && in_array($user['role'], ['dosen', 'mahasiswa'], true)) {
        $myKey = $user['role'] . ':' . (int) $user['id'];
        try {
            $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM lms_mahasiswa.messages WHERE receiver_key = ? AND is_read = 0");
            mysqli_stmt_bind_param($stmt, 's', $myKey);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $rowUnread = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);
            
            $unreadSocial = $rowUnread ? (int) $rowUnread['total'] : 0;
        } catch (Throwable $e) {
            $unreadSocial = 0;
        }
    }

    $notifLaporan = 0;

    if ($user['role'] === 'admin') {
        try {
            $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM lms_admin.laporan WHERE status = 'baru'");
            $row = mysqli_fetch_assoc($res);
            $notifLaporan = $row ? (int) $row['total'] : 0;
        } catch (Throwable $e) {
            $notifLaporan = 0;
        }
    } else {
        $notifLaporan = jumlah_tanggapan_baru(nomor_id_user($user), $user['role']);
    }

    $searchItems = [];
    foreach ($menu as $u => $it) {
        $searchItems[] = [
            'label' => $it[0],
            'url'   => BASE . '/' . $u,
            'path'  => $u,
        ];
    }

    $pageContextItems = [];
    $allowCourseSearch = !in_array($active, ['profile.php', 'dosen/nilai.php', 'mahasiswa/grades.php'], true);
    
    if ($allowCourseSearch) {
        try {
            if ($user['role'] === 'mahasiswa') {
                $stmt = mysqli_prepare($conn, "SELECT k.* FROM lms_admin.kelas k JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id WHERE km.mhs_id = ? ORDER BY k.id DESC");
                mysqli_stmt_bind_param($stmt, 'i', $user['id']);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                
                while ($rk = mysqli_fetch_assoc($res)) {
                    $namaKelas = $rk['nama'] ?? ($rk['nama_kelas'] ?? ($rk['judul'] ?? 'Mata Kuliah'));
                    $kodeKelas = $rk['kode'] ?? ($rk['kode_mk'] ?? ($rk['semester'] ?? 'Kelas'));
                    $urlKelas  = BASE . '/mahasiswa/kelas.php?id=' . (int) $rk['id'];
                    
                    $pageContextItems[] = [
                        'group' => 'Mata Kuliah',
                        'label' => (string) $namaKelas,
                        'meta'  => (string) $kodeKelas,
                        'url'   => $urlKelas,
                    ];
                }
                mysqli_stmt_close($stmt);
            } elseif ($user['role'] === 'dosen') {
                $uid  = (int) $user['id'];
                $allK = [];
                $res  = mysqli_query($conn, "SELECT * FROM lms_admin.kelas ORDER BY id DESC");
                
                while ($row = mysqli_fetch_assoc($res)) {
                    $allK[] = $row;
                }

                $matched = [];
                foreach ($allK as $rk) {
                    $dId = $rk['dosen_id'] ?? ($rk['id_dosen'] ?? ($rk['pengajar_id'] ?? ($rk['user_id'] ?? null)));
                    if ($dId !== null && (int) $dId === $uid) {
                        $matched[] = $rk;
                    }
                }
                
                if (!empty($matched)) {
                    $rowsK = $matched;
                } else {
                    $rowsK = $allK;
                }

                foreach ($rowsK as $rk) {
                    $namaKelas = $rk['nama'] ?? ($rk['nama_kelas'] ?? ($rk['judul'] ?? 'Mata Kuliah'));
                    $kodeKelas = $rk['kode'] ?? ($rk['kode_mk'] ?? ($rk['semester'] ?? 'Kelas Dosen'));
                    $urlKelas  = BASE . '/dosen/kelas.php?id=' . (int) $rk['id'];
                    
                    $pageContextItems[] = [
                        'group' => 'Mata Kuliah',
                        'label' => (string) $namaKelas,
                        'meta'  => (string) $kodeKelas,
                        'url'   => $urlKelas,
                    ];
                }
            }
        } catch (Throwable $e) {
            $pageContextItems = [];
        }
    }

    $searchConfig = [
        'active'    => $active,
        'role'      => $user['role'],
        'base'      => BASE,
        'menus'     => $searchItems,
        'pageItems' => $pageContextItems,
    ];

    echo '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">' . "\n";
    echo '<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id"><head>';
    echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
    echo '<title>' . e($title) . ' - LMS</title>';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/variables.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/reset.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/sidebar.css?v=' . time() . '" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/topbar.css?v=' . time() . '" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/dashboard.css?v=' . time() . '" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/forms-buttons.css?v=' . time() . '" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/table-badges.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/modal.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/stats.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/profile.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/blog.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/auth.css" />';
    
    foreach ($extraCss as $css) {
        echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/' . e($css) . '" />';
    }

    echo '<script type="text/javascript">window.LMS_SEARCH_CFG=' . json_encode($searchConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>';

    echo '</head><body><div class="app">';
    echo '<aside class="side">';
    echo '<div class="logo">';
    echo '<img src="' . BASE . '/images/UAJY-LOGOGRAM_-01.png" alt="Logo UAJY" width="36" height="36" />';
    echo '<div><b>UNIVERSITAS<br />ATMA JAYA YOGYAKARTA</b><small>servians in lumine veritatis</small></div>';
    echo '</div>';
    echo '<ul>';

    foreach ($menu as $url => $item) {
        if ($url === $active) {
            $class = ' class="on"';
        } else {
            $class = '';
        }
        
        $iconKey = basename(parse_url($url, PHP_URL_PATH));
        $badge   = '';
        
        if ($url === 'social.php') {
            if ($unreadSocial > 0) {
                $disp = '';
            } else {
                $disp = ' style="display:none;"';
            }
            
            if ($unreadSocial > 99) {
                $teks = '99+';
            } else {
                $teks = $unreadSocial;
            }
            
            $badge = '<span id="sb-social-badge" class="sb-badge"' . $disp . '>' . e($teks) . '</span>';
        }
        
        if (($url === 'panduan.php' || $url === 'admin/laporan.php') && $notifLaporan > 0) {
            if ($notifLaporan > 99) {
                $teksL = '99+';
            } else {
                $teksL = $notifLaporan;
            }
            $badge = '<span class="sb-badge">' . e($teksL) . '</span>';
        }
        
        echo '<li><a href="' . BASE . '/' . $url . '"' . $class . ' data-icon="' . e($iconKey) . '"><i data-icon="' . e($iconKey) . '">' . $item[1] . '</i><span>' . $item[0] . '</span>' . $badge . '</a></li>';
    }

    echo '</ul>';
    echo '<div class="sb-logout-wrap">';
    echo '<a href="' . BASE . '/logout.php" class="sb-logout-btn"><span>Log out</span></a>';
    echo '</div>';
    echo '</aside>';

    echo '<main class="main">';
    $activeIconKey = basename(parse_url($active, PHP_URL_PATH));

    echo '<header class="topbar" data-active="' . e($active) . '">';
    echo '<div class="tb-active">';
    
    if ($icon !== '') {
        echo '<i class="tb-active-ico" data-icon="' . e($activeIconKey) . '">' . $icon . '</i>';
    }
    
    echo '<span class="tb-active-title">' . e($label) . '</span>';
    echo '<span class="tb-active-sub">/ Overview</span>';
    echo '</div>';
    echo '<div class="tools">';
    echo '<div class="lms-bar-wrap" id="lmsBarWrap">';
    echo '<div class="lms-bar-pill">';
    echo '<span class="lms-bar-ico" aria-hidden="true">&#128269;</span>';
    echo '<input type="text" id="lmsBarInput" class="lms-bar-input" placeholder="Search" autocomplete="off" aria-label="LMS Search" />';
    echo '<button type="button" id="lmsBarClear" class="lms-bar-clear" title="Bersihkan" style="display:none;">&times;</button>';
    echo '</div>';
    echo '<div id="lmsBarDropdown" class="lms-bar-dd" style="display:none;"></div>';
    echo '</div>';
    echo '<a href="' . BASE . '/profile.php" class="top-user" title="Buka Profil">';
    echo '<span class="top-user-info">';
    echo '<span class="top-user-name">' . e($user['nama']) . '</span>';
    echo '<span class="top-user-role">' . e($sub) . '</span>';
    echo '</span>';
    
    if ($fotoTop !== '') {
        echo '<img src="' . $fotoTop . '" alt="Foto Profil" class="top-user-av-img" />';
    } else {
        echo '<span class="top-user-av">' . e(ini($user['nama'])) . '</span>';
    }
    
    echo '</a>';
    echo '</div>';
    echo '</header>';
    echo '<div class="content">';

    if ($showTitle) {
        echo '<h1>' . e($title) . '</h1>';
    }
    
    $pesan = flash();
    if ($pesan) {
        echo '<div class="flash">' . e($pesan) . '</div>';
    }
}

function bottom()
{
    echo '</div></main></div>';
    echo '<script type="text/javascript" src="' . BASE . '/js/app.js?v=' . time() . '"></script>';

    echo '<script type="text/javascript">(function(){';
    echo 'var b=document.getElementById("sb-social-badge");if(!b)return;';
    echo 'function syncSbUnread(){fetch("' . BASE . '/social/get_unread_counts.php")';
    echo '.then(function(r){return r.json();}).then(function(m){';
    echo 'if(!m||typeof m!=="object")return;';
    echo 'var t=Object.keys(m).reduce(function(s,k){return s+(Number(m[k])||0);},0);';
    echo 'if(t>0){b.textContent=t>99?"99+":String(t);b.style.display="inline-flex";}';
    echo 'else{b.textContent="0";b.style.display="none";}});';
    echo '}syncSbUnread();setInterval(syncSbUnread,4000);';
    echo '})();</script>';

    echo '<script type="text/javascript">(function(){';
    echo 'var cfg=window.LMS_SEARCH_CFG||{};';
    echo 'var active=cfg.active||"";';
    echo 'var menus=Array.isArray(cfg.menus)?cfg.menus:[];';
    echo 'var pageItems=Array.isArray(cfg.pageItems)?cfg.pageItems:[];';
    echo 'var wrap=document.getElementById("lmsBarWrap");';
    echo 'var input=document.getElementById("lmsBarInput");';
    echo 'var clearBtn=document.getElementById("lmsBarClear");';
    echo 'var dd=document.getElementById("lmsBarDropdown");';
    echo 'if(!wrap||!input||!dd)return;';

    echo 'if(active==="dashboard.php"||active==="mahasiswa/dashboard.php"||active==="dosen/kelas.php"){';
    echo 'input.placeholder="Cari mata kuliah...";';
    echo '}else if(active==="social.php"){';
    echo 'input.placeholder="Cari kontak / chat...";';
    echo '}else{';
    echo 'input.placeholder="Search";';
    echo '}';

    echo 'var results=[];var selIdx=0;';

    echo 'function buildResults(q){';
    echo 'var s=(q||"").toLowerCase().trim();';
    echo 'var list=[];';

    echo 'if(active==="social.php"){';
    echo 'var seen={};';
    echo 'var contactList=[];';
    echo 'var allEls=document.querySelectorAll("a, button, li, div");';
    echo 'allEls.forEach(function(el){';
    echo 'if(el.closest("#lmsBarWrap")||el.closest(".topbar")||el.closest(".side"))return;';
    echo 'var isContactLike=el.hasAttribute("data-contact-name")||el.hasAttribute("data-user-key")||el.hasAttribute("data-peer")||/(contact|chat|thread|user|peer|teman|kontak|item)/i.test(el.className||"");';
    echo 'if(!isContactLike)return;';
    echo 'var hasInnerMatch=false;';
    echo 'el.querySelectorAll("a, button, li, div").forEach(function(ch){';
    echo 'if(ch===el)return;';
    echo 'var chTxt=(ch.textContent||"").replace(/\s+/g," ").trim();';
    echo 'if(chTxt&&chTxt.length<el.textContent.replace(/\s+/g," ").trim().length&&(!s||chTxt.toLowerCase().indexOf(s)!==-1)){';
    echo 'if(/(contact|chat|thread|user|peer|teman|kontak|item)/i.test(ch.className||"")||ch.hasAttribute("data-contact-name")||ch.hasAttribute("data-user-key")||ch.hasAttribute("data-peer")){hasInnerMatch=true;}';
    echo '}';
    echo '});';
    echo 'if(hasInnerMatch)return;';
    echo 'var raw=(el.getAttribute("data-contact-name")||el.textContent||"").replace(/\s+/g," ").trim();';
    echo 'var clean=raw.replace(/\s+\d+\s+(dosen|mahasiswa)\b/ig," $1").replace(/\s{2,}/g," ").trim();';
    echo 'if(!clean||clean.length>45)return;';
    echo 'var roleMatches=clean.match(/\b(dosen|mahasiswa)\b/gi)||[];';
    echo 'if(roleMatches.length>1)return;';
    echo 'var key=clean.toLowerCase();';
    echo 'if(seen[key])return;';
    echo 'if(!s||key.indexOf(s)!==-1||raw.toLowerCase().indexOf(s)!==-1){';
    echo 'seen[key]=1;';
    echo 'var clickTarget=el.matches("a,button")?el:(el.querySelector("a,button")||el);';
    echo 'contactList.push({group:"Kontak",label:clean,meta:"Chat",action:function(){clickTarget.click();}});';
    echo '}';
    echo '});';
    echo 'list=list.concat(contactList);';
    echo '}';

    echo 'function pick(i){';
    echo 'var item=results[i];if(!item)return;';
    echo 'dd.style.display="none";';
    echo 'if(typeof item.action==="function"){item.action();return;}';
    echo 'if(item.url){';
    echo 'window.location.assign(item.url);';
    echo 'setTimeout(function(){if(window.location.href!==item.url){window.location.href=item.url;}},60);';
    echo '}';
    echo '}';

    echo 'pageItems.forEach(function(it){';
    echo 'var lbl=(it.label||""),mt=(it.meta||"");';
    echo 'if(!s||lbl.toLowerCase().indexOf(s)!==-1||mt.toLowerCase().indexOf(s)!==-1){';
    echo 'list.push({group:it.group||"Panel Aktif",label:lbl,meta:mt,url:it.url});';
    echo '}';
    echo '});';

    echo 'menus.forEach(function(m){';
    echo 'var lbl=(m.label||""),pth=(m.path||"");';
    echo 'if(!s||lbl.toLowerCase().indexOf(s)!==-1||pth.toLowerCase().indexOf(s)!==-1){';
    echo 'list.push({group:"Menu",label:lbl,meta:pth,url:m.url});';
    echo '}';
    echo '});';

    echo 'return list.slice(0,8);';
    echo '}';

    echo 'function renderDD(){';
    echo 'var q=input.value||"";';
    echo 'if(clearBtn)clearBtn.style.display=q.length?"inline-flex":"none";';
    echo 'results=buildResults(q);';
    echo 'selIdx=0;';
    echo 'if(!results.length){';
    echo 'dd.innerHTML="<div class=\\"lms-bar-empty\\">Tidak ada hasil yang cocok.</div>";';
    echo 'dd.style.display="block";return;';
    echo '}';
    echo 'var html="";';
    echo 'results.forEach(function(r,i){';
    echo 'html+="<div class=\\"lms-bar-row"+(i===selIdx?" is-sel":"")+"\\" data-i=\\""+i+"\\">";';
    echo 'html+="<div><span class=\\"lms-bar-badge\\">"+r.group+"</span> <strong>"+r.label+"</strong></div>";';
    echo 'html+="<small>"+r.meta+"</small></div>";';
    echo '});';
    echo 'dd.innerHTML=html;';
    echo 'dd.style.display="block";';
    echo 'dd.querySelectorAll(".lms-bar-row").forEach(function(row){';
    echo 'row.addEventListener("mousedown",function(e){e.preventDefault();pick(Number(row.getAttribute("data-i")));});';
    echo '});';
    echo '}';

    echo 'function pick(i){';
    echo 'var item=results[i];if(!item)return;';
    echo 'dd.style.display="none";';
    echo 'if(typeof item.action==="function"){item.action();return;}';
    echo 'if(item.url){window.location.href=item.url;}';
    echo '}';

    echo 'input.addEventListener("focus",renderDD);';
    echo 'input.addEventListener("input",renderDD);';
    echo 'input.addEventListener("blur",function(){setTimeout(function(){dd.style.display="none";},140);});';
    echo 'if(clearBtn){clearBtn.addEventListener("mousedown",function(e){e.preventDefault();input.value="";renderDD();input.focus();});}';

    echo 'input.addEventListener("keydown",function(e){';
    echo 'if(e.key==="ArrowDown"){e.preventDefault();if(results.length){selIdx=(selIdx+1)%results.length;renderDD();}}';
    echo 'else if(e.key==="ArrowUp"){e.preventDefault();if(results.length){selIdx=(selIdx-1+results.length)%results.length;renderDD();}}';
    echo 'else if(e.key==="Enter"){e.preventDefault();if(results.length)pick(selIdx);}';
    echo 'else if(e.key==="Escape"){dd.style.display="none";input.blur();}';
    echo '});';

    echo 'document.addEventListener("keydown",function(e){';
    echo 'if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==="k"){e.preventDefault();input.focus();renderDD();}';
    echo '});';
    echo '})();</script>';

    echo '</body></html>';
}

function auth_top($title)
{
    echo '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">' . "\n";
    echo '<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id"><head>';
    echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" /><title>' . e($title) . '</title>';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/variables.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/reset.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/forms-buttons.css" />';
    echo '<link rel="stylesheet" type="text/css" href="' . BASE . '/css/auth.css" /></head>';
    echo '<body class="auth"><div class="card">';
}

function auth_bottom()
{
    echo '</div></body></html>';
}

function panel($id, $role)
{
    $conn = db();

    if ($role === 'mahasiswa') {
        $stmt = mysqli_prepare($conn, "SELECT t.id, t.kelas_id, t.judul, k.nama AS kelas, " . DL . " AS dl FROM lms_dosen.tugas t JOIN lms_admin.kelas k ON k.id = t.kelas_id JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ? ORDER BY t.id DESC LIMIT 6");
        mysqli_stmt_bind_param($stmt, 'ii', $id, $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $tugas = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $tugas[] = $row;
        }
        mysqli_stmt_close($stmt);

        $stmt_m = mysqli_prepare($conn, "SELECT m.id, m.kelas_id, m.judul, k.nama AS kelas, m.dibuat FROM lms_dosen.materi m JOIN lms_admin.kelas k ON k.id = m.kelas_id JOIN lms_admin.kelas_mhs km ON km.kelas_id = k.id AND km.mhs_id = ? ORDER BY m.id DESC LIMIT 4");
        mysqli_stmt_bind_param($stmt_m, 'i', $id);
        mysqli_stmt_execute($stmt_m);
        $res_m = mysqli_stmt_get_result($stmt_m);
        $materi = [];
        while ($row = mysqli_fetch_assoc($res_m)) {
            $materi[] = $row;
        }
        mysqli_stmt_close($stmt_m);

    } else {
        $stmt = mysqli_prepare($conn, "SELECT t.id, t.kelas_id, t.judul, k.nama AS kelas, t.deadline AS dl FROM lms_dosen.tugas t JOIN lms_admin.kelas k ON k.id = t.kelas_id WHERE t.dosen_id = ? ORDER BY t.id DESC LIMIT 6");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $tugas = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $tugas[] = $row;
        }
        mysqli_stmt_close($stmt);

        $stmt_m = mysqli_prepare($conn, "SELECT m.id, m.kelas_id, m.judul, k.nama AS kelas, m.dibuat FROM lms_dosen.materi m JOIN lms_admin.kelas k ON k.id = m.kelas_id WHERE m.dosen_id = ? ORDER BY m.id DESC LIMIT 4");
        mysqli_stmt_bind_param($stmt_m, 'i', $id);
        mysqli_stmt_execute($stmt_m);
        $res_m = mysqli_stmt_get_result($stmt_m);
        $materi = [];
        while ($row = mysqli_fetch_assoc($res_m)) {
            $materi[] = $row;
        }
        mysqli_stmt_close($stmt_m);
    }

    echo '<aside class="panel"><h2>Baru baru ini di akses</h2>';

    foreach ($tugas as $x) {
        if ($role === 'dosen') {
            $href = BASE . '/dosen/nilai.php?t=' . (int) $x['id'];
        } else {
            $href = BASE . '/mahasiswa/detail_tugas.php?id=' . (int) $x['id'];
        }
        
        echo '<a class="it" href="' . $href . '"><span class="ic red">&#9635;</span><div>' . e($x['judul'])
           . '<small>' . e(date('D, j M, H:i', strtotime($x['dl']))) . '</small></div></a>';
    }

    foreach ($materi as $x) {
        if ($role === 'dosen') {
            $href = BASE . '/dosen/kelas.php?id=' . (int) $x['kelas_id'];
        } else {
            $href = BASE . '/mahasiswa/kelas.php?id=' . (int) $x['kelas_id'];
        }
        
        echo '<a class="it" href="' . $href . '"><span class="ic blue">&#9780;</span><div>' . e($x['judul'])
           . '<small>' . e($x['kelas']) . ' &middot; ' . e(date('j M', strtotime($x['dibuat']))) . '</small></div></a>';
    }

    if (!$tugas && !$materi) {
        echo '<div class="it">Belum ada aktivitas.</div>';
    }
    
    echo '</aside>';
}

function cal($marks)
{
    $months = [
        '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $offset = (int) date('w', strtotime(date('Y-m-01')));
    $days   = (int) date('t');
    $today  = (int) date('j');

    echo '<div class="box"><b>' . $months[(int) date('n')] . ' ' . date('Y') . ' &rsaquo;</b>';
    echo '<table class="cal"><tr><th>SUN</th><th>MON</th><th>TUE</th><th>WED</th><th>THU</th><th>FRI</th><th>SAT</th></tr><tr>';
    
    for ($i = 0; $i < $offset; $i++) {
        echo '<td></td>';
    }
    
    for ($d = 1; $d <= $days; $d++) {
        if ($d > 1 && ($d + $offset - 1) % 7 === 0) {
            echo '</tr><tr>';
        }
        
        $class = '';
        
        if ($d === $today) {
            $class = 'today';
        } elseif (isset($marks[$d])) {
            $class = 'mark';
        }
        
        echo '<td><span class="' . $class . '">' . $d . '</span></td>';
    }
    
    echo '</tr></table></div>';
}
?>