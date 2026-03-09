<?php
/**
 * SuperAdmin - Kelola Access Point
 * Halaman untuk CRUD Access Point
 */

$page_title = 'Kelola Access Point';

require_once dirname(__FILE__) . '/../config/session.php';
require_once dirname(__FILE__) . '/../config/database.php';
require_once dirname(__FILE__) . '/../middleware/auth_check.php';
require_once dirname(__FILE__) . '/../middleware/csrf.php';
require_once dirname(__FILE__) . '/../helpers/access_point.php';

// Proteksi halaman - hanya superadmin
requireRole('superadmin');

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'Invalid CSRF token!';
    } else {
        if ($action === 'add') {
            $result = createAccessPoint($conn, $_POST);
            if ($result['status'] === 'success') {
                $message = $result['message'];
                $action = 'list';
                header('Location: ' . getBaseUrl() . '/superadmin/access_point.php?success=add');
                exit();
            } else {
                $error = $result['message'];
            }
        } elseif ($action === 'edit') {
            $id_ap = isset($_POST['id_ap']) ? (int)$_POST['id_ap'] : 0;
            $result = updateAccessPoint($conn, $id_ap, $_POST);
            if ($result['status'] === 'success') {
                $message = $result['message'];
                header('Location: ' . getBaseUrl() . '/superadmin/access_point.php?success=edit');
                exit();
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Handle delete
if ($action === 'delete') {
    $id_ap = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id_ap > 0) {
        $result = deleteAccessPoint($conn, $id_ap);
        if ($result['status'] === 'success') {
            header('Location: ' . getBaseUrl() . '/superadmin/access_point.php?success=delete');
            exit();
        } else {
            $error = $result['message'];
            $action = 'list';
        }
    }
}

$csrf_token = generateCSRFToken();

// Get data for edit action
$ap_data = null;
if ($action === 'edit') {
    $id_ap = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id_ap > 0) {
        $ap_data = getAccessPointById($conn, $id_ap);
        if (!$ap_data) {
            header('Location: ' . getBaseUrl() . '/superadmin/access_point.php');
            exit();
        }
    }
}

// Get data for list view
$ap_list = getAllAccessPoints($conn);

// Check success messages
if (isset($_GET['success'])) {
    $success_type = $_GET['success'];
    if ($success_type === 'add') {
        $message = 'Access Point berhasil ditambahkan!';
    } elseif ($success_type === 'edit') {
        $message = 'Access Point berhasil diperbarui!';
    } elseif ($success_type === 'delete') {
        $message = 'Access Point berhasil dihapus!';
    }
}

include dirname(__FILE__) . '/../templates/header.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo $base_url; ?>/superadmin/dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Kelola Access Point</li>
    </ol>
</nav>

<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Form Add/Edit -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-plus-circle"></i> 
                    <?php echo ($action === 'add') ? 'Tambah Access Point Baru' : 'Edit Access Point'; ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama_ap" class="form-label">Nama Access Point *</label>
                                    <input type="text" class="form-control" id="nama_ap" name="nama_ap" 
                                           value="<?php echo $ap_data ? htmlspecialchars($ap_data['nama_ap']) : ''; ?>" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="merk" class="form-label">Merek</label>
                                    <input type="text" class="form-control" id="merk" name="merk" 
                                           value="<?php echo $ap_data ? htmlspecialchars($ap_data['merk']) : ''; ?>" 
                                           placeholder="e.g., TP-Link, Mikrotik, Ubiquiti">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ip_address" class="form-label">IP Address *</label>
                                    <input type="text" class="form-control" id="ip_address" name="ip_address" 
                                           value="<?php echo $ap_data ? htmlspecialchars($ap_data['ip_address']) : ''; ?>" 
                                           placeholder="192.168.1.100" required>
                                    <small class="text-muted">Format: XXX.XXX.XXX.XXX</small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="lokasi" class="form-label">Lokasi</label>
                                    <input type="text" class="form-control" id="lokasi" name="lokasi" 
                                           value="<?php echo $ap_data ? htmlspecialchars($ap_data['lokasi']) : ''; ?>" 
                                           placeholder="e.g., Gedung A Lantai 3">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="community" class="form-label">SNMP Community</label>
                                    <input type="text" class="form-control" id="community" name="community" 
                                           value="<?php echo $ap_data ? htmlspecialchars($ap_data['community']) : 'public'; ?>" 
                                           placeholder="public">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="oid_status" class="form-label">OID Status</label>
                                    <input type="text" class="form-control" id="oid_status" name="oid_status" 
                                           value="<?php echo $ap_data ? htmlspecialchars($ap_data['oid_status']) : '1.3.6.1.2.1.1.3.0'; ?>" 
                                           placeholder="1.3.6.1.2.1.1.3.0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="oid_traffic" class="form-label">OID Traffic</label>
                                    <input type="text" class="form-control" id="oid_traffic" name="oid_traffic" 
                                           value="<?php echo $ap_data ? htmlspecialchars($ap_data['oid_traffic']) : '1.3.6.1.2.1.2.2.1.10.1'; ?>" 
                                           placeholder="1.3.6.1.2.1.2.2.1.10.1">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="oid_user" class="form-label">OID User Count</label>
                                    <input type="text" class="form-control" id="oid_user" name="oid_user" 
                                           value="<?php echo $ap_data ? htmlspecialchars($ap_data['oid_user']) : '1.3.6.1.2.1.25.3.2.1.5.1'; ?>" 
                                           placeholder="1.3.6.1.2.1.25.3.2.1.5.1">
                                </div>
                            </div>
                        </div>
                        
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <?php if ($action === 'edit' && $ap_data): ?>
                            <input type="hidden" name="id_ap" value="<?php echo $ap_data['id_ap']; ?>">
                        <?php endif; ?>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> 
                                <?php echo ($action === 'add') ? 'Tambah' : 'Update'; ?>
                            </button>
                            <a href="<?php echo $base_url; ?>/superadmin/access_point.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-header bg-info text-white">
                    <i class="bi bi-info-circle"></i> Informasi OID
                </div>
                <div class="card-body">
                    <p class="small mb-2"><strong>OID Status:</strong></p>
                    <code class="text-break">1.3.6.1.2.1.1.3.0</code>
                    
                    <p class="small mb-2 mt-3"><strong>OID Traffic (Throughput):</strong></p>
                    <code class="text-break">1.3.6.1.2.1.2.2.1.10.1</code>
                    
                    <p class="small mb-2 mt-3"><strong>OID User Count:</strong></p>
                    <code class="text-break">1.3.6.1.2.1.25.3.2.1.5.1</code>
                    
                    <p class="text-muted small mt-3">
                        <i class="bi bi-exclamation-circle"></i>
                        OID dapat berbeda tergantung merek dan model AP. Sesuaikan dengan dokumentasi perangkat Anda.
                    </p>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- List View -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-table"></i> Daftar Access Point</span>
                    <a href="<?php echo $base_url; ?>/superadmin/access_point.php?action=add" class="btn btn-sm btn-success">
                        <i class="bi bi-plus-circle"></i> Tambah AP
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nama AP</th>
                                    <th>Merek</th>
                                    <th>IP Address</th>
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
                                                <?php echo htmlspecialchars($ap['merk'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <code><?php echo htmlspecialchars($ap['ip_address']); ?></code>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars($ap['lokasi'] ?? '-'); ?></small>
                                            </td>
                                            <td>
                                                <?php 
                                                $badge_class = ($ap['status'] === 'Online') ? 'bg-success' : 'bg-danger';
                                                $status_icon = ($ap['status'] === 'Online') ? 'bi-wifi' : 'bi-wifi-off';
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?> fw-bold" style="font-size: 0.95rem; padding: 0.5rem 0.75rem;">
                                                    <i class="bi <?php echo $status_icon; ?>\"></i>
                                                    <?php echo $ap['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars($ap['community']); ?></small>
                                            </td>
                                            <td>
                                                <a href="<?php echo $base_url; ?>/superadmin/access_point.php?action=edit&id=<?php echo $ap['id_ap']; ?>" 
                                                   class="btn btn-sm btn-warning" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="<?php echo $base_url; ?>/superadmin/access_point.php?action=delete&id=<?php echo $ap['id_ap']; ?>" 
                                                   class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus AP ini?')">
                                                    <i class="bi bi-trash"></i>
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
