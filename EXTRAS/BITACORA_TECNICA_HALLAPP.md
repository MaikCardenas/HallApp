# Bitácora Técnica y Cambios de Arquitectura — HallApp

**Fecha de actualización:** 14/12/2026  
**Proyecto:** HallApp – Aplicación web de objetos perdidos y encontrados (SENA · ADSO)

---

## 1. Cambio de Stack y Arquitectura (Decisión consolidada)
Respecto a la propuesta inicial de los documentos v1.0 (React + Firebase), se definió consolidar el proyecto en **una única arquitectura y lenguaje**:

* **Backend y Servidor:** PHP 8.3 bajo patrón **MVC (Modelo – Vista – Controlador)** con driver `pdo_pgsql`.
* **Base de datos oficial:** **PostgreSQL** (Neon Serverless + pgAdmin 4) conectada mediante `config/database.php` (basado en `config/database.example.php` estilo Dentix) o `DATABASE_URL` en `.env`, con respaldo local en `data/*.json` si aún no se configura la conexión. Almacenamiento de imágenes en `public/uploads/`.
* **Frontend:** HTML5, CSS3 modular (`styles.css`), JavaScript Fetch API, `tsParticles` (fondo animado), `AOS` (animaciones al scroll) y `SweetAlert2` (alertas).
* **Puerto de ejecución local:** `8001` (`php -S localhost:8001 -t public`) para evitar conflicto con el puerto `8000`.

---

## 2. Estructura actual del proyecto
```text
PROYECTO_OBJETOS_PERDIDOS_Y_ENCONTRADOS/
├── EXTRAS/                         # Documentación (.docx), evidencias y esta bitácora
├── app/
│   ├── Config/Database.php         # Lectura/escritura JSON y rutas de almacenamiento
│   ├── Controllers/
│   │   ├── HomeController.php      # Renderiza la vista principal y métricas
│   │   └── ApiController.php       # Endpoints REST (?action=...)
│   ├── Models/
│   │   ├── CategoriaModel.php      # Catálogo e inferencia automática por texto
│   │   ├── PublicacionModel.php    # Listado, filtros, creación y estado
│   │   └── ReclamacionModel.php    # Registro y gestión de reclamaciones
│   └── Views/home/index.php        # Vista principal, catálogo y modales
├── data/                           # Base de datos JSON (fuera de public/)
└── public/                         # Raíz pública del servidor web
    ├── index.php                   # Front Controller + Autoloader App\
    ├── assets/                     # styles.css y logo-hallapp.jpg
    └── uploads/                    # Imágenes subidas por los usuarios
```

---

## 3. Registro de cambios implementados (Sprint 2)
1. **Base de datos y API MVC (`ApiController.php` + Modelos):**
   * Listado y filtrado de publicaciones por texto, categoría y tipo (`perdido` / `encontrado`).
   * Creación de publicaciones con validación de título, descripción e imagen (`JPG`, `PNG`, `WEBP`, máx. 5 MB).
   * Sugerencia automática de categoría y descripción (`?action=sugerir_ia`).
   * Registro y revisión de reclamaciones (`aprobada` / `rechazada`), actualizando automáticamente la publicación a estado `reclamada` al aprobar.
2. **Diseño visual e identidad:**
   * Paleta propia **Índigo (`#4338ca` / `#6366f1`) + Ámbar (`#f59e0b`)** sobre cuadrícula sutil.
   * Fondo animado interactivo con partículas (`tsParticles`) y esferas difuminadas.
   * Logotipo oficial **HallApp** (`logo-hallapp.jpg`) integrado en el navbar y favicon SVG.
3. **Limpieza:**
   * Se eliminó la carpeta inicial `hallapp/` (React/Firebase) y el subdirectorio `hallapp-php/`, trabajando directamente sobre la carpeta madre con la arquitectura PHP MVC.
4. **Base de datos PostgreSQL (Neon & pgAdmin):**
   * Se creó `database/hallapp_neon_postgres.sql` con todos los roles del SRS (`persona_consultora`, `persona_publicadora`, `persona_reclamante`, `responsable_revision`) y los 6 módulos (`roles`, `usuarios`, `categorias`, `publicaciones`, `imagenes_publicacion`, `reclamaciones`, `sugerencias_ia`), además de índices, triggers y vistas (`vw_publicaciones_detalle`, `vw_reclamaciones_gestion`).
   * Conexión activa mediante `config/database.php` contra Neon PostgreSQL 18.7.
5. **Vistas y Controladores MVC completos (`app/Views/` + `app/Controllers/`):**
   * Layouts reutilizables: `layouts/header.php` y `layouts/footer.php`.
   * Vistas dedicadas: `home/index.php` (con chips rápidos por categoría), `publicaciones/crear.php` (con vista previa de imagen y asistencia IA), `publicaciones/detalle.php` (detalle + formulario de reclamación), `reclamaciones/index.php` (panel de revisión con filtros por estado) e `info/como_funciona.php` (flujo y roles desde PostgreSQL).
   * Controladores: `HomeController`, `PublicacionController`, `ReclamacionController`, `InfoController`, `AuthController` y `ApiController`.
6. **Módulo de Autenticación y Perfil (`Auth.php`, `UsuarioModel.php`, `AuthController.php`):**
   * Registro (`?page=registro`), inicio de sesión (`?page=login`) y perfil de usuario (`?page=perfil`) conectados a `usuarios` y `roles` en Neon PostgreSQL (`password_hash` / `password_verify`).
   * Reportar objetos (`?page=publicar`) requiere sesión iniciada y vincula `usuario_id` en `publicaciones`, apareciendo tanto en **Explorar** como en el perfil del usuario.

---

## 4. Verificación de Cumplimiento frente al SRS v1.0 (Versión 1.0 Estable)

| Requisito SRS | Descripción | Implementación verificada | Estado |
| :--- | :--- | :--- | :--- |
| **RF-01** | Consultar publicaciones y su detalle | `?page=inicio` y `?page=detalle&id=...` | Cumple |
| **RF-02** | Crear una publicación | `?page=publicar` + `ApiController::crear_publicacion` | Cumple |
| **RF-03** | Organizar publicaciones por categorías | Tabla `categorias` + `CategoriaModel` + selectores | Cumple |
| **RF-04** | Cargar y asociar imágenes | `public/uploads/` + tabla `imagenes_publicacion` | Cumple |
| **RF-05** | Buscar publicaciones por texto | Buscador `#f-texto` con consulta `ILIKE` en PostgreSQL | Cumple |
| **RF-06** | Filtrar publicaciones por categoría | Chips rápidos + selector `#f-categoria` y `#f-tipo` | Cumple |
| **RF-07** | Registrar reclamación asociada | Formulario en `?page=detalle` + `ReclamacionModel::crear` | Cumple |
| **RF-08** | Consultar y gestionar reclamaciones | `?page=reclamaciones` + trigger `trg_reclamacion_aprobada` | Cumple |
| **RF-09** | Generar descripción sugerida con IA | `?action=sugerir_ia` (`gemini-3.5-flash-lite`) | Cumple |
| **RF-10** | Sugerir categoría con IA | Validación contra catálogo activo `categorias` | Cumple |
| **RF-11** | Revisar y confirmar sugerencias de IA | Campos editables antes de guardar + tabla `sugerencias_ia` | Cumple |
| **RNF-02 / 03** | Seguridad y privacidad | Contraseñas con `password_hash`, credenciales en `.gitignore` | Cumple |
| **RNF-08** | Validación de imágenes | Solo `JPG`, `PNG`, `WEBP` hasta `5 MB` en PHP y SQL | Cumple |
| **RNF-09** | Resiliencia de IA | Fallback automático local si falla la API externa | Cumple |

---

## 5. Avances Sprint 3 (Camino a v2.0)
* **Paso 1 — Reclamaciones completas y trazabilidad (`21/12/2026`):**
  * Autocompletado de nombre y contacto en `?page=detalle` cuando el usuario tiene sesión iniciada.
  * Protección de `?action=gestionar_reclamacion` exigiendo sesión iniciada (`HTTP 401` si no hay sesión).
  * Registro de `revisado_por_id` y `observacion_revision` en PostgreSQL (`ReclamacionModel.php`), visible tanto en el panel `?page=reclamaciones` como en `?page=perfil`.
