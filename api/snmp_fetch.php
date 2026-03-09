<?php
/**
 * API untuk SNMP Fetch - Fleksibel OID
 * Hanya fetch data dari OID yang tersedia
 */

header('Content-Type: application/json');

require_once dirname(__FILE__) . '/../config/database.php';
require_once dirname(__FILE__) . '/../config/snmp.php';
require_once dirname(__FILE__) . '/../middleware/auth_check.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$id_ap = isset($_GET['id_ap']) ? (int)$_GET['id_ap'] : 0;

if (empty($id_ap)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'id_ap parameter is required']);
    exit();
}

try {
    // Get AP data
    $stmt = $conn->prepare('
        SELECT id_ap, nama_ap, ip_address, community, 
               oid_status, oid_traffic_in, oid_traffic_out, oid_user 
        FROM access_point 
        WHERE id_ap = ?
    ');
    
    $stmt->bind_param('i', $id_ap);
    $stmt->execute();
    $result = $stmt->get_result();
    $ap = $result->fetch_assoc();
    $stmt->close();
    
    if (!$ap) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'AP not found']);
        exit();
    }
    
    // Prepare OID array
    $oids = [
        'oid_status' => $ap['oid_status'] ?? '',
        'oid_traffic_in' => $ap['oid_traffic_in'] ?? '',
        'oid_traffic_out' => $ap['oid_traffic_out'] ?? '',
        'oid_user' => $ap['oid_user'] ?? ''
    ];
    
    // Check status dengan OID fleksibel
    $status_ap = checkAccessPointStatus($ap['ip_address'], $ap['community'] ?? '', $oids);
    
    // Fetch traffic dan user data (optional)
    $trafik_in = 0;
    $trafik_out = 0;
    $jumlah_user = 0;
    
    if ($status_ap === 'Online') {
        // Hanya fetch jika ada OID-nya
        $trafik_in = getTrafficInData($ap['ip_address'], $ap['community'] ?? '', $ap['oid_traffic_in'] ?? '');
        $trafik_out = getTrafficOutData($ap['ip_address'], $ap['community'] ?? '', $ap['oid_traffic_out'] ?? '');
        $jumlah_user = getUserCount($ap['ip_address'], $ap['community'] ?? '', $ap['oid_user'] ?? '');
    }
    
    // Update AP status
    $stmt = $conn->prepare('UPDATE access_point SET status = ? WHERE id_ap = ?');
    $stmt->bind_param('si', $status_ap, $id_ap);
    $stmt->execute();
    $stmt->close();
    
    // Insert monitoring data
    $stmt = $conn->prepare('
        INSERT INTO monitoring (id_ap, trafik_in, trafik_out, jumlah_user, status_ap, waktu_monitoring)
        VALUES (?, ?, ?, ?, ?, NOW())
    ');
    
    $stmt->bind_param('iddis', $id_ap, $trafik_in, $trafik_out, $jumlah_user, $status_ap);
    $stmt->execute();
    $monitor_id = $conn->insert_id;
    $stmt->close();
    
    echo json_encode([
        'status' => 'success',
        'data' => [
            'id_monitor' => $monitor_id,
            'id_ap' => $ap['id_ap'],
            'nama_ap' => $ap['nama_ap'],
            'status_ap' => $status_ap,
            'trafik_in' => (int)$trafik_in,
            'trafik_out' => (int)$trafik_out,
            'jumlah_user' => (int)$jumlah_user,
            'waktu_monitoring' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

?>