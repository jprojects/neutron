<?php
// «Entrar con AFI»: al login único de AFI (AFI Login), que vuelve a admin/afi-callback.php.
// ?to=panel vuelve al panel; ?to=<ruta de la web> vuelve a esa página en modo edición.
define('NEUTRON_APP', true);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/afi_login.php';

neutron_block_if_maintenance(true);
neutron_start_session();
header('Cache-Control: no-store');

$afi = neutron_afi_client();
if (!$afi) {
    http_response_code(404);
    exit;
}
$to = is_string($_GET['to'] ?? null) ? substr($_GET['to'], 0, 300) : '';
if (neutron_is_logged_in()) {
    header('Location: ../' . neutron_afi_return($to), true, 303);
    exit;
}
header('Location: ' . $afi->loginUrl($to), true, 303);
