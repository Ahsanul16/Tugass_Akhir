<?php
/**
 * SuperAdmin Dashboard
 * Dashboard untuk superadmin dengan fitur lebih lengkap
 */

$page_title = 'Dashboard SuperAdmin';

require_once dirname(__FILE__) . '/../config/session.php';
require_once dirname(__FILE__) . '/../config/database.php';
require_once dirname(__FILE__) . '/../config/snmp.php';
require_once dirname(__FILE__) . '/../middleware/auth_check.php';
require_once dirname(__FILE__) . '/../helpers/access_point.php';
require_once dirname(__FILE__) . '/../helpers/user.php';

// Proteksi halaman - hanya superadmin
requireRole('superadmin');

// Get data
$ap_list = getAllAccessPoints($conn);
$user_stats = getUserStatsByRole($conn);
$online_count = 0;
$offline_count = 0;

// Count status dari database (much faster - no SNMP calls)
// Real-time check hanya dilakukan saat halaman detail/edit
foreach ($ap_list as $ap) {
    if ($ap['status'] === 'Online') {
        $online_count++;
    } else {
        $offline_count++;
    }
}

// Get monitoring data untuk chart (last 24 hours)
$stmt = $conn->prepare('
    SELECT DATE_FORMAT(waktu_monitoring, "%H:%00") as jam, 
           AVG(trafik_in) as avg_traffic_in,
           AVG(trafik_out) as avg_traffic_out,
           COUNT(*) as count
    FROM monitoring
    WHERE waktu_monitoring >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP BY DATE_FORMAT(waktu_monitoring, "%H:%00")
    ORDER BY waktu_monitoring ASC
');
$stmt->execute();
$result = $stmt->get_result();
$traffic_data = fetchAll($result);
$stmt->close();

// Prepare chart data
$chart_labels = [];
$chart_values_in = [];
$chart_values_out = [];

foreach ($traffic_data as $data) {
    $chart_labels[] = $data['jam'];
    $chart_values_in[] = $data['avg_traffic_in'] / 1024 / 1024; // Convert to MB
    $chart_values_out[] = $data['avg_traffic_out'] / 1024 / 1024; // Convert to MB
}

// Ensure we have at least 2 data points
if (empty($chart_labels)) {
    $chart_labels = ['00:00', '12:00', '23:00'];
    $chart_values_in = [0, 0, 0];
    $chart_values_out = [0, 0, 0];
}

$additional_js = '<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Create traffic chart
        const trafficChart = createTrafficChart("trafficChart", ' . json_encode($chart_labels) . ', ' . json_encode($chart_values_in) . ', ' . json_encode($chart_values_out) . ');
    });
</script>';

include dirname(__FILE__) . '/../templates/header.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo $base_url; ?>/superadmin/dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Home</li>
    </ol>
</nav>

<!-- Page Header -->
<div class="row mb-4">
    <div class="col-md-6">
        <h2 class="fw-bold">
            <i class="bi bi-speedometer2"></i> Dashboard SuperAdmin
        </h2>
        <p class="text-muted">Pantau dan kelola seluruh sistem monitoring</p>
    </div>
    <div class="col-md-6 text-end">
        <p id="clock" class="text-muted"></p>
        <button class="btn btn-primary btn-refresh" onclick="location.reload();">
            <i class="bi bi-arrow-clockwise"></i> Refresh Data
        </button>
    </div>
</div>

<!-- Role Information Card -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-light border-danger">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="card-title fw-bold">
                            <i class="bi bi-shield-star"></i> Profil SuperAdmin
                        </h5>
                        <p class="mb-1">
                            <strong>Nama:</strong> <?php echo htmlspecialchars($current_user['nama']); ?>
                        </p>
                        <p class="mb-1">
                            <strong>Username:</strong> <?php echo htmlspecialchars($current_user['username']); ?>
                        </p>
                        <p class="mb-0">
                            <strong>Status:</strong> 
                            <span class="badge bg-danger" style="font-size: 0.95rem;">
                                <i class="bi bi-shield-star"></i> 
                                <?php echo ucfirst($current_user['role']); ?>
                            </span>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div style="font-size: 3rem; color: #dc3545;">
                            <i class="bi bi-shield-star"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-2-5">
        <div class="stat-card online">
            <div class="stat-icon">
                <i class="bi bi-wifi"></i>
            </div>
            <div class="stat-label">Online</div>
            <div class="stat-value"><?php echo $online_count; ?></div>
        </div>
    </div>
    
    <div class="col-md-2-5">
        <div class="stat-card offline">
            <div class="stat-icon">
                <i class="bi bi-wifi-off"></i>
            </div>
            <div class="stat-label">Offline</div>
            <div class="stat-value"><?php echo $offline_count; ?></div>
        </div>
    </div>
    
    <div class="col-md-2-5">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-router"></i>
            </div>
            <div class="stat-label">Total AP</div>
            <div class="stat-value"><?php echo count($ap_list); ?></div>
        </div>
    </div>
    
    <div class="col-md-2-5">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-people"></i>
            </div>
            <div class="stat-label">Admin</div>
            <div class="stat-value"><?php echo $user_stats['admin'] ?? 0; ?></div>
        </div>
    </div>
    
    <div class="col-md-2-5">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-shield-check"></i>
            </div>
            <div class="stat-label">Uptime</div>
            <div class="stat-value" style="font-size: 24px;">
                <?php 
                $total = $online_count + $offline_count;
                $uptime = $total > 0 ? round(($online_count / $total) * 100, 1) : 0;
                echo $uptime . '%';
                ?>
            </div>
        </div>
    </div>
</div>

<!-- Add CSS for 5 column layout -->
<style>
@media (min-width: 768px) {
    .col-md-2-5 {
        flex: 0 0 20%;
        max-width: 20%;
    }
}
@media (max-width: 768px) {
    .col-md-2-5 {
        flex: 0 0 50%;
        max-width: 50%;
    }
}
</style>

<!-- Bandwidth Chart -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-graph-up"></i> Trafik Bandwidth (24 Jam Terakhir)
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="trafficChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__FILE__) . '/../templates/footer.php'; ?>