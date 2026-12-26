# Bitácora Técnica y Cambios de Arquitectura — HallApp

**Fecha de actualización:** 26/12/2026  
**Versión actual:** `v2.0.0` (Sprint 3 completo)  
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
| **RF-08** | Consultar y gestionar reclamaciones | Bandeja privada `?page=perfil#bandeja` + trigger `trg_reclamacion_aprobada` | Cumple |
| **RF-09** | Generar descripción sugerida con IA | `?action=sugerir_ia` (`gemini-3.5-flash-lite`) | Cumple |
| **RF-10** | Sugerir categoría con IA | Validación contra catálogo activo `categorias` | Cumple |
| **RF-11** | Revisar y confirmar sugerencias de IA | Campos editables antes de guardar + tabla `sugerencias_ia` | Cumple |
| **RNF-02 / 03** | Seguridad y privacidad | Contraseñas con `password_hash`, credenciales en `.gitignore` | Cumple |
| **RNF-08** | Validación de imágenes | Solo `JPG`, `PNG`, `WEBP` hasta `10 MB` (compresión Canvas en cliente + PHP/SQL) | Cumple |
| **RNF-09** | Resiliencia de IA | Fallback automático local si falla la API externa | Cumple |

---

## 5. Avances Sprint 3 (Camino a v2.0)
* **Paso 1 — Reclamaciones completas y trazabilidad (`21/12/2026`):**
  * Autocompletado de nombre y contacto en `?page=detalle` cuando el usuario tiene sesión iniciada.
  * Protección de `?action=gestionar_reclamacion` exigiendo sesión iniciada (`HTTP 401` si no hay sesión).
  * Registro de `revisado_por_id` y `observacion_revision` en PostgreSQL (`ReclamacionModel.php`), visible tanto en el panel `?page=reclamaciones` como en `?page=perfil`.
* **Paso 2 — Auditoría completa de IA y análisis multimodal (`22/12/2026`):**
  * `ApiController::registrarSugerenciaIA` retorna el UUID (`sugerenciaId`) para asociarlo al formulario en `crear.php`.
  * Al guardar una publicación que usó asistencia IA, `vincularSugerenciaIA` actualiza `sugerencias_ia` con `publicacion_id` y `aceptada_por_usuario = TRUE` (`RF-11`).
  * `consultarGemini` soporta entrada multimodal (`inlineData` base64 en `JPG/PNG/WEBP` hasta `4 MB`) para analizar también la foto adjunta si el usuario la selecciona antes de pedir sugerencia.
* **Mejora visual y funcional del Perfil de Usuario (`22/12/2026`):**
  * Rediseño completo de `app/Views/auth/perfil.php` con banner de identidad, avatar con iniciales, 4 tarjetas de métricas personales (reportados, activas, recuperados, reclamaciones) y tarjetas con miniatura de imagen.
  * Edición en línea de nombre y teléfono (`UsuarioModel::actualizarPerfil` + `AuthController::perfil`) sincronizada con PostgreSQL y la sesión activa.
* **Regla de visibilidad en Explorar (`22/12/2026`):**
  * `PublicacionModel::listar()` ahora filtra exclusivamente publicaciones con `estado = 'activa'`, ocultando automáticamente de **Explorar** los objetos ya reclamados o cerrados (que siguen visibles en el historial del perfil y en el panel de reclamaciones).
* **Bandeja privada tipo chat en Perfil (`22/12/2026`):**
  * Se retiró el listado público de reclamaciones de la barra superior (`RNF-03 Privacidad`).
  * Ahora cada usuario ve únicamente en su perfil (`?page=perfil#bandeja`) los mensajes recibidos sobre sus publicaciones y los mensajes que envió, en formato burbuja tipo chat con contador de notificaciones en el navbar.
  * Solo el dueño de la publicación (o `responsable_revision`) puede responder, aprobar o rechazar una reclamación (`ReclamacionModel::puedeGestionar`).
* **Validación y normalización de nombres en Registro, Perfil y PostgreSQL (`22/12/2026`):**
  * `UsuarioModel::normalizarYValidarNombre` exige solo letras y espacios, mínimo nombre y apellido (cada palabra de 2+ letras) y formatea automáticamente a *Title Case* (ej. `Steven Ruiz`, `Maik Cardenas`).
  * Se añadió el constraint `chk_usuarios_nombre_logico` en `database/hallapp_neon_postgres.sql` y se mejoró el diseño de los botones de usuario y `+ Reportar objeto` en `header.php`.
* **Ubicación nacional en Colombia (`ciudad`, `barrio`, `ubicacion`) (`22/12/2026`):**
  * Añadidas columnas `ciudad` (`VARCHAR(80)`) y `barrio` (`VARCHAR(100)`) en `publicaciones` (`hallapp_neon_postgres.sql`), índice `idx_publicaciones_ciudad` y actualización de `vw_publicaciones_detalle`.
  * Formulario `crear.php` actualizado con selector/datalist de ciudades de Colombia, barrio/sector y lugar específico, integrados en la búsqueda de Explorar, detalle y contexto de Gemini IA.
* **Bloqueo de auto-reclamación (`22/12/2026`):**
  * El dueño de una publicación ya no ve el formulario de reclamación en `?page=detalle` (ve un acceso directo a su Bandeja).
  * Validación en `ApiController::crear_reclamacion` (`HTTP 400`) y trigger `trg_evitar_autoreclamacion` en PostgreSQL (`hallapp_neon_postgres.sql`).
  * Visibilidad del perfil público del publicador (avatar de iniciales + nombre en tarjetas de Explorar y en `?page=detalle`, protegiendo correo/teléfono por `RNF-03`).
  * Autenticación obligatoria para reclamar o escribir al publicador (`detalle.php` muestra acceso a login/registro a visitantes y `ApiController::crear_reclamacion` exige sesión `HTTP 401`).
  * Auto-guardado de borrador en `localStorage` en formularios de publicación (`crear.php`) y reclamación (`detalle.php`) para evitar pérdida de datos al recargar la página, más botón *Limpiar borrador* y compresión automática de imágenes hasta `10 MB`.

* **Paso 4 — Gestión completa de publicaciones propias (`25/12/2026`):**
  * Nueva vista dedicada `?page=editar&id=...` (`app/Views/publicaciones/editar.php`) con edición de título, tipo, categoría, ciudad/barrio/lugar, descripción y reemplazo opcional de imagen (compresión Canvas hasta 10 MB).
  * Nuevos endpoints en `ApiController` (`editar_publicacion`, `cerrar_publicacion`, `eliminar_publicacion`) protegidos por sesión y propiedad (`usuario_id = :uid` en `PublicacionModel`).
  * Botones de **Editar**, **Marcar como resuelta / cerrar** y **Eliminar** con confirmación SweetAlert2 en `detalle.php` y acceso directo de edición en `perfil.php`.
* **Paso 5 — Filtro por Ciudad en Explorar, tiempo relativo y Compartir (`25/12/2026`):**
  * `PublicacionModel::listarCiudadesActivas()` y filtro por `ciudad` en `ApiController` (`?action=listar&ciudad=...`).
  * Selector dinámico **"Todas las ciudades"** en `home/index.php` y función `tiempoRelativo()` en tarjetas (*"Hace X min"*, *"Ayer"*, etc.).
  * Botón **"🔗 Compartir enlace"** en `detalle.php` usando Web Share API o portapapeles con notificación `SweetAlert2`.
* **Paso 6 — Hilo de chat multi-mensaje y confirmaciones (`25/12/2026`):**
  * Nueva tabla `mensajes_reclamacion` en Neon PostgreSQL (`hallapp_neon_postgres.sql`) para almacenar conversaciones completas entre dueño y solicitante.
  * Nuevo endpoint `?action=enviar_mensaje_chat` (`ApiController`) con validación de participantes (`ReclamacionModel::puedeParticiparEnChat`).
  * Burbujas bidireccionales en **Bandeja privada** y **Mensajes que envié** (`perfil.php`), más alerta de confirmación `SweetAlert2` antes de aprobar o rechazar entregas.
* **Paso 7 — Cambio de contraseña en Perfil (`25/12/2026`):**
  * Nuevo método `UsuarioModel::cambiarPassword()` verificando contraseña actual con `password_verify()` y actualizando `password_hash()` en PostgreSQL.
  * Panel desplegable **"🔒 Contraseña"** en `perfil.php` y manejo seguro en `AuthController::perfil()`.
* **Paso 8 — Cierre Sprint 3: Responsive móvil, Limpiar filtros y Anti-XSS (`26/12/2026`):**
  * Menú hamburguesa móvil (`☰`) en `header.php` y `styles.css` (`<= 900px`) + scroll suave.
  * Botón **"Limpiar filtros"** cuando no hay resultados en **Explorar** (`home/index.php`).
  * Función `esc()` para escapar HTML en tarjetas renderizadas dinámicamente (`RNF-02 Seguridad`).
  * Actualización completa de `README.md` a **`v2.0.0`** (incluyendo las 8 tablas con `mensajes_reclamacion` y `editar.php`).
  * Ajuste completo *responsive* móvil (`<= 640px` en `styles.css`): eliminación de desbordamiento horizontal, `flex-wrap` en `.nav-actions` de formularios (evitando recorte de botones como *Cancelar*), mayor espaciado entre secciones/campos, ajuste de navbar (`30px` logo + botones compactos), tarjetas de perfil apilables e inputs de archivo/chat adaptables.
