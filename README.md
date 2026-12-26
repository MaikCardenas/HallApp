<div align="center">

# 🔍 HallApp — Sistema de Objetos Perdidos y Encontrados

**Plataforma web nacional (Colombia) para reportar, buscar, clasificar con IA y recuperar objetos extraviados de forma segura.**

![PHP](https://img.shields.io/badge/PHP-8.3%20MVC-777BB4?style=for-the-badge&logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Neon%20Serverless-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)
![Gemini AI](https://img.shields.io/badge/Google%20Gemini-3.5%20Flash%20Lite-8E75B2?style=for-the-badge&logo=googlegemini&logoColor=white)
![Version](https://img.shields.io/badge/Versi%C3%B3n-v2.0.0-4338ca?style=for-the-badge)

</div>

---

## ✨ Características principales

| Módulo | Funcionalidades clave |
| :--- | :--- |
| **🔎 Explorar (Catálogo)** | Listado exclusivo de objetos activos (`estado = 'activa'`), buscador en tiempo real por texto/ciudad/barrio, **selector dinámico de ciudad**, chips de categorías, tiempo relativo, botón **Limpiar filtros** y protección anti-XSS. |
| **📢 Publicaciones e Imágenes** | Registro autenticado con **Ciudad (Colombia)**, **Barrio / Sector**, **Lugar específico**, compresión automática de imágenes hasta **10 MB**, auto-guardado de borrador y **edición, cierre o eliminación** de publicaciones propias (`editar.php`) + botón **Compartir enlace**. |
| **🤖 Asistencia Inteligente (IA)** | **Google Gemini (`gemini-3.5-flash-lite`)** multimodal (analiza texto + foto adjunta) para sugerir descripción y categoría, con respaldo automático local (`fallback`) y auditoría en `sugerencias_ia`. |
| **💬 Bandeja Privada (Chat)** | Login obligatorio para reclamar, bloqueo de auto-reclamación (UI, API y trigger SQL), **hilo de chat bidireccional multi-mensaje** (`mensajes_reclamacion`) en **Mi Perfil**, badge de notificaciones y confirmación `SweetAlert2` al aprobar/rechazar. |
| **👤 Perfil y Seguridad** | Registro con validación lógica y formato *Title Case* (`Nombre Apellido`), contraseñas con `password_hash`, **cambio seguro de contraseña**, avatar de iniciales, 4 métricas, edición de datos y menú móvil responsive (`☰`). |

---

## 🏗️ Arquitectura del Sistema (MVC)

```mermaid
flowchart LR
    U["🌐 Navegador (HTML5 + CSS3 + JS + tsParticles)"] --> FC["public/index.php (Front Controller)"]
    FC --> HC["Home / Publicacion / Auth / Info Controllers"]
    FC --> AC["ApiController (?action=...)"]
    HC --> M["Models (Publicacion, Categoria, Reclamacion, Usuario, Rol)"]
    AC --> M
    M --> DB[("🐘 Neon PostgreSQL\n7 Tablas · 2 Vistas · Triggers")]
    AC --> AI["✨ Google Gemini API\n(Texto + Imagen)"]
```

---

## 📁 Estructura del Proyecto

```text
PROYECTO_OBJETOS_PERDIDOS_Y_ENCONTRADOS/
├── app/
│   ├── Config/
│   │   ├── Auth.php                  # Gestión de sesiones y control de acceso
│   │   └── Database.php              # Conexión PDO a Neon PostgreSQL / respaldo JSON
│   ├── Controllers/
│   │   ├── ApiController.php         # Endpoints JSON (CRUD, filtros, IA multimodal, bandeja)
│   │   ├── AuthController.php        # Login, registro, perfil y cierre de sesión
│   │   ├── HomeController.php        # Catálogo principal Explorar y métricas
│   │   ├── InfoController.php        # Flujo del sistema y roles desde PostgreSQL
│   │   ├── PublicacionController.php # Vistas de crear publicación y detalle
│   │   └── ReclamacionController.php # Redirección segura a bandeja privada
│   ├── Models/
│   │   ├── CategoriaModel.php        # Catálogo de categorías e inferencia local
│   │   ├── PublicacionModel.php      # Listado activo, búsqueda Colombia y detalle
│   │   ├── ReclamacionModel.php      # Creación, permisos por dueño y revisión
│   │   ├── RolModel.php              # Roles del SRS (Sección 2.3)
│   │   └── UsuarioModel.php          # Registro, validación de nombres, perfil y bandeja
│   └── Views/
│       ├── auth/                     # login.php, registro.php, perfil.php (bandeja chat)
│       ├── home/                     # index.php (Hero + Catálogo Explorar)
│       ├── info/                     # como_funciona.php
│       ├── layouts/                  # header.php y footer.php
│       ├── publicaciones/            # crear.php, editar.php y detalle.php
│       └── reclamaciones/            # index.php
├── config/
│   └── database.example.php          # Plantilla de conexión PostgreSQL (estilo PDO)
├── database/
│   └── hallapp_neon_postgres.sql     # Script completo (tablas, triggers, vistas y seed)
├── public/
│   ├── index.php                     # Punto de entrada único (Front Controller)
│   ├── assets/                       # styles.css y logo-hallapp.jpg
│   └── uploads/                      # Imágenes subidas (ignorado en Git)
├── data/                             # Respaldo JSON local si no hay BD configurada
├── EXTRAS/
│   ├── BITACORA_TECNICA_HALLAPP.md   # Evolución técnica y matriz de cumplimiento SRS
│   ├── LOG_ERRORES_Y_PRUEBAS.md      # Registro de incidencias resueltas y pruebas
│   ├── HallApp_SRS_v1.0.docx         # Especificación de Requisitos de Software
│   ├── HallApp_Metodologia_v1.0.docx # Metodología ágil de 4 semanas
│   ├── HallApp_Tecnologias_v1.0.docx # Especificación tecnológica
│   └── Plan_trabajo_objetos_perdidos_4_semanas.docx
├── .env.example                      # Plantilla de variables (GEMINI_API_KEY / DATABASE_URL)
└── .gitignore                        # Protege .env, config/database.php y uploads/
```

---

## 🐘 Base de Datos (PostgreSQL / Neon)

El esquema en `database/hallapp_neon_postgres.sql` incluye:
* **8 Tablas:** `roles`, `usuarios`, `categorias`, `publicaciones`, `imagenes_publicacion`, `reclamaciones`, `mensajes_reclamacion`, `sugerencias_ia`.
* **Restricciones y Reglas:** `chk_usuarios_nombre_logico` (formato *Title Case* real), `tamano_bytes <= 10485760` (10 MB) y validación de tipos MIME.
* **Triggers:** `trg_reclamacion_aprobada` (cambia la publicación a `reclamada`), `trg_evitar_autoreclamacion` (impide reclamar publicaciones propias) y actualización automática de `fecha_actualizacion`.
* **2 Vistas para pgAdmin:** `vw_publicaciones_detalle` y `vw_reclamaciones_gestion`.

---

## 🚀 Instalación y Ejecución Local

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/MaikCardenas/HallApp.git
   cd HallApp
   ```
2. **Crear la base de datos en Neon / pgAdmin:**
   Ejecuta el script completo `database/hallapp_neon_postgres.sql` en tu SQL Editor de Neon o pgAdmin 4.
3. **Configurar credenciales de PostgreSQL:**
   ```bash
   cp config/database.example.php config/database.php
   ```
   Edita `config/database.php` con tu `$host`, `$dbname`, `$user` y `$password` de Neon (`$sslmode = 'require'`).
4. **Configurar API Key de Gemini (opcional para IA real):**
   ```bash
   cp .env.example .env
   ```
   Agrega tu clave en `GEMINI_API_KEY=...` (obtenida en Google AI Studio).
5. **Iniciar el servidor PHP:**
   ```bash
   php -S localhost:8001 -t public
   ```
   Abre **`http://localhost:8001`** en tu navegador.

---

## 🌿 Flujo de Ramas (GitFlow adaptado)

```text
  qa (desarrollo y pruebas) ──▶ develop (integración) ──▶ main (producción estable)
```

* **`qa`:** Rama de trabajo diario y pruebas iniciales.
* **`develop`:** Rama protegida; recibe cambios desde `qa` mediante Pull Request para validación integral.
* **`main`:** Rama protegida de producción; recibe únicamente versiones probadas desde `develop` mediante Pull Request y Releases (`v1.0.0`, `v1.1.0`, `v2.0.0`).

---

## 📚 Documentación Complementaria
* [Bitácora Técnica y Matriz SRS](EXTRAS/BITACORA_TECNICA_HALLAPP.md)
* [Log de Errores Resueltos y Pruebas](EXTRAS/LOG_ERRORES_Y_PRUEBAS.md)
