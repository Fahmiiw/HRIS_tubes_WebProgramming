<?php
include '../config/koneksi.php';
include '../config/check_session.php';

if ($_SESSION['role'] !== 'Karyawan') {
    header('Location: ../index.php');
    exit;
}

// Ambil data karyawan
$user_id = $_SESSION['user_id'];
$query_karyawan = "
    SELECT k.* FROM karyawan k 
    JOIN users u ON k.user_id = u.id 
    WHERE u.id = $user_id
";
$result_karyawan = mysqli_query($koneksi, $query_karyawan);
$karyawan = mysqli_fetch_assoc($result_karyawan);

// Filter status
$filter = $_GET['filter'] ?? 'all';
$status_condition = '';
if ($filter !== 'all') {
    $status_condition = " AND status_approv = '" . mysqli_real_escape_string($koneksi, ucfirst($filter)) . "'";
}

// Query data lembur
$query_lembur = "
    SELECT *,
           TIME_TO_SEC(TIMEDIFF(jam_akhir, jam_mulai)) / 3600 as jam_lembur,
           CASE 
               WHEN status_approv = 'Pending' THEN 'Menunggu'
               WHEN status_approv = 'Approved' THEN 'Disetujui'
               WHEN status_approv = 'Rejected' THEN 'Ditolak'
           END as status_text
    FROM lembur 
    WHERE karyawan_id = " . $karyawan['id'] . "
    $status_condition
    ORDER BY tanggal DESC
";
$result_lembur = mysqli_query($koneksi, $query_lembur);
$total_lembur = $result_lembur ? mysqli_num_rows($result_lembur) : 0;

// Hitung per status dan total jam
$query_stats = "
    SELECT 
        status_approv,
        COUNT(*) as jumlah,
        SUM(TIME_TO_SEC(TIMEDIFF(jam_akhir, jam_mulai)) / 3600) as total_jam
    FROM lembur 
    WHERE karyawan_id = " . $karyawan['id'] . "
    GROUP BY status_approv
";
$result_stats = mysqli_query($koneksi, $query_stats);
$stats = ['Pending' => ['jumlah' => 0, 'jam' => 0], 
          'Approved' => ['jumlah' => 0, 'jam' => 0], 
          'Rejected' => ['jumlah' => 0, 'jam' => 0]];
$total_jam_all = 0;

if ($result_stats) {
    while ($row = mysqli_fetch_assoc($result_stats)) {
        $stats[$row['status_approv']]['jumlah'] = $row['jumlah'];
        $stats[$row['status_approv']]['jam'] = $row['total_jam'];
        $total_jam_all += $row['total_jam'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Lembur - HRIS Aradea Store</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 30px;
            min-height: 100vh;
        }
        
        .lembur-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
            border-left: 5px solid;
        }
        
        .lembur-pending {
            border-left-color: #ffc107;
            background: linear-gradient(to right, rgba(255, 193, 7, 0.05), white);
        }
        
        .lembur-approved {
            border-left-color: #28a745;
            background: linear-gradient(to right, rgba(40, 167, 69, 0.05), white);
        }
        
        .lembur-rejected {
            border-left-color: #dc3545;
            background: linear-gradient(to right, rgba(220, 53, 69, 0.05), white);
        }
        
        .jam-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .empty-state {
            padding: 60px 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php 
    $sidebar = '
    <nav class="sidebar" style="width: 260px; height: 100vh; position: fixed; left: 0; top: 0; background: #1e293b; color: white;">
        <div class="sidebar-header p-3">
            <div class="d-flex align-items-center">
                <div class="bg-primary rounded-circle p-2 me-3">
                    <i class="fas fa-store text-white"></i>
                </div>
                <div>
                    <h5 class="mb-0 fw-bold">Aradea Store</h5>
                    <small class="text-muted">Portal Karyawan</small>
                </div>
            </div>
        </div>
        
        <div class="user-info p-3 border-bottom border-secondary">
            <div class="d-flex align-items-center">
                <div class="bg-primary rounded-circle p-2 me-3">
                    <i class="fas fa-user text-white"></i>
                </div>
                <div>
                    <h6 class="mb-0">' . htmlspecialchars($karyawan['nama_lengkap']) . '</h6>
                    <small class="text-muted">' . $karyawan['jabatan'] . '</small>
                </div>
            </div>
        </div>
        
        <ul class="nav flex-column mt-3">
            <li class="nav-item">
                <a class="nav-link text-white" href="dashboard.php">
                    <i class="fas fa-home me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="ajukan_cuti.php">
                    <i class="fas fa-calendar-plus me-2"></i> Ajukan Cuti
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="ajukan_lembur.php">
                    <i class="fas fa-clock me-2"></i> Ajukan Lembur
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="status_cuti.php">
                    <i class="fas fa-history me-2"></i> Status Cuti
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white active" href="status_lembur.php">
                    <i class="fas fa-tasks me-2"></i> Status Lembur
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-white" href="../logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </li>
        </ul>
    </nav>';
    
    echo $sidebar;
    ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="h4 mb-1 fw-bold"><i class="fas fa-tasks me-2"></i> Status Pengajuan Lembur</h2>
                <p class="text-muted mb-0">Pantau status pengajuan lembur Anda</p>
            </div>
            <div>
                <a href="ajukan_lembur.php" class="btn btn-warning text-white">
                    <i class="fas fa-plus me-2"></i> Ajukan Lembur Baru
                </a>
            </div>
        </div>
        
        <!-- Stats Overview -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-warning"><?= $stats['Pending']['jumlah'] ?></h3>
                        <p class="text-muted mb-0">Menunggu</p>
                        <small class="text-muted"><?= number_format($stats['Pending']['jam'], 1) ?> jam</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-success"><?= $stats['Approved']['jumlah'] ?></h3>
                        <p class="text-muted mb-0">Disetujui</p>
                        <small class="text-muted"><?= number_format($stats['Approved']['jam'], 1) ?> jam</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-danger"><?= $stats['Rejected']['jumlah'] ?></h3>
                        <p class="text-muted mb-0">Ditolak</p>
                        <small class="text-muted"><?= number_format($stats['Rejected']['jam'], 1) ?> jam</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-primary"><?= number_format($total_jam_all, 1) ?></h3>
                        <p class="text-muted mb-0">Total Jam</p>
                        <small class="text-muted"><?= array_sum(array_column($stats, 'jumlah')) ?> pengajuan</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filter Buttons -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <a href="?filter=all" 
                       class="btn btn-sm <?= $filter == 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">
                        Semua <span class="badge bg-light text-dark ms-1"><?= array_sum(array_column($stats, 'jumlah')) ?></span>
                    </a>
                    <a href="?filter=pending" 
                       class="btn btn-sm <?= $filter == 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">
                        <i class="fas fa-clock me-1"></i> Menunggu <span class="badge bg-light text-dark ms-1"><?= $stats['Pending']['jumlah'] ?></span>
                    </a>
                    <a href="?filter=approved" 
                       class="btn btn-sm <?= $filter == 'approved' ? 'btn-success' : 'btn-outline-success' ?>">
                        <i class="fas fa-check me-1"></i> Disetujui <span class="badge bg-light text-dark ms-1"><?= $stats['Approved']['jumlah'] ?></span>
                    </a>
                    <a href="?filter=rejected" 
                       class="btn btn-sm <?= $filter == 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">
                        <i class="fas fa-times me-1"></i> Ditolak <span class="badge bg-light text-dark ms-1"><?= $stats['Rejected']['jumlah'] ?></span>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Lembur List -->
        <?php if ($total_lembur == 0): ?>
        <div class="card">
            <div class="card-body empty-state">
                <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                <h4 class="text-muted">Tidak ada data lembur</h4>
                <p class="text-muted mb-4">
                    <?php if ($filter == 'all'): ?>
                    Anda belum pernah mengajukan lembur.
                    <?php else: ?>
                    Tidak ada lembur dengan status "<?= ucfirst($filter) ?>".
                    <?php endif; ?>
                </p>
                <a href="ajukan_lembur.php" class="btn btn-warning text-white">
                    <i class="fas fa-plus me-2"></i> Ajukan Lembur Pertama
                </a>
            </div>
        </div>
        <?php else: ?>
        <div class="row">
            <?php while ($lembur = mysqli_fetch_assoc($result_lembur)): 
                $status_class = strtolower($lembur['status_approv']);
                $card_class = "lembur-" . $status_class;
                
                $tanggal = date('d M Y', strtotime($lembur['tanggal']));
                $jam_mulai = date('H:i', strtotime($lembur['jam_mulai']));
                $jam_akhir = date('H:i', strtotime($lembur['jam_akhir']));
                $jam_lembur = number_format($lembur['jam_lembur'], 1);
                
                $status_text = $lembur['status_text'];
                $status_color = [
                    'Menunggu' => 'warning',
                    'Disetujui' => 'success',
                    'Ditolak' => 'danger'
                ][$status_text] ?? 'secondary';
            ?>
            <div class="col-md-6 mb-4">
                <div class="card lembur-card <?= $card_class ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="card-title mb-1">Lembur <?= $tanggal ?></h5>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-clock me-1"></i>
                                    <?= $jam_mulai ?> - <?= $jam_akhir ?>
                                </p>
                            </div>
                            <span class="badge bg-<?= $status_color ?>">
                                <?= $status_text ?>
                            </span>
                        </div>
                        
                        <div class="mb-3">
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted d-block">Durasi</small>
                                    <span class="jam-badge"><?= $jam_lembur ?> jam</span>
                                </div>
                                <div class="col-6 text-end">
                                    <small class="text-muted d-block">Diajukan</small>
                                    <strong><?= date('d M Y', strtotime($lembur['created_at'] ?? $lembur['tanggal'])) ?></strong>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($lembur['alasan'])): ?>
                        <div class="mb-3">
                            <small class="text-muted d-block mb-1">Alasan Lembur</small>
                            <p class="mb-0"><?= nl2br(htmlspecialchars(substr($lembur['alasan'], 0, 150))) ?>
                                <?php if (strlen($lembur['alasan']) > 150): ?>...<?php endif; ?>
                            </p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($lembur['status_approv'] == 'Rejected' && !empty($lembur['catatan_admin'])): ?>
                        <div class="alert alert-danger py-2 mb-0">
                            <small>
                                <i class="fas fa-info-circle me-1"></i>
                                <strong>Catatan Admin:</strong> <?= htmlspecialchars($lembur['catatan_admin']) ?>
                            </small>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-transparent border-top-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                ID: #LB<?= str_pad($lembur['id'], 4, '0', STR_PAD_LEFT) ?>
                            </small>
                            <?php if ($lembur['status_approv'] == 'Pending'): ?>
                            <button class="btn btn-sm btn-outline-warning" 
                                    onclick="if(confirm('Batalkan pengajuan lembur ini?')) window.location='batal_lembur.php?id=<?= $lembur['id'] ?>'">
                                <i class="fas fa-times me-1"></i> Batalkan
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
        
        <!-- Pagination or Back Button -->
        <div class="mt-4">
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alert after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
<?php
mysqli_close($koneksi);
?>