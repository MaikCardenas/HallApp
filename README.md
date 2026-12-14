# HallApp — Sistema de Objetos Perdidos y Encontrados

Aplicación web desarrollada en **PHP 8.3 (Arquitectura MVC)** con base de datos **PostgreSQL (Neon)** e integración de **Google Gemini (`gemini-3.5-flash-lite`)** para sugerencia automática de descripciones y categorización de objetos.

## Estructura del Proyecto
* `app/` — Lógica MVC (`Config/`, `Controllers/`, `Models/`, `Views/`)
* `config/` — Plantilla de conexión a PostgreSQL (`database.example.php`)
* `database/` — Script completo SQL para Neon / pgAdmin (`hallapp_neon_postgres.sql`)
* `public/` — Front Controller (`index.php`), estilos, logotipo y carpeta `uploads/`
* `EXTRAS/` — Documentación SRS, Metodología, Tecnologías, Plan de trabajo, Evidencias y Bitácora Técnica

## Instalación rápida
1. Ejecuta `database/hallapp_neon_postgres.sql` en tu base de datos **Neon** o **pgAdmin 4**.
2. Copia `config/database.example.php` como `config/database.php` y coloca tus credenciales de PostgreSQL.
3. Copia `.env.example` como `.env` y agrega tu `GEMINI_API_KEY`.
4. Inicia el servidor local:
   ```bash
   php -S localhost:8001 -t public
   ```
5. Abre **`http://localhost:8001`** en tu navegador.
