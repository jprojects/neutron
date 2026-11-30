<?php
if (!defined('NEUTRON_APP')) { http_response_code(403); exit; }

// Configuración base de Neutron (núcleo: la sustituye cada actualización).
// Lo propio de cada instalación va en config.local.php, que devuelve solo las claves a cambiar:
//
//   <?php
//   return [
//       'admin_password_hash' => '$2y$10$…',   // php bin/install.php o password_hash()
//       'recaptcha' => ['site_key' => '…', 'secret_key' => '…'],
//       'remote' => ['token' => '…64 caracteres…'],
//   ];
//
// php bin/install.php lo crea.

function neutron_config_defaults(): array {
    return [
        'name' => '',                   // nombre de la web (Cosmo); vacío = el dominio
        'timezone' => 'Europe/Madrid',
        'debug' => false,               // true = muestra los errores de PHP (solo en desarrollo)

        // Hash de la contraseña del editor (?admin):
        //   php -r "echo password_hash('tu_password', PASSWORD_DEFAULT), PHP_EOL;"
        'admin_password_hash' => '',

        // «Entrar con AFI»: el login único de AFI (AFI Login), además de la contraseña. Se activa en Cosmo (ficha de la
        // instalación → AFI Login), que da issuer, client_id, client_secret y redirect_uri para config.local.php.
        // Entra cualquier cuenta a la que AFI Login dé acceso a esta web (los accesos se gestionan en Cosmo).
        'afi_login' => [
            'issuer' => '',             // https://login.aficat.com
            'client_id' => '',
            'client_secret' => '',
            'redirect_uri' => '',       // https://<web>/admin/afi-callback.php (igual que la registrada en AFI Login)
            'post_logout_uri' => '',    // adónde vuelve después de «Salir también de AFI Login» (registrada allí; vacío = no vuelve)
            'require_2fa' => false,     // solo si se ha entrado en AFI con verificación en dos pasos
            'timeout' => 10,
        ],

        // reCAPTCHA v2 invisible para los formularios con data-neutron-form.
        // Claves en https://www.google.com/recaptcha/admin (tipo "Invisible reCAPTCHA badge").
        'recaptcha' => [
            'site_key' => '',
            'secret_key' => '',
            'badge' => 'inline',        // inline | bottomright | bottomleft
        ],

        // Formulario de contacto
        'mail' => [
            'to' => '',                 // vacío = el campo de content.json que diga site/contact.json ("email")
            'from' => '',               // vacío = no-reply@dominio
        ],
        'contact' => [
            'max_per_window' => 5,      // mensajes por IP…
            'window' => 3600,           // …en estos segundos
            'keep_days' => 365,         // días que se guardan los mensajes en el panel (0 = no se guardan)
        ],

        // API remota para Cosmo. Desactivada mientras el token tenga menos de 32 caracteres.
        //   php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
        'remote' => [
            'token' => '',
            'allow_ips' => [],          // opcional: solo la IP del servidor de Cosmo
            'backups_keep' => 5,
            'self_test' => true,        // tras actualizar, se pide el estado a sí misma y deshace si falla
        ],

        // Caché de páginas para los visitantes (data/cache/): se vuelve a montar sola cuando cambia el sitio (lib/cache.php)
        'cache' => [
            'enabled' => true,
            'ttl' => 3600,              // segundos como mucho (lo que cambia solo: el número de descargas)
        ],

        // Idioma del panel y de la barra del editor: 'es' o 'ca'; null = el idioma principal de la web, si es uno de
        // los dos (si no, castellano). Traducciones en assets/i18n/ (lib/panel_lang.php)
        'panel' => [
            'lang' => null,
        ],

        // Visitas en el inicio del panel, sin cookies: páginas, países, navegadores, dispositivos e IP anonimizada
        // (data/stats/; lib/stats.php)
        'stats' => [
            'enabled' => true,
        ],

        // Documentos de las colecciones (campos de tipo "file"): tamaño máximo. El hosting también limita
        // (upload_max_filesize y post_max_size de PHP): lo más pequeño manda.
        'uploads' => [
            'max_doc_mb' => 20,
        ],

        // Análisis SEO y GEO del panel (/admin/) con Pulsar (api.php). Sin url o sin token, no sale en el panel.
        'pulsar' => [
            'url' => '',                // p. ej. https://pulsar.aficat.com
            'token' => '',              // uno de los api_tokens de Pulsar (config.local.php de Pulsar)
            'daily_limit' => 3,         // análisis al día (SEO y GEO juntos) para toda la web
        ],

        // IA en el editor y el panel (mejorar, corregir y traducir textos, escribir la descripción para Google), con la
        // API de Anthropic. Mismas claves que la IA de Quasar, así Cosmo muestra el gasto igual. Una clave por cliente
        // (un espacio de trabajo en la consola de Anthropic, con su límite de gasto) para controlar y facturar el consumo.
        'ai' => [
            'enabled' => false,
            'api_key' => '',
            'model' => 'claude-opus-5-5',
            'base_url' => '',           // URL de la API si se pasa por un proxy o pasarela (vacío: la de Anthropic)
            'effort' => 'low',          // low | medium | high: cuánto razona el modelo (más = más lento y caro)
            'timeout' => 60,            // segundos
            'monthly_limit_eur' => 0,   // gasto máximo al mes en euros (0 = sin límite); al llegar, la IA se para
            'warn_at' => 0.8,           // a partir de esta fracción del límite, Cosmo avisa
            'eur_per_usd' => 0.92,      // cambio para pasar a euros los precios en dólares; revísalo
            // Dólares por millón de tokens (precios de Anthropic; compruébalos en su web al cambiar de modelo)
            'prices' => [
                'claude-haiku-5-5' => ['input' => 0.10, 'output' => 0.50],
                'claude-sonnet-5-5' => ['input' => 2.00, 'output' => 10.00],
                'claude-opus-5-5' => ['input' => 4.00, 'output' => 20.00],
            ],
        ],

        // Chat de Kepler (asistente con IA de pelu.online) en todas las páginas (lib/kepler.php). El token sale del panel de
        // Kepler; también se puede poner desde el panel de la web (/admin/ → Chat), que manda sobre este.
        'kepler' => [
            'url' => 'https://kepler.pelu.online',
            'token' => '',
        ],

        // Chat web de Asteroid (el gestor de incidencias de AFI) en todas las páginas (lib/asteroid.php): los visitantes
        // escriben y el cliente contesta desde Asteroid o Telegram. La clave es la «k=» del código que da Asteroid
        // (Suport → El meu xat web); también se puede poner desde el panel de la web (/admin/ → Chat), que manda sobre esta.
        'asteroid' => [
            'url' => 'https://sat.aficat.com',
            'key' => '',
        ],

        // Cabeceras de seguridad en todas las respuestas (lib/security.php): nosniff, X-Frame-Options,
        // Referrer-Policy, Permissions-Policy y HSTS (solo por HTTPS). Y /.well-known/security.txt.
        'security' => [
            'headers' => true,          // false = sin cabeceras (p. ej. si ya las pone el servidor)
            'hsts' => true,             // Strict-Transport-Security
            'hsts_max_age' => 31536000, // segundos (un año)
            'hsts_subdomains' => false, // includeSubDomains: solo si TODOS los subdominios tienen HTTPS
            'contact' => '',            // security.txt: correo o URL para avisar de fallos; vacío = no se publica
            'languages' => '',          // security.txt: idiomas de contacto, p. ej. 'ca, es, en'
        ],

        'log' => [
            'level' => 'info',          // debug | info | notice | warning | error
            'keep_days' => 30,
        ],
    ];
}

function neutron_config(): array {
    static $config = null;
    if ($config !== null) return $config;

    $config = neutron_config_defaults();
    $local = NEUTRON_ROOT . '/config.local.php';
    if (is_file($local)) {
        $override = require $local;
        if (is_array($override)) {
            $config = array_replace_recursive($config, $override);
        }
    }
    // Instalaciones anteriores a la 1.0 definían la contraseña como constante
    if ($config['admin_password_hash'] === '' && defined('NEUTRON_ADMIN_PASSWORD_HASH')) {
        $config['admin_password_hash'] = NEUTRON_ADMIN_PASSWORD_HASH;
    }
    // allow_ips es una lista: array_replace_recursive mezclaría la de serie con la local
    if (isset($override['remote']['allow_ips'])) {
        $config['remote']['allow_ips'] = array_values((array)$override['remote']['allow_ips']);
    }
    return $config;
}
