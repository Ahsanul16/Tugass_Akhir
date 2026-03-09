<?php
/**
 * Helper Functions untuk Access Point Management
 * CRUD Operations
 */

require_once dirname(__FILE__) . '/../config/database.php';

/**
 * Dapatkan semua Access Point
 */
function getAllAccessPoints($conn) {
    $query = 'SELECT * FROM access_point ORDER BY nama_ap ASC';
    $result = $conn->query($query);
    return fetchAll($result);
}

/**
 * Dapatkan Access Point berdasarkan ID
 */
function getAccessPointById($conn, $id_ap) {
    $stmt = $conn->prepare('SELECT * FROM access_point WHERE id_ap = ?');
    $stmt->bind_param('i', $id_ap);
    $stmt->execute();
    $result = $stmt->get_result();
    $ap = $result->fetch_assoc();
    $stmt->close();
    return $ap;
}

/**
 * Tambah Access Point baru
 */
function createAccessPoint($conn, $data) {
    // Validasi data
    if (empty($data['nama_ap']) || empty($data['ip_address'])) {
        return ['status' => 'error', 'message' => 'Nama AP dan IP Address harus diisi!'];
    }
    
    // Check duplicate IP
    $stmt = $conn->prepare('SELECT id_ap FROM access_point WHERE ip_address = ?');
    $stmt->bind_param('s', $data['ip_address']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $stmt->close();
        return ['status' => 'error', 'message' => 'IP Address sudah terdaftar!'];
    }
    $stmt->close();
    
    // Require SNMP configuration: community + minimal satu OID
    if (empty($data['community']) || (empty($data['oid_status']) && empty($data['oid_traffic_in']) && empty($data['oid_traffic_out']) && empty($data['oid_user']))) {
        return ['status' => 'error', 'message' => 'SNMP community dan minimal satu OID harus diisi untuk monitoring.'];
    }
    
    // Insert
    $stmt = $conn->prepare('
        INSERT INTO access_point (nama_ap, merk, lokasi, ip_address, community, oid_status, oid_traffic_in, oid_traffic_out, oid_user, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    
    if (!$stmt) {
        return ['status' => 'error', 'message' => $conn->error];
    }
    
    $status = 'Offline';
    // SNMP fields are required for monitoring. Monitoring without SNMP (PING fallback) is not supported.
    $merk = !empty($data['merk']) ? $data['merk'] : '';
    $community = !empty($data['community']) ? $data['community'] : '';
    $oid_status = !empty($data['oid_status']) ? $data['oid_status'] : '';
    $oid_traffic_in = !empty($data['oid_traffic_in']) ? $data['oid_traffic_in'] : '';
    $oid_traffic_out = !empty($data['oid_traffic_out']) ? $data['oid_traffic_out'] : '';
    $oid_user = !empty($data['oid_user']) ? $data['oid_user'] : '';
    
    $stmt->bind_param(
        'ssssssssss',
        $data['nama_ap'],
        $merk,
        $data['lokasi'],
        $data['ip_address'],
        $community,
        $oid_status,
        $oid_traffic_in,
        $oid_traffic_out,
        $oid_user,
        $status
    );
    
    if ($stmt->execute()) {
        $id_ap = $conn->insert_id;
        $stmt->close();
        return ['status' => 'success', 'message' => 'Access Point berhasil ditambahkan!', 'id_ap' => $id_ap];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['status' => 'error', 'message' => $error];
    }
}

/**
 * Update Access Point
 */
function updateAccessPoint($conn, $id_ap, $data) {
    // Validasi
    if (empty($data['nama_ap']) || empty($data['ip_address'])) {
        return ['status' => 'error', 'message' => 'Nama AP dan IP Address harus diisi!'];
    }
    
    // Check duplicate IP (excluding current AP)
    $stmt = $conn->prepare('SELECT id_ap FROM access_point WHERE ip_address = ? AND id_ap != ?');
    $stmt->bind_param('si', $data['ip_address'], $id_ap);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $stmt->close();
        return ['status' => 'error', 'message' => 'IP Address sudah terdaftar!'];
    }
    $stmt->close();
    
    // Require SNMP configuration for monitoring
    if (empty($data['community']) || (empty($data['oid_status']) && empty($data['oid_traffic_in']) && empty($data['oid_traffic_out']) && empty($data['oid_user']))) {
        return ['status' => 'error', 'message' => 'SNMP community dan minimal satu OID harus diisi untuk monitoring.'];
    }
    
    // Update
    $stmt = $conn->prepare('
        UPDATE access_point 
        SET nama_ap = ?, merk = ?, lokasi = ?, ip_address = ?, community = ?, 
            oid_status = ?, oid_traffic_in = ?, oid_traffic_out = ?, oid_user = ?
        WHERE id_ap = ?
    ');
    
    if (!$stmt) {
        return ['status' => 'error', 'message' => $conn->error];
    }
    
    // SNMP fields are required for monitoring. Monitoring without SNMP (PING fallback) is not supported.
    $merk = !empty($data['merk']) ? $data['merk'] : '';
    $community = !empty($data['community']) ? $data['community'] : '';
    $oid_status = !empty($data['oid_status']) ? $data['oid_status'] : '';
    $oid_traffic_in = !empty($data['oid_traffic_in']) ? $data['oid_traffic_in'] : '';
    $oid_traffic_out = !empty($data['oid_traffic_out']) ? $data['oid_traffic_out'] : '';
    $oid_user = !empty($data['oid_user']) ? $data['oid_user'] : '';
    
    $stmt->bind_param(
        'sssssssssi',
        $data['nama_ap'],
        $merk,
        $data['lokasi'],
        $data['ip_address'],
        $community,
        $oid_status,
        $oid_traffic_in,
        $oid_traffic_out,
        $oid_user,
        $id_ap
    );
    
    if ($stmt->execute()) {
        $stmt->close();
        return ['status' => 'success', 'message' => 'Access Point berhasil diperbarui!'];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['status' => 'error', 'message' => $error];
    }
}

/**
 * Hapus Access Point
 */
function deleteAccessPoint($conn, $id_ap) {
    // Cek apakah AP ada
    $stmt = $conn->prepare('SELECT id_ap FROM access_point WHERE id_ap = ?');
    $stmt->bind_param('i', $id_ap);
    $stmt->execute();
    if ($stmt->get_result()->num_rows == 0) {
        $stmt->close();
        return ['status' => 'error', 'message' => 'Access Point tidak ditemukan!'];
    }
    $stmt->close();
    
    // Delete (foreign key cascade akan hapus monitoring data)
    $stmt = $conn->prepare('DELETE FROM access_point WHERE id_ap = ?');
    $stmt->bind_param('i', $id_ap);
    
    if ($stmt->execute()) {
        $stmt->close();
        return ['status' => 'success', 'message' => 'Access Point berhasil dihapus!'];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['status' => 'error', 'message' => $error];
    }
}

/**
 * Dapatkan monitoring data untuk AP tertentu
 */
function getMonitoringData($conn, $id_ap, $limit = 100) {
    $stmt = $conn->prepare('
        SELECT id_monitor, id_ap, trafik_in, trafik_out, jumlah_user, status_ap, waktu_monitoring
        FROM monitoring
        WHERE id_ap = ?
        ORDER BY waktu_monitoring DESC
        LIMIT ?
    ');
    
    $stmt->bind_param('ii', $id_ap, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = fetchAll($result);
    $stmt->close();
    
    return $data;
}

/**
 * Dapatkan statistik monitoring
 */
function getMonitoringStats($conn, $id_ap) {
    $stmt = $conn->prepare('
        SELECT 
            COUNT(*) as total_records,
            AVG(trafik_in) as avg_traffic_in,
            AVG(trafik_out) as avg_traffic_out,
            MAX(trafik_in) as max_traffic_in,
            MAX(trafik_out) as max_traffic_out,
            MIN(trafik_in) as min_traffic_in,
            MIN(trafik_out) as min_traffic_out,
            AVG(jumlah_user) as avg_users,
            MAX(jumlah_user) as max_users,
            SUM(CASE WHEN status_ap = "Online" THEN 1 ELSE 0 END) as online_count,
            SUM(CASE WHEN status_ap = "Offline" THEN 1 ELSE 0 END) as offline_count
        FROM monitoring
        WHERE id_ap = ?
    ');
    
    $stmt->bind_param('i', $id_ap);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    
    return $stats;
}

/**
 * Dapatkan summary status semua AP
 */
function getAccessPointsSummary($conn) {
    $query = '
        SELECT 
            ap.id_ap,
            ap.nama_ap,
            ap.ip_address,
            ap.status,
            (SELECT trafik_in FROM monitoring WHERE id_ap = ap.id_ap ORDER BY waktu_monitoring DESC LIMIT 1) as last_traffic_in,
            (SELECT trafik_out FROM monitoring WHERE id_ap = ap.id_ap ORDER BY waktu_monitoring DESC LIMIT 1) as last_traffic_out,
            (SELECT jumlah_user FROM monitoring WHERE id_ap = ap.id_ap ORDER BY waktu_monitoring DESC LIMIT 1) as last_users,
            (SELECT waktu_monitoring FROM monitoring WHERE id_ap = ap.id_ap ORDER BY waktu_monitoring DESC LIMIT 1) as last_monitoring
        FROM access_point ap
        ORDER BY ap.nama_ap ASC
    ';
    
    $result = $conn->query($query);
    return fetchAll($result);
}

?>
