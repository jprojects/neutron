<?php
if (!defined('NEUTRON_APP')) { http_response_code(403); exit; }

// «Entrar con AFI»: el login único de AFI (AFI Login, OpenID Connect), además de la contraseña del editor.
// admin/afi.php empieza el login y admin/afi-callback.php es la vuelta (redirect_uri). Neutron no tiene usuarios:
// entra quien AFI Login deje volver (ya ha comprobado que la cuenta tiene acceso a esta web).

require_once __DIR__ . '/afi/AfiLoginClient.php';

function neutron_afi_enabled(): bool {
    $c = (array)(neutron_config()['afi_login'] ?? []);
    foreach (['issuer', 'client_id', 'client_secret', 'redirect_uri'] as $k) {
        if (empty($c[$k]) || !is_string($c[$k])) return false;
    }
    return true;
}

function neutron_afi_client(): ?AfiLoginClient {
    if (!neutron_afi_enabled()) return null;
    $c = neutron_config()['afi_login'];
    return new AfiLoginClient([
        'issuer' => $c['issuer'],
        'client_id' => $c['client_id'],
        'client_secret' => $c['client_secret'],
        'redirect_uri' => $c['redirect_uri'],
        'timeout' => (int)($c['timeout'] ?? 10),
    ]);
}

/** Adónde volver después de entrar: el panel (admin/) o una página de la web en modo edición. Solo rutas de aquí. */
function neutron_afi_return(?string $to): string {
    $to = (string)$to;
    if ($to === 'panel') return 'admin/';
    // Una ruta de la web (p. ej. «ca/serveis.html»), sin esquema, dominio, «..» ni barras invertidas
    if ($to === '' || !preg_match('~^[A-Za-z0-9/_.-]*$~', $to) || str_contains($to, '..') || str_starts_with($to, '/')) $to = '';
    return $to . '?admin';
}

/** Inicia la sesión del editor con la cuenta de AFI que acaba de volver. */
function neutron_afi_start_session(array $user): void {
    session_regenerate_id(true);
    $_SESSION['neutron_admin'] = true;
    $_SESSION['auth_method'] = 'afi';
    $_SESSION['afi_id_token'] = $user['id_token'];
    $_SESSION['afi_user'] = ['name' => $user['name'], 'email' => $user['username']];
    neutron_log('notice', 'Acceso al editor con AFI Login: {email}', ['email' => $user['username']]);
}

/** Al salir: el enlace para salir también de AFI Login (o null si no se entró con AFI). */
function neutron_afi_logout_url(): ?string {
    if (($_SESSION['auth_method'] ?? '') !== 'afi' || !($afi = neutron_afi_client())) return null;
    $post = (string)(neutron_config()['afi_login']['post_logout_uri'] ?? '');
    return $afi->logoutUrl($post !== '' ? $post : null, is_string($_SESSION['afi_id_token'] ?? null) ? $_SESSION['afi_id_token'] : null);
}

/** Lo que necesita el diálogo de acceso (editor y panel): el botón, el error de la última vuelta y el enlace de salir. */
function neutron_afi_bootstrap(): array {
    $out = ['afi' => neutron_afi_enabled()];
    foreach (['afi_error' => 'afiError', 'afi_logout_url' => 'afiLogout'] as $k => $js) {
        if (!empty($_SESSION[$k])) {
            $out[$js] = $_SESSION[$k];
            unset($_SESSION[$k]);
        }
    }
    return $out;
}
