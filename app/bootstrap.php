<?php
/**
 * bootstrap.php — El "arranque" de la aplicación.
 *
 * Analogía para niños: antes de jugar, preparamos la mesa.
 * Este archivo prepara TODO una sola vez por petición:
 *   1. Lee la configuración (contraseñas, nombre de la base, etc.).
 *   2. Configura cómo se muestran los errores (nunca al público).
 *   3. Envía cabeceras de seguridad al navegador.
 *   4. Inicia la sesión de forma segura.
 *   5. Carga las herramientas reutilizables (helpers y Database).
 *
 * Requisito: PHP 8.5.13 o superior (corrige fallos críticos de oct/nov 2026).
 */

declare(strict_types=1);

// Ruta raíz del proyecto (la carpeta que contiene /app, /public, /views...).
define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/Config.php';
require BASE_PATH . '/app/Database.php';
require BASE_PATH . '/app/helpers.php';

// ---------------------------------------------------------------------------
// 1. Configuración: se lee del archivo .env, que vive FUERA de /public.
// ---------------------------------------------------------------------------
Config::load(BASE_PATH . '/.env');

$esProduccion = Config::get('APP_ENV', 'production') === 'production';

// ---------------------------------------------------------------------------
// 2. Errores: en producción se guardan en un log, jamás se muestran.
//    Mostrar errores al público regala pistas a un atacante.
// ---------------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', $esProduccion ? '0' : '1');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

// Cualquier excepción no atrapada termina aquí: se registra y se muestra
// una página genérica, sin detalles internos.
set_exception_handler(static function (Throwable $e) use ($esProduccion): void {
    error_log(sprintf('[%s] %s en %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

    if (!headers_sent()) {
        http_response_code(500);
    }

    echo $esProduccion
        ? 'Ocurrió un error inesperado. Intenta de nuevo más tarde.'
        : '<pre>' . e((string) $e) . '</pre>';
});

// ---------------------------------------------------------------------------
// 3. Cabeceras de seguridad (solo si es una petición web, no consola).
// ---------------------------------------------------------------------------
if (PHP_SAPI !== 'cli') {
    enviarCabecerasSeguridad();
    iniciarSesionSegura();
}
