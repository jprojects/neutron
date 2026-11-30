<?php
define('NEUTRON_APP', true);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/afi_login.php';

neutron_block_if_maintenance(true);
neutron_start_session();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

neutron_require_csrf();

neutron_log('info', 'Salida del editor');
// Si entró con AFI Login, el diálogo de acceso ofrecerá salir también de allí (si no, en este navegador se vuelve a
// entrar sin contraseña mientras dure la sesión de AFI)
$afiLogout = neutron_afi_logout_url();
$_SESSION = [];
if ($afiLogout !== null) {
    session_regenerate_id(true);
    $_SESSION['afi_logout_url'] = $afiLogout;
} else {
    session_destroy();
}
echo json_encode(['ok' => true]);
