<?php
/**
 * Admin - Lihat Detail Access Point
 * Halaman untuk melihat list dan detail Access Point
 */

$page_title = 'Lihat Detail AP';

require_once dirname(__FILE__) . '/../config/session.php';
require_once dirname(__FILE__) . '/../config/database.php';
require_once dirname(__FILE__) . '/../config/snmp.php';
require_once dirname(__FILE__) . '/../middleware/auth_check.php';
require_once dirname(__FILE__) . '/../helpers/access_point.php';

// Proteksi halaman - admin dan superadmin bisa melihat detail AP
requireRole(['admin', 'superadmin']);

// Check apakah menampilkan list atau detail
$view = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$ap_list = getAllAccessPoints($conn);

// Jika ada parameter view, tampilkan detail AP
if ($view > 0) {
    $ap = getAccessPointById($conn, $view);
    if (!$ap) {
        header('Location: ' . getBaseUrl() . '/admin/access_point.php?error=not_found');
        exit();
    }

    // Get monitoring data (last 30 records)
    $monitoring_data = getMonitoringData($conn, $view, 30);
    $stats = getMonitoringStats($conn, $view);

    // OPTIMIZED: Chart data akan di-load via AJAX, jadi jangan kalkulasi di sini
    $additional_js = '<script>
        document.addEventListener("DOMContentLoaded", function() {
            // Load chart data via AJAX untuk non-blocking page load
            fetch("' . getBaseUrl() . '/api/get_ap_chart.php?id_ap=' . $view . '")
                .then(response => response.json())
                .then(data => {
                    if (data.status === "success") {
                        const trafficChart = createTrafficChart("detailChart", data.labels, data.data_in, data.data_out);
                    }
                })
                .catch(err => console.log("Chart load error:", err));
        });
    </script>';

    $is_detail = true;
} else {
    $is_detail = false;
}

include dirname(__FILE__) . '/../templates/header.php';
?>

<?php if ($is_detail): ?>
    <!-- Detail View -->
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo $base_url; ?>/admin/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo $base_url; ?>/admin/access_point.php">Lihat Detail AP</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($ap['nama_ap']); ?></li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold">
                <i class="bi bi-router"></i> <?php echo htmlspecialchars($ap['nama_ap']); ?>
            </h2>
        </div>
        <div class="col-md-4 text-end">
            <button class="btn btn-primary btn-sm" onclick="location.reload();">
                <i class="bi bi-arrow-clockwise"></i> Refresh
            </button>
            <a href="<?php echo $base_url; ?>/admin/access_point.php" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali ke List
            </a>
        </div>
    </div>

    <!-- Info Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <label class="text-muted small">Status</label>
                    <div class="mt-2">
                        <?php 
                        // Load status dari database dulu (instant), real-time akan di-load via AJAX
                        $status = $ap['status'] ?? 'Offline';
                        $badge_class = ($status === 'Online') ? 'bg-success' : 'bg-danger';
                        $status_icon = ($status === 'Online') ? 'bi-wifi' : 'bi-wifi-off';
                        ?>
                        <span id="ap-status-badge" class="badge <?php echo $badge_class; ?> fw-bold" style="font-size: 1rem; padding: 0.65rem 0.85rem;">
                            <i class="bi <?php echo $status_icon; ?>"></i>
                            <span id="ap-status-text"><?php echo $status; ?></span>
                            <span id="ap-status-loading" style="display:none;">
                                <span class="spinner-border spinner-border-sm ms-2"></span>
                            </span>
                        </span>
                    </div>
                    <script>
                        // Load real-time status via AJAX (non-blocking)
                        document.addEventListener('DOMContentLoaded', function() {
                            fetch('<?php echo $base_url; ?>/api/get_ap_status.php?id_ap=<?php echo $ap['id_ap']; ?>')
                                .then(response => response.json())
                                .then(data => {
                                    if (data.status === 'success') {
                                        document.getElementById('ap-status-badge').className = 'badge ' + data.badge_class + ' fw-bold';
                                        document.getElementById('ap-status-badge').innerHTML = '<i class="bi ' + data.status_icon + '"></i> ' + data.ap_status;
                                    }
                                })
                                .catch(err => console.log('Status load error:', err));
                        });
                    </script>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <label class="text-muted small">IP Address</label>
                    <div class="mt-2">
                        <code><?php echo htmlspecialchars($ap['ip_address']); ?></code>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <label class="text-muted small">Merek</label>
                    <div class="mt-2">
                        <strong><?php echo htmlspecialchars($ap['merk'] ?? 'N/A'); ?></strong>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <label class="text-muted small">Lokasi</label>
                    <div class="mt-2">
                        <strong><?php echo htmlspecialchars($ap['lokasi'] ?? 'N/A'); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Traffic Chart -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-graph-up"></i> Grafik Trafik Bandwidth (Download/Upload)
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 400px;">
                        <canvas id="detailChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-arrow-down"></i> Download (Traffic In)
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="text-muted small">Rata-rata</label>
                        <p class="text-primary fw-bold" style="font-size: 18px;">
                            <?php echo formatBandwidth($stats['avg_traffic_in'] ?? 0); ?>
                        </p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Maksimal</label>
                        <p class="text-success fw-bold" style="font-size: 18px;">
                            <?php echo formatBandwidth($stats['max_traffic_in'] ?? 0); ?>
                        </p>
                    </div>
                    <div>
                        <label class="text-muted small">Minimal</label>
                        <p class="text-warning fw-bold" style="font-size: 18px;">
                            <?php echo formatBandwidth($stats['min_traffic_in'] ?? 0); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-arrow-up"></i> Upload (Traffic Out)
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="text-muted small">Rata-rata</label>
                        <p class="text-primary fw-bold" style="font-size: 18px;">
                            <?php echo formatBandwidth($stats['avg_traffic_out'] ?? 0); ?>
                        </p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Maksimal</label>
                        <p class="text-success fw-bold" style="font-size: 18px;">
                            <?php echo formatBandwidth($stats['max_traffic_out'] ?? 0); ?>
                        </p>
                    </div>
                    <div>
                        <label class="text-muted small">Minimal</label>
                        <p class="text-warning fw-bold" style="font-size: 18px;">
                            <?php echo formatBandwidth($stats['min_traffic_out'] ?? 0); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-people"></i> Pengguna & Status
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="text-muted small">Rata-rata User</label>
                        <p class="text-primary fw-bold" style="font-size: 18px;">
                            <?php echo round($stats['avg_users'] ?? 0); ?> user(s)
                        </p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Peak User</label>
                        <p class="text-success fw-bold" style="font-size: 18px;">
                            <?php echo $stats['max_users'] ?? 0; ?> user(s)
                        </p>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="text-muted small">Online</label>
                            <p class="text-success fw-bold"><?php echo $stats['online_count'] ?? 0; ?></p>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small">Offline</label>
                            <p class="text-danger fw-bold"><?php echo $stats['offline_count'] ?? 0; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Monitoring Data Table -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-table"></i> Data Monitoring Terbaru
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                    <th>Download (In)</th>
                                    <th>Upload (Out)</th>
                                    <th>Pengguna</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($monitoring_data) > 0): ?>
                                    <?php foreach ($monitoring_data as $data): ?>
                                        <tr>
                                            <td>
                                                <small><?php echo date('d M H:i:s', strtotime($data['waktu_monitoring'])); ?></small>
                                            </td>
                                            <td>
                                                <?php 
                                                $badge_class = ($data['status_ap'] === 'Online') ? 'badge-success' : 'badge-danger';
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <?php echo $data['status_ap']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?php echo formatBandwidth($data['trafik_in']); ?></strong>
                                            </td>
                                            <td>
                                                <strong><?php echo formatBandwidth($data['trafik_out']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo $data['jumlah_user']; ?> user(s)
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-3">
                                            <i class="bi bi-inbox"></i> Belum ada data monitoring
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- List View -->
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo $base_url; ?>/admin/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Lihat Detail AP</li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold">
                <i class="bi bi-graph-up"></i> Lihat Detail Access Point
            </h2>
            <p class="text-muted">Pilih Access Point untuk melihat detail monitoring dan statistik</p>
        </div>
        <div class="col-md-4 text-end">
            <button class="btn btn-primary btn-sm" onclick="location.reload();">
                <i class="bi bi-arrow-clockwise"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Access Points List -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-router"></i> Daftar Access Point
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nama AP</th>
                                    <th>IP Address</th>
                                    <th>Merek</th>
                                    <th>Lokasi</th>
                                    <th>Status</th>
                                    <th>Community</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($ap_list) > 0): ?>
                                    <?php foreach ($ap_list as $ap): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($ap['nama_ap']); ?></strong>
                                            </td>
                                            <td>
                                                <code><?php echo htmlspecialchars($ap['ip_address']); ?></code>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($ap['merk'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars($ap['lokasi'] ?? '-'); ?></small>
                                            </td>
                                            <td>
                                                <?php 
                                                $badge_class = ($ap['status'] === 'Online') ? 'bg-success' : 'bg-danger';
                                                $status_icon = ($ap['status'] === 'Online') ? 'bi-wifi' : 'bi-wifi-off';
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?> fw-bold" style="font-size: 0.95rem; padding: 0.55rem 0.8rem;">
                                                    <i class="bi <?php echo $status_icon; ?>"></i>
                                                    <?php echo $ap['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars($ap['community']); ?></small>
                                            </td>
                                            <td>
                                                <a href="<?php echo $base_url; ?>/admin/access_point.php?view=<?php echo $ap['id_ap']; ?>" 
                                                   class="btn btn-sm btn-info" title="Lihat Detail">
                                                    <i class="bi bi-eye"></i> Lihat
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="bi bi-inbox" style="font-size: 24px;"></i>
                                            <p class="mt-2">Belum ada data Access Point</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php include dirname(__FILE__) . '/../templates/footer.php'; ?>

