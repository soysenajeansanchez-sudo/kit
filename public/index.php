<?php
/**
 * public/index.php — La puerta de entrada (el ÚNICO archivo PHP público).
 *
 * Ejemplo completo y pequeño: una lista de tareas.
 * Muestra el patrón que repetiremos en todas las aplicaciones:
 *   GET  → leer y mostrar.
 *   POST → verificar CSRF → validar → guardar → redirigir (patrón PRG).
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

const POR_PAGINA = 20;

// ---------------------------------------------------------------------------
// 1. ACCIONES (POST): crear, marcar, borrar.
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    // Lista blanca de acciones permitidas: lo demás se rechaza.
    $accion = $_POST['accion'] ?? '';

    match ($accion) {
        'crear'   => crearTarea(),
        'alternar'=> alternarTarea(),
        'borrar'  => borrarTarea(),
        default   => flash('danger', 'Acción no permitida.'),
    };

    redirigir('/');
}

// ---------------------------------------------------------------------------
// 2. LECTURA (GET): lista paginada por "cursor" (keyset).
//    En lugar de OFFSET (que se vuelve lento con muchas filas), pedimos
//    "las tareas con id menor que el último que vi". Usa el índice siempre.
// ---------------------------------------------------------------------------
//    OJO: usamos DOS consultas simples en vez de una "flexible" con
//    (:cursor IS NULL OR id < :cursor). Probado con EXPLAIN ANALYZE: cuando
//    PostgreSQL reutiliza el plan genérico, la versión flexible recorre toda
//    la tabla (25 ms con 200 mil filas) y la simple usa el índice (0,04 ms).
$cursor = enteroPositivo($_GET['antes_de'] ?? null);
$limite = POR_PAGINA + 1; // +1 para saber si existe otra página

$tareas = $cursor === null
    ? Database::all(
        'SELECT id, titulo, completada, creada_en
           FROM tareas
          ORDER BY id DESC
          LIMIT :limite',
        ['limite' => $limite],
    )
    : Database::all(
        'SELECT id, titulo, completada, creada_en
           FROM tareas
          WHERE id < :cursor
          ORDER BY id DESC
          LIMIT :limite',
        ['cursor' => $cursor, 'limite' => $limite],
    );

$hayMas = count($tareas) > POR_PAGINA;
$tareas = array_slice($tareas, 0, POR_PAGINA);
$siguienteCursor = $hayMas ? end($tareas)['id'] : null;

vista('tareas/index', [
    'titulo'          => 'Mis tareas',
    'tareas'          => $tareas,
    'siguienteCursor' => $siguienteCursor,
]);

// ---------------------------------------------------------------------------
// Funciones de cada acción (pequeñas y con un solo propósito).
// ---------------------------------------------------------------------------

function crearTarea(): void
{
    $titulo = textoPost('titulo', 1, 120);

    if ($titulo === null) {
        flash('warning', 'El título debe tener entre 1 y 120 caracteres.');
        return;
    }

    Database::execute('INSERT INTO tareas (titulo) VALUES (:titulo)', ['titulo' => $titulo]);
    flash('success', 'Tarea creada.');
}

function alternarTarea(): void
{
    $id = enteroPositivo($_POST['id'] ?? null);

    if ($id === null) {
        flash('danger', 'Tarea no válida.');
        return;
    }

    // RETURNING devuelve el nuevo estado sin otra consulta (un solo viaje).
    $fila = Database::one(
        'UPDATE tareas
            SET completada = NOT completada, actualizada_en = now()
          WHERE id = :id
      RETURNING completada',
        ['id' => $id],
    );

    flash($fila ? 'success' : 'warning', $fila ? 'Tarea actualizada.' : 'La tarea no existe.');
}

function borrarTarea(): void
{
    $id = enteroPositivo($_POST['id'] ?? null);

    $borradas = $id === null ? 0 : Database::execute('DELETE FROM tareas WHERE id = :id', ['id' => $id]);

    flash($borradas === 1 ? 'success' : 'warning', $borradas === 1 ? 'Tarea borrada.' : 'La tarea no existe.');
}
