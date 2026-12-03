<?php
/**
 * helpers.php — Caja de herramientas reutilizables.
 *
 * Cada función hace UNA sola cosa y tiene un nombre que dice qué hace.
 * Así el resto del código se lee como un cuento.
 */

declare(strict_types=1);

// ===========================================================================
// SALIDA SEGURA (anti-XSS)
// ===========================================================================

/**
 * Escapa texto antes de mostrarlo en HTML.
 * Regla de oro: TODO dato que venga del usuario o de la base pasa por e().
 * Ejemplo: <?= e($tarea['titulo']) ?>
 */
function e(string|int|float|null $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

// ===========================================================================
// CABECERAS Y SESIÓN
// ===========================================================================

/**
 * Indica al navegador reglas de seguridad para esta página.
 * La CSP (Content-Security-Policy) solo permite cargar código desde
 * nuestro propio sitio y desde el CDN oficial de Bootstrap (jsDelivr).
 */
function enviarCabecerasSeguridad(): void
{
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' https://cdn.jsdelivr.net; "
        . "style-src 'self' https://cdn.jsdelivr.net; "
        . "img-src 'self' data:; "
        . "form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    // HSTS solo si ya estamos en HTTPS (obliga a usar HTTPS en el futuro).
    if (esHttps()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/** ¿La petición llegó por HTTPS? */
function esHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/**
 * Inicia la sesión con opciones seguras.
 * (PHP 8.6 ya trae varias por defecto; en 8.5 las ponemos nosotros.)
 */
function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');   // rechaza IDs de sesión inventados
    ini_set('session.use_only_cookies', '1');  // el ID nunca viaja en la URL

    session_name('APPSESSID');
    session_start([
        'cookie_httponly' => true,       // JavaScript no puede leer la cookie
        'cookie_secure'   => esHttps(),  // solo viaja por HTTPS
        'cookie_samesite' => 'Lax',      // ayuda contra CSRF
    ]);
}

// ===========================================================================
// CSRF (falsificación de peticiones)
// ===========================================================================

/**
 * Devuelve el token CSRF de la sesión (lo crea si no existe).
 * Analogía: es la contraseña secreta del club. Solo los formularios
 * de NUESTRO sitio la conocen.
 */
function csrfToken(): string
{
    return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
}

/** Campo oculto listo para pegar dentro de cada <form method="post">. */
function csrfCampo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrfToken()) . '">';
}

/**
 * Verifica el token. Si no coincide, corta la petición con 419.
 * hash_equals compara en tiempo constante (no da pistas por tiempos).
 */
function verificarCsrf(): void
{
    $enviado = $_POST['_csrf'] ?? '';

    if (!is_string($enviado) || !hash_equals(csrfToken(), $enviado)) {
        http_response_code(419);
        exit('La sesión expiró o el formulario no es válido. Recarga la página.');
    }
}

// ===========================================================================
// ENTRADA DE DATOS (validar SIEMPRE en el servidor)
// ===========================================================================

/**
 * Lee un texto del formulario, quita espacios y valida su longitud.
 * Devuelve null si no cumple. mb_strlen cuenta letras, no bytes (ñ, tildes).
 */
function textoPost(string $campo, int $min = 1, int $max = 255): ?string
{
    $valor = $_POST[$campo] ?? null;

    if (!is_string($valor)) {
        return null;
    }

    $valor = trim($valor);
    $largo = mb_strlen($valor, 'UTF-8');

    return ($largo >= $min && $largo <= $max) ? $valor : null;
}

/** Lee un entero positivo (por ejemplo un id) de GET o POST. */
function enteroPositivo(mixed $valor): ?int
{
    $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $numero === false ? null : $numero;
}

// ===========================================================================
// NAVEGACIÓN
// ===========================================================================

/**
 * Redirige y termina. Solo acepta rutas internas ("/..."),
 * para evitar redirecciones abiertas hacia sitios ajenos.
 */
function redirigir(string $ruta): never
{
    if (!str_starts_with($ruta, '/') || str_starts_with($ruta, '//')) {
        $ruta = '/';
    }

    header('Location: ' . $ruta, true, 303); // 303: después de POST, ir con GET
    exit;
}

/** Guarda un mensaje para mostrarlo una sola vez en la siguiente página. */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['_flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/**
 * Entrega y borra los mensajes pendientes.
 *
 * @return list<array{tipo: string, mensaje: string}>
 */
function tomarFlash(): array
{
    $mensajes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return $mensajes;
}

/**
 * Muestra una vista dentro del layout general.
 *
 * @param array<string, mixed> $datos Variables que la vista podrá usar.
 */
function vista(string $nombre, array $datos = []): void
{
    // Lista blanca: solo letras, números, guiones y "/" (evita ../../).
    if (!preg_match('~^[a-z0-9_/-]+$~', $nombre)) {
        throw new InvalidArgumentException('Nombre de vista no válido');
    }

    extract($datos, EXTR_SKIP);

    ob_start();
    require BASE_PATH . '/views/' . $nombre . '.php';
    $contenido = ob_get_clean();

    require BASE_PATH . '/views/layout.php';
}

// ===========================================================================
// CONTRASEÑAS (para cuando agregues usuarios)
// ===========================================================================

/**
 * Crea el hash de una contraseña con Argon2id (recomendado por OWASP)
 * si el servidor lo soporta; si no, bcrypt (por defecto en PHP).
 * Guarda el resultado en una columna de texto (mínimo 255 caracteres).
 */
function hashContrasena(string $contrasena): string
{
    if (defined('PASSWORD_ARGON2ID')) {
        // Parámetros mínimos OWASP: 19 MiB de memoria, 2 iteraciones, 1 hilo.
        return password_hash($contrasena, PASSWORD_ARGON2ID, [
            'memory_cost' => 19456,
            'time_cost'   => 2,
            'threads'     => 1,
        ]);
    }

    // bcrypt solo usa los primeros 72 bytes: más largo sería engañoso.
    if (strlen($contrasena) > 72) {
        throw new InvalidArgumentException('La contraseña supera 72 bytes');
    }

    return password_hash($contrasena, PASSWORD_BCRYPT, ['cost' => 12]);
}

/** Comprueba una contraseña contra su hash guardado. */
function verificarContrasena(string $contrasena, string $hash): bool
{
    return password_verify($contrasena, $hash);
}
