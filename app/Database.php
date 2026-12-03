<?php
/**
 * Database.php — La ÚNICA puerta hacia PostgreSQL.
 *
 * Analogía: es el cartero. Tú le das una carta (la consulta SQL) y,
 * por separado, el paquete (los datos). El cartero nunca mezcla el
 * paquete dentro de la carta: así nadie puede "colar" órdenes falsas.
 * Eso se llama CONSULTA PREPARADA y es la defensa principal contra la
 * inyección SQL (OWASP).
 *
 * Reglas de este archivo:
 *   - Una sola conexión por petición (patrón "lazy singleton").
 *   - Errores como excepciones (nunca silenciosos).
 *   - Preparaciones reales del servidor (sin emulación).
 *   - Tiempos límite: si algo tarda demasiado, se corta. Nunca se "pega".
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    /** No se permite crear objetos: todo se usa con Database::metodo(). */
    private function __construct()
    {
    }

    /**
     * Devuelve la conexión, creándola solo la primera vez que se necesita.
     */
    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        // connect_timeout: segundos máximos para conectar.
        // options: statement_timeout corta cualquier consulta que pase el
        // límite; idle_in_transaction_session_timeout evita transacciones
        // abandonadas que bloquean tablas.
        $dsn = sprintf(
            "pgsql:host=%s;port=%d;dbname=%s;sslmode=%s;connect_timeout=%d;"
            . "options='-c statement_timeout=%d -c idle_in_transaction_session_timeout=%d'",
            Config::get('DB_HOST', '127.0.0.1'),
            (int) Config::get('DB_PORT', 5432),
            Config::get('DB_NAME'),
            Config::get('DB_SSLMODE', 'prefer'),
            (int) Config::get('DB_CONNECT_TIMEOUT', 5),
            (int) Config::get('DB_STATEMENT_TIMEOUT_MS', 5000),
            (int) Config::get('DB_IDLE_TX_TIMEOUT_MS', 10000),
        );

        self::$pdo = new PDO($dsn, (string) Config::get('DB_USER'), (string) Config::get('DB_PASS'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errores = excepciones
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // filas como arreglos asociativos
            PDO::ATTR_EMULATE_PREPARES   => false,                  // preparación real en el servidor
            PDO::ATTR_STRINGIFY_FETCHES  => false,                  // números llegan como números
        ]);

        return self::$pdo;
    }

    /**
     * Ejecuta una consulta preparada y devuelve el "statement".
     *
     * @param array<string|int, mixed> $parametros Valores para los marcadores :nombre
     */
    public static function run(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);

        foreach ($parametros as $clave => $valor) {
            // Enviamos el tipo correcto a PostgreSQL (int, bool, null o texto).
            $tipo = match (true) {
                is_int($valor)  => PDO::PARAM_INT,
                is_bool($valor) => PDO::PARAM_BOOL,
                $valor === null => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $stmt->bindValue(is_int($clave) ? $clave + 1 : ':' . ltrim($clave, ':'), $valor, $tipo);
        }

        $stmt->execute();

        return $stmt;
    }

    /**
     * Devuelve todas las filas.
     *
     * @param array<string|int, mixed> $parametros
     * @return list<array<string, mixed>>
     */
    public static function all(string $sql, array $parametros = []): array
    {
        return self::run($sql, $parametros)->fetchAll();
    }

    /**
     * Devuelve una sola fila, o null si no existe.
     *
     * @param array<string|int, mixed> $parametros
     * @return array<string, mixed>|null
     */
    public static function one(string $sql, array $parametros = []): ?array
    {
        $fila = self::run($sql, $parametros)->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Ejecuta INSERT/UPDATE/DELETE y devuelve cuántas filas cambiaron.
     *
     * @param array<string|int, mixed> $parametros
     */
    public static function execute(string $sql, array $parametros = []): int
    {
        return self::run($sql, $parametros)->rowCount();
    }

    /**
     * Ejecuta varias operaciones como "todo o nada".
     * Si algo falla dentro de $trabajo, se deshace todo (ROLLBACK).
     *
     * @template T
     * @param callable(): T $trabajo
     * @return T
     */
    public static function transaction(callable $trabajo): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();

        try {
            $resultado = $trabajo();
            $pdo->commit();

            return $resultado;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
