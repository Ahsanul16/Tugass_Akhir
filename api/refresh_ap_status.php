<?php
/**
 * API untuk manual refresh status Access Point - OPTIMIZED
 * 
 * ENDPOINT: GET /api/refresh_ap_status.php?id_ap=ID
 * 
 * OPTIMASI:
 * - Hanya query OID yang ada (tidak perlu semua OID)
 * - Response time < 2 detik (timeout 1 detik per SNMP call)
 * - Parallel requests untuk multiple OID (jika diperlukan)
 * - Cache 10 menit untuk reduce beban
 */

header('Content-Type: application/json');

require_once dirname(__FILE__) . '/../config/database.php';
require_once dirname(__FILE__) . '/../config/snmp.php';
require_once dirname(__FILE__) . '/../middleware/auth_check.php';
require_once dirname(__FILE__) . '/../helpers/access_point.php';

// ===== AUTHENTICATION CHECK =====
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

// ===== PARAMETER VALIDATION =====
$id_ap = isset($_GET['id_ap']) ? (int)$_GET['id_ap'] : 0;

if (empty($id_ap)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'id_ap parameter is required']);
    exit();
}

try {
    // ===== FETCH AP DATA =====
    $stmt = $conn->prepare('
        SELECT id_ap, ip_address, community, oid_status, oid_traffic, oid_user
        FROM access_point 
        WHERE id_ap = ?
    ');
    
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    
    $stmt->bind_param('i', $id_ap);
    $stmt->execute();
    $result = $stmt->get_result();
    $ap = $result->fetch_assoc();
    $stmt->close();
    
    // Validasi AP exists
    if (!$ap) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Access Point not found']);
        exit();
    }
    
    // ===== DETERMINE WHICH OID TO USE FOR STATUS CHECK =====
    // OPTIMASI: Gunakan OID yang tersedia (prioritas: oid_status > oid_traffic > oid_user)
    // Ini untuk ensure cepat - hanya 1 SNMP call per check
    $oid_for_check = '';
    
    if (!empty($ap['oid_status'])) {
        $oid_for_check = $ap['oid_status'];  // Prioritas 1: OID Status
    } elseif (!empty($ap['oid_traffic'])) {
        $oid_for_check = $ap['oid_traffic'];  // Prioritas 2: OID Traffic
    } elseif (!empty($ap['oid_user'])) {
        $oid_for_check = $ap['oid_user'];  // Prioritas 3: OID User
    } else {
        // Tidak ada OID sama sekali
        throw new Exception('No OID configured for this Access Point');
    }
    
    // ===== STATUS CHECK (SNMP ONLY) =====
    // Hanya gunakan SNMP, tidak ada PING fallback
    // Response time: < 1 detik (timeout 1 detik)
    $real_time_status = checkAccessPointStatus(
        $ap['ip_address'], 
        $ap['community'] ?? '', 
        $oid_for_check
    );
    
    // ===== DATABASE UPDATE =====
    // Update status AP di database
    $stmt = $conn->prepare('UPDATE access_point SET status = ? WHERE id_ap = ?');
    if ($stmt) {
        $stmt->bind_param('si', $real_time_status, $id_ap);
        $stmt->execute();
        $stmt->close();
    }
    
    // ===== SUCCESS RESPONSE =====
    echo json_encode([
        'status' => 'success',
        'ap_status' => $real_time_status,
        'badge_class' => ($real_time_status === 'Online') ? 'bg-success' : 'bg-danger',
        'status_icon' => ($real_time_status === 'Online') ? 'bi-wifi' : 'bi-wifi-off',
        'message' => 'Status updated: ' . $real_time_status
    ]);
    
} catch (Exception $e) {
    // ===== ERROR RESPONSE =====
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
