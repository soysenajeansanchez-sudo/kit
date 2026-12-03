<?php
/**
 * Config.php — Guarda y entrega la configuración de la aplicación.
 *
 * Analogía: es una caja fuerte con etiquetas. Pides la etiqueta
 * "DB_NAME" y te devuelve su valor. Las contraseñas NUNCA se escriben
 * dentro del código: viven en el archivo .env, fuera de /public.
 */

declare(strict_types=1);

final class Config
{
    /** @var array<string, string|int|bool|null> Valores cargados del .env */
    private static array $valores = [];

    /**
     * Lee el archivo .env (formato INI: CLAVE=valor) una sola vez.
     *
     * @throws RuntimeException si el archivo no existe o está mal escrito.
     */
    public static function load(string $ruta): void
    {
        if (!is_file($ruta) || !is_readable($ruta)) {
            throw new RuntimeException('No se encontró el archivo de configuración .env');
        }

        // INI_SCANNER_TYPED convierte "true"/"false"/números a su tipo real.
        $datos = parse_ini_file($ruta, false, INI_SCANNER_TYPED);

        if ($datos === false) {
            throw new RuntimeException('El archivo .env tiene un error de formato');
        }

        self::$valores = $datos;
    }

    /**
     * Devuelve un valor de configuración, o $porDefecto si no existe.
     */
    public static function get(string $clave, string|int|bool|null $porDefecto = null): string|int|bool|null
    {
        return self::$valores[$clave] ?? $porDefecto;
    }
}
