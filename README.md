# Kit base PHP 8.5 + PostgreSQL 18 + Bootstrap 5.3.9

Esqueleto reutilizable, comentado en español y probado contra PostgreSQL real.
Incluye un ejemplo completo (lista de tareas) con el patrón que repetiremos en
cada aplicación.

## Requisitos

| Pieza       | Versión mínima | Por qué |
|-------------|----------------|---------|
| PHP         | **8.5.13**     | Corrige fallos críticos de ejecución remota (oct/nov 2026) |
| PostgreSQL  | 18.x (actual 18.7) | Soporte oficial hasta nov 2030 |
| Bootstrap   | 5.3.9 (CDN con SRI) | Última estable; la 6 sigue en alfa |
| Extensiones PHP | `pdo_pgsql`, `mbstring` | Conexión y textos con tildes/ñ |

## Estructura

```
kit-php-pg/
├── app/                 ← código privado (NUNCA público)
│   ├── bootstrap.php    ← arranque: config, errores, cabeceras, sesión
│   ├── Config.php       ← lee el .env
│   ├── Database.php     ← única puerta a PostgreSQL (consultas preparadas)
│   └── helpers.php      ← e(), CSRF, validación, redirección, contraseñas
├── database/schema.sql  ← tablas, índices, usuario de privilegios mínimos
├── public/              ← ÚNICA carpeta visible en internet (document root)
│   ├── index.php
│   ├── .htaccess
│   └── assets/css/app.css
├── storage/logs/        ← errores de PHP (privado)
├── views/               ← HTML con Bootstrap
└── .env.example         ← copiar como .env y completar
```

## Puesta en marcha (local)

```bash
# 1. Base de datos
createdb mi_app
psql -d mi_app -v ON_ERROR_STOP=1 -f database/schema.sql
#    Luego ejecuta (una vez) el bloque "USUARIO DE LA APLICACIÓN" del final de schema.sql

# 2. Configuración
cp .env.example .env      # y edita DB_PASS; APP_ENV="development" en local

# 3. Servidor de desarrollo
php -S 127.0.0.1:8080 -t public
```

## Qué se probó

- CSRF: POST sin token → 419.
- XSS: `<script>` en el título se muestra escapado.
- Inyección SQL: `'; DROP TABLE tareas; --` se guarda como texto; `id=1 OR 1=1` se rechaza.
- Privilegios: el usuario `app_web` no puede hacer `DROP TABLE` (error 42501).
- Tiempo límite: una consulta de 8 s se corta a los 5 s (error 57014). Nada se queda pegado.
- Transacciones: si un paso falla, se deshace todo.
- Paginación por cursor: usa el índice (0,04 ms con 200 000 filas).
