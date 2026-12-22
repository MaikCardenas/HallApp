# Log de Errores Resueltos y Pruebas — HallApp

Registro técnico de incidencias detectadas, causa raíz, solución aplicada y pruebas ejecutadas.

| Fecha | Módulo / Archivo | Incidencia / Error | Causa raíz | Solución aplicada | Estado |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 14/12/2026 | `app/Controllers/ApiController.php`, `Models/` | `Call to undefined function mb_strlen()` | Extensión `php-mbstring` no instalada en PHP 8.3 CLI | Se reemplazó `mb_strlen`, `mb_strtolower` y `mb_substr` por `strlen`, `strtolower` y `substr` | Resuelto |
| 14/12/2026 | `app/Controllers/ApiController.php` | HTTP 404 en Gemini (`gemini-2.5-flash`) | Modelo deprecado para nuevas cuentas | Actualizado a `gemini-3.5-flash-lite` y validado con respuesta `OK` | Resuelto |
| 14/12/2026 | `config/database.php` / pgAdmin | Conexión Neon requiere cifrado | `sslmode=prefer` en pgAdmin | Configurado `sslmode=require` en `config/database.php` y pgAdmin 4 | Resuelto |
| 14/12/2026 | `public/assets/styles.css` | Pie de página flotando en vistas cortas | `body` sin layout flex vertical | Aplicado *sticky footer* (`min-height: 100vh`, `flex: 1` en `main`) | Resuelto |
| 21/12/2026 | Sprint 3 Paso 1 (Reclamaciones) | `observacion_revision` y `revisado_por_id` sin uso en UI | Faltaba autenticación en revisión y campo de observación | Protegido `gestionar_reclamacion` con `Auth::user()`, agregado campo de observación y vista en Perfil | Verificado (`php -l`) |
