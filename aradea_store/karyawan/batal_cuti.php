<?php
include '../config/koneksi.php';
include '../config/check_session.php';

if ($_SESSION['role'] !== 'Karyawan') {
    header('Location: ../index.php');
    exit;
}

if (isset($_GET['id'])) {
    $cuti_id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];
    
    // Cek apakah cuti milik user ini dan masih pending
    $query_check = "
        SELECT c.* FROM cuti c
        JOIN karyawan k ON c.karyawan_id = k.id
        JOIN users u ON k.user_id = u.id
        WHERE c.id = $cuti_id AND u.id = $user_id AND c.status_approv = 'Pending'
    ";
    
    $result_check = mysqli_query($koneksi, $query_check);
    
    if (mysqli_num_rows($result_check) > 0) {
        $query_delete = "DELETE FROM cuti WHERE id = $cuti_id";
        
        if (mysqli_query($koneksi, $query_delete)) {
            $_SESSION['success_message'] = "Pengajuan cuti berhasil dibatalkan!";
        } else {
            $_SESSION['error_message'] = "Gagal membatalkan cuti: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['error_message'] = "Cuti tidak ditemukan atau tidak dapat dibatalkan!";
    }
}

header('Location: status_cuti.php');
exit;
?>