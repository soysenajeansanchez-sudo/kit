# Taller: el detective de errores

## Reglas

1. Resuelve los niveles **en orden**. Los errores del nivel 1 no te dejan ver los demás.
2. Para cada error, anota en la tabla del final: archivo, línea, qué estaba mal y cómo lo corregiste.
3. Está prohibido "apagar" una validación o borrar una función para que algo funcione. El error siempre es pequeño.
4. Usa las pistas del final solo si llevas más de 10 minutos atascado en un error.


## Herramientas del detective

| Herramienta | Para qué sirve |
|---|---|
| La terminal de `php -S` | Muestra errores graves cuando la página sale en blanco (error 500). |
| `php -l archivo.php` | Revisa la sintaxis de un archivo sin ejecutarlo. |
| `storage/logs/php-error.log` | Guarda el detalle de los errores (incluidos los de SQL). |
| Navegador, tecla F12 | Pestaña *Consola* (errores de JavaScript) y *Red* (códigos 200, 403, 404, 419, 500). |
| La barra de direcciones | Te dice a qué página te mandó el sistema. |

**Método en 4 pasos:** 1) reproduce el síntoma · 2) lee el mensaje completo (archivo y línea) · 3) compara con un archivo parecido que sí funciona · 4) corrige y vuelve a probar.

