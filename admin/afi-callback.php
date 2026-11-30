<?php
// Vuelta de AFI Login (redirect_uri, registrada así en AFI Login): abre la sesión del editor.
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

$return = '?admin';
try {
    $user = $afi->callback($_GET);
    $return = neutron_afi_return($user['return']);
    if (!empty(neutron_config()['afi_login']['require_2fa']) && !in_array('otp', (array)($user['claims']['amr'] ?? []), true)) {
        neutron_log('warning', 'AFI Login: {email} ha entrado sin verificación en dos pasos', ['email' => $user['username']]);
        $_SESSION['afi_error'] = 'Para entrar con AFI hace falta la verificación en dos pasos: actívala en tu cuenta de AFI Login.';
    } else {
        neutron_afi_start_session($user);
    }
} catch (AfiLoginException $e) {
    neutron_log('warning', $e->getMessage());
    $_SESSION['afi_error'] = match ($e->error) {
        'access_denied' => 'Tu cuenta de AFI no tiene acceso a esta web.',
        'state' => 'El acceso ha caducado o viene de otra pestaña. Vuelve a probar.',
        'unreachable' => 'AFI Login no responde. Entra con la contraseña.',
        default => 'No se ha podido entrar con AFI. Vuelve a probar o entra con la contraseña.',
    };
}
header('Location: ../' . $return, true, 303);
