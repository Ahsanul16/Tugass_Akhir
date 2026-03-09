<?php
/**
 * Halaman Logout
 */

require_once dirname(__FILE__) . '/../config/session.php';
require_once dirname(__FILE__) . '/../middleware/auth_check.php';

// Logout
session_destroy();
header('Location: ' . getBaseUrl() . '/auth/login.php?success=logout');
exit();

?>
