<?php
/**
 * SuperAdmin - Kelola Access Point
 * Halaman untuk CRUD Access Point (Hanya SuperAdmin)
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
                header('Location: ' . getBaseUrl() . '/superadmin/manage_access_point.php?success=add');
                exit();
            } else {
                $error = $result['message'];
            }
        } elseif ($action === 'edit') {
            $id_ap = isset($_POST['id_ap']) ? (int)$_POST['id_ap'] : 0;
            $result = updateAccessPoint($conn, $id_ap, $_POST);
            if ($result['status'] === 'success') {
                $message = $result['message'];
                header('Location: ' . getBaseUrl() . '/superadmin/manage_access_point.php?success=edit');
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
            header('Location: ' . getBaseUrl() . '/superadmin/manage_access_point.php?success=delete');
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
            header('Location: ' . getBaseUrl() . '/superadmin/manage_access_point.php');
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
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <?php if ($action === 'edit'): ?>
                            <input type="hidden" name="id_ap" value="<?php echo $ap_data['id_ap']; ?>">
                        <?php endif; ?>
                        
                        <!-- Nama AP -->
                        <div class="mb-3">
                            <label for="nama_ap" class="form-label">
                                <i class="bi bi-router"></i> Nama Access Point <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="nama_ap" name="nama_ap" 
                                   value="<?php echo htmlspecialchars($ap_data['nama_ap'] ?? ''); ?>" 
                                   placeholder="Contoh: AP Lantai 1" required>
                        </div>
                        
                        <!-- IP Address -->
                        <div class="mb-3">
                            <label for="ip_address" class="form-label">
                                <i class="bi bi-globe"></i> IP Address <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="ip_address" name="ip_address" 
                                   value="<?php echo htmlspecialchars($ap_data['ip_address'] ?? ''); ?>" 
                                   placeholder="192.168.1.1" required>
                        </div>
                        
                        <!-- SNMP Community -->
                        <div class="mb-3">
                            <label for="community" class="form-label">
                                <i class="bi bi-key"></i> SNMP Community
                            </label>
                            <input type="text" class="form-control" id="community" name="community" 
                                   value="<?php echo htmlspecialchars($ap_data['community'] ?? ''); ?>" 
                                   placeholder="public">
                        </div>
                        
                        <!-- OID Status -->
                        <div class="mb-3">
                            <label for="oid_status" class="form-label">
                                <i class="bi bi-sliders"></i> OID Status
                            </label>
                            <input type="text" class="form-control" id="oid_status" name="oid_status" 
                                   value="<?php echo htmlspecialchars($ap_data['oid_status'] ?? ''); ?>" 
                                   placeholder="1.3.6.1.2.1.1.3.0">
                        </div>
                        
                        <!-- OID Traffic In -->
                        <div class="mb-3">
                            <label for="oid_traffic_in" class="form-label">
                                <i class="bi bi-arrow-down"></i> OID Traffic In (Download)
                            </label>
                            <input type="text" class="form-control" id="oid_traffic_in" name="oid_traffic_in" 
                                   value="<?php echo htmlspecialchars($ap_data['oid_traffic_in'] ?? ''); ?>" 
                                   placeholder="1.3.6.1.2.1.2.2.1.10.1">
                        </div>
                        
                        <!-- OID Traffic Out -->
                        <div class="mb-3">
                            <label for="oid_traffic_out" class="form-label">
                                <i class="bi bi-arrow-up"></i> OID Traffic Out (Upload)
                            </label>
                            <input type="text" class="form-control" id="oid_traffic_out" name="oid_traffic_out" 
                                   value="<?php echo htmlspecialchars($ap_data['oid_traffic_out'] ?? ''); ?>" 
                                   placeholder="1.3.6.1.2.1.2.2.1.16.1">
                        </div>
                        
                        <!-- OID User -->
                        <div class="mb-3">
                            <label for="oid_user" class="form-label">
                                <i class="bi bi-people"></i> OID User Count
                            </label>
                            <input type="text" class="form-control" id="oid_user" name="oid_user" 
                                   value="<?php echo htmlspecialchars($ap_data['oid_user'] ?? ''); ?>" 
                                   placeholder="1.3.6.1.2.1.25.3.2.1.5.1">
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg"></i> 
                                <?php echo ($action === 'add') ? 'Tambah' : 'Update'; ?>
                            </button>
                            <a href="<?php echo $base_url; ?>/superadmin/manage_access_point.php" class="btn btn-secondary">
                                <i class="bi bi-x-lg"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Info Sidebar -->
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-header bg-info text-white">
                    <i class="bi bi-info-circle"></i> Informasi
                </div>
                <div class="card-body small">
                    <p class="mb-3">
                        <strong class="d-block mb-2">Untuk AP Enterprise (SNMP):</strong>
                        Isi semua field termasuk SNMP Community dan minimal satu OID
                    </p>
                    
                    <p>
                        <strong class="d-block mb-2">Field Penting:</strong>
                        <ul class="ps-3">
                            <li>Nama AP dan IP Address wajib</li>
                            <li>Minimal 1 OID harus diisi</li>
                            <li>Community kosong = SNMP tidak aktif</li>
                        </ul>
                    </p>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- List View -->
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="mb-0">
                    <i class="bi bi-table"></i> Daftar Access Point
                </h3>
                <a href="<?php echo $base_url; ?>/superadmin/manage_access_point.php?action=add" class="btn btn-success">
                    <i class="bi bi-plus-circle"></i> Tambah AP
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <?php if (empty($ap_list)): ?>
                        <div class="alert alert-info" role="alert">
                            <i class="bi bi-info-circle"></i> Belum ada Access Point. 
                            <a href="<?php echo $base_url; ?>/superadmin/manage_access_point.php?action=add" class="alert-link">Tambah AP sekarang</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead class="table-light">
                                    <tr>
                                        <th><i class="bi bi-hash"></i> #</th>
                                        <th><i class="bi bi-router"></i> Nama AP</th>
                                        <th><i class="bi bi-globe"></i> IP Address</th>
                                        <th><i class="bi bi-key"></i> Community</th>
                                        <th><i class="bi bi-sliders"></i> OID Status</th>
                                        <th><i class="bi bi-arrow-down"></i> OID In</th>
                                        <th><i class="bi bi-arrow-up"></i> OID Out</th>
                                        <th><i class="bi bi-people"></i> OID User</th>
                                        <th><i class="bi bi-gear"></i> Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($ap_list as $ap): ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($ap['nama_ap']); ?></strong>
                                            </td>
                                            <td>
                                                <code><?php echo htmlspecialchars($ap['ip_address']); ?></code>
                                            </td>
                                            <td>
                                                <?php echo !empty($ap['community']) ? htmlspecialchars($ap['community']) : '<span class="text-muted">-</span>'; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                if (!empty($ap['oid_status'])) {
                                                    echo '<small class="font-monospace">' . htmlspecialchars(substr($ap['oid_status'], 0, 20)) . (strlen($ap['oid_status']) > 20 ? '...' : '') . '</small>';
                                                } else {
                                                    echo '<span class="text-muted">-</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <?php 
                                                if (!empty($ap['oid_traffic_in'])) {
                                                    echo '<small class="font-monospace">' . htmlspecialchars(substr($ap['oid_traffic_in'], 0, 20)) . (strlen($ap['oid_traffic_in']) > 20 ? '...' : '') . '</small>';
                                                } else {
                                                    echo '<span class="text-muted">-</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <?php 
                                                if (!empty($ap['oid_traffic_out'])) {
                                                    echo '<small class="font-monospace">' . htmlspecialchars(substr($ap['oid_traffic_out'], 0, 20)) . (strlen($ap['oid_traffic_out']) > 20 ? '...' : '') . '</small>';
                                                } else {
                                                    echo '<span class="text-muted">-</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <?php 
                                                if (!empty($ap['oid_user'])) {
                                                    echo '<small class="font-monospace">' . htmlspecialchars(substr($ap['oid_user'], 0, 20)) . (strlen($ap['oid_user']) > 20 ? '...' : '') . '</small>';
                                                } else {
                                                    echo '<span class="text-muted">-</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="<?php echo $base_url; ?>/superadmin/manage_access_point.php?action=edit&id=<?php echo $ap['id_ap']; ?>" 
                                                       class="btn btn-warning" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="<?php echo $base_url; ?>/superadmin/manage_access_point.php?action=delete&id=<?php echo $ap['id_ap']; ?>" 
                                                       class="btn btn-danger" 
                                                       onclick="return confirm('Yakin hapus AP ini?');" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php include dirname(__FILE__) . '/../templates/footer.php'; ?>
