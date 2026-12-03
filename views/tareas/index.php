<?php
/**
 * views/tareas/index.php — Lista de tareas.
 * Variables: $tareas (lista), $siguienteCursor (int|null).
 * Regla: todo lo que se imprime pasa por e().
 */
declare(strict_types=1);
?>
<div class="row justify-content-center">
    <div class="col-lg-8">

        <h1 class="h3 mb-4">Mis tareas</h1>

        <!-- Formulario para crear: método POST + token CSRF + validación HTML -->
        <form method="post" action="/" class="card card-body shadow-sm mb-4">
            <?= csrfCampo() ?>
            <input type="hidden" name="accion" value="crear">
            <label for="titulo" class="form-label">Nueva tarea</label>
            <div class="input-group">
                <input type="text" id="titulo" name="titulo" class="form-control"
                       maxlength="120" required autocomplete="off"
                       placeholder="Ej.: Estudiar consultas preparadas">
                <button type="submit" class="btn btn-primary">Agregar</button>
            </div>
            <div class="form-text">Máximo 120 caracteres.</div>
        </form>

        <?php if ($tareas === []): ?>
            <p class="text-body-secondary">Aún no hay tareas. ¡Crea la primera!</p>
        <?php else: ?>
            <ul class="list-group shadow-sm">
                <?php foreach ($tareas as $t): ?>
                    <li class="list-group-item d-flex align-items-center gap-2">
                        <span class="flex-grow-1 <?= $t['completada'] ? 'text-decoration-line-through text-body-secondary' : '' ?>">
                            <?= e($t['titulo']) ?>
                        </span>

                        <form method="post" action="/" class="d-inline">
                            <?= csrfCampo() ?>
                            <input type="hidden" name="accion" value="alternar">
                            <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                            <button class="btn btn-sm btn-outline-success">
                                <?= $t['completada'] ? 'Reabrir' : 'Hecha' ?>
                            </button>
                        </form>

                        <form method="post" action="/" class="d-inline">
                            <?= csrfCampo() ?>
                            <input type="hidden" name="accion" value="borrar">
                            <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                            <button class="btn btn-sm btn-outline-danger">Borrar</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($siguienteCursor !== null): ?>
                <a class="btn btn-link mt-3" href="/?antes_de=<?= e($siguienteCursor) ?>">Ver más antiguas →</a>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</div>
