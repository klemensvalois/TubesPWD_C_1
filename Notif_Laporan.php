<?php

function jumlah_tanggapan_baru($nomor_id, $role)
{
    $conn = db();
    
    try {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM lms_admin.laporan WHERE nomor_id = ? AND pelapor_role = ? AND tanggapan <> '' AND dibaca = 0");
        mysqli_stmt_bind_param($stmt, 'ss', $nomor_id, $role);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if ($row) {
            return (int) $row['total'];
        }
    } catch (Throwable $e) {
        return 0;
    }
    
    return 0;
}

function banner_tanggapan($nomor_id, $role, $link = 'bantuan.php#laporan-saya')
{
    $n = jumlah_tanggapan_baru($nomor_id, $role);
    
    if ($n < 1) {
        return '';
    }
    
    return '<div style="background:#e8f0fe;border:1px solid #b6ccf5;border-left:4px solid #1967d2;'
         . 'border-radius:10px;padding:12px 16px;margin-bottom:18px;color:#174ea6">'
         . 'Admin sudah menanggapi laporan kamu (<strong>' . $n . ' tanggapan baru</strong>). '
         . '<a href="' . $link . '" style="color:#174ea6;font-weight:700">Lihat tanggapan</a>'
         . '</div>';
}
?>