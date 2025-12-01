
======================================================================================================================

# Vector System — Sistema Integral de Encuestas de Calidad de Servicio

> **Documento:** README / Documentación Técnica (Backend + Frontend)  
> **Ámbito:** Proyecto “Vector System” (XAMPP / PHP / MySQL / HTML+JS)  
> **Objetivo:** Guía completa de arquitectura, instalación, operación, seguridad y calidad.

======================================================================================================================

##                                  Tabla de contenidos

1. [Resumen del proyecto](#resumen-del-proyecto)  
2. [Arquitectura y diseño](#arquitectura-y-diseño)  
   2.1. [Patrón y capas](#patrón-y-capas)  
   2.2. [Estructura de carpetas](#estructura-de-carpetas)  
   2.3. [Flujo de datos](#flujo-de-datos)  
3. [Base de datos](#base-de-datos)  
   3.1. [Esquema esencial](#esquema-esencial)  
   3.2. [Relaciones y reglas](#relaciones-y-reglas)  
   3.3. [Script de creación](#script-de-creación)  
4. [Back-end (API PHP)](#back-end-api-php)  
   4.1. [Conexión y helpers](#conexión-y-helpers)  
   4.2. [Autenticación y roles (RBAC)](#autenticación-y-roles-rbac)  
   4.3. [Endpoints principales](#endpoints-principales)  
5. [Front-end](#front-end)  
   5.1. [Páginas y funciones clave](#páginas-y-funciones-clave)  
   5.2. [Reportes y exportación](#reportes-y-exportación)  
6. [Despliegue y entorno](#despliegue-y-entorno)  
   6.1. [XAMPP (desarrollo)](#xampp-desarrollo)  
   6.2. [Producción (Apache shared/VPS)](#producción-apache-sharedvps)  
7. [Seguridad y cumplimiento](#seguridad-y-cumplimiento)  
8. [Pruebas y aseguramiento de calidad](#pruebas-y-aseguramiento-de-calidad)  
9. [Solución de problemas](#solución-de-problemas)  
10. [Mantenimiento, backup y versiones](#mantenimiento-backup-y-versiones)  
11. [Bitácora de cambios (changelog)](#bitácora-de-cambios-changelog)  
12. [Licencia y créditos](#licencia-y-créditos)

======================================================================================================================

## Resumen del proyecto

**Vector System** es una plataforma web para **crear, publicar y analizar encuestas** de calidad de servicio.  
Permite:  
- Administrar plantillas y encuestas.  
- Publicar encuestas con **token público** (no requiere registro del usuario final).  
- Recolectar respuestas (Likert, opción única/múltiple, texto con métricas 1–5 u 0–10).  
- Visualizar **KPIs**, generar **gráficas** y exportar **CSV / PDF**.  
- Operar con **roles** _admin_ y _gerente_.

**Tecnologías:** PHP 8+ (PDO), MySQL/MariaDB, HTML5, CSS, JavaScript (Chart.js + jsPDF), XAMPP. (Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12)

======================================================================================================================

##                                      Arquitectura y diseño

### Patrón y capas

- **MVC ligero** con separación clara:
  - **Modelo (M)**: acceso a datos con **PDO** y sentencias preparadas.
  - **Controladores (C)**: endpoints en `php/api/...` que reciben/retornan **JSON**.
  - **Vistas (V)**: HTML + JS en `html/` (dashboards) y `public/` (encuesta pública).
- **RBAC** minimal: `admin` y `gerente` (1 rol por usuario del sistema).
- **Token público** por encuesta para distribución abierta (Enlace/link).

### Estructura de carpetas

```
VectorSystem/
├─ html/                      # Vistas protegidas por sesión (admin/gerente)
│  ├─ dashboard_admin.html
│  ├─ dashboard_gerente.html
│  ├─ administrar_encuestas.html
│  ├─ reportes_totales.html
│  └─ (otras: nueva_encuesta.html, graficas.html, etc.)
├─ public/                    # Páginas de acceso público
│  ├─ encuesta.php            # Renderiza encuesta por token
│  └─ gracias.html
├─ css/                       # Estilos compartidos
│  ├─ dashboard.css
│  └─ login.css
├─ php/
│  ├─ app/
│  │  ├─ bootstrap.php        # Conexión PDO, helpers JSON, CORS opcional
│  │  └─ Auth.php             # Clase de autenticación (sesión + roles)
│  └─ api/
│     ├─ auth/                # login, whoami, logout
│     ├─ encuestas/           # listar, publicar, eliminar
│     ├─ reportes/            # totales (agregados para gráficas/export)
│     └─ public/              # responder (guardar respuestas públicas)
├─ Image/                     # Logo/Favicon
└─ index.html / login.html    # Acceso inicial
```
======================================================================================================================

###                                   Flujo de datos

1. **Login**: cliente envía `{usuario, contrasena}` → `/api/auth/login.php` → `$_SESSION[user]` (id, usuario, nombre, rol).  
2. **Dashboards**: vistas consultan `/api/dashboard/...` o `/api/encuestas/listar.php`.  
3. **Publicación**: `/api/encuestas/publicar.php` genera `token_publico` y cambia `estado`.  
4. **Respuesta pública**: `public/encuesta.php?t=TOKEN` → POST `/api/public/responder.php`.  
5. **Reportes**: `/api/reportes/totales.php` agrupa conteos/promedios por pregunta.

======================================================================================================================

##                                    Base de datos

### Esquema esencial

- **usuarios** (sistema) ←→ **roles** (1..N a N..1 vía **usuarios_roles**).  
- **plantillas** → **plantilla_preguntas** → (opcional) **plantilla_opciones**.  
- **encuestas** (usa 1 plantilla, `estado`, `token_publico`, vigencia `inicia_en`/`termina_en`).  
- **usuarios_finales** (no requieren registro, _upsert_ por **celular**).  
- **respuestas_encuesta** (cabecera) → **respuestas_detalle** (por pregunta).

> Borrado en cascada y **índices** en claves de consulta (rendimiento lectura/analítica).

### Relaciones y reglas

- `usuarios_roles` tiene **PK compuesta** `(id_usuario,id_rol)` y borra por cascada.  
- `encuestas.id_plantilla` es `SET NULL` al borrar plantilla.  
- `respuestas_*` borran en cascada al eliminar encuesta o usuario_final.  
- **Un rol por usuario del sistema**: en UI se fuerza reemplazo de rol previo.  
- Admin raíz (id=1) **no se puede eliminar ni degradar**.

### Script de creación

> Archivo: `vectorsystem.sql`

```sql

-- ===========================================================
-- 						         VECTORSYSTEM 
-- ===========================================================

DROP DATABASE IF EXISTS `vectorsystem`;
CREATE DATABASE `vectorsystem` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `vectorsystem`;

-- ==============
-- 1) USUARIOS
-- ==============
CREATE TABLE `usuarios` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`        VARCHAR(150)    NOT NULL,
  `usuario`       VARCHAR(60)     NOT NULL,
  `correo`        VARCHAR(190)    NULL,
  `contra`        VARCHAR(255)    NOT NULL,
  `recordar_token` VARCHAR(100)   NULL,
  `creado_el`     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_el` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usuarios_usuario` (`usuario`),
  UNIQUE KEY `uk_usuarios_correo`  (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `roles` (
  `id`        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`    VARCHAR(120)    NOT NULL,
  `slug`      VARCHAR(120)    NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `usuarios_roles` (
  `id_usuario` BIGINT UNSIGNED NOT NULL,
  `id_rol`     BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id_usuario`, `id_rol`),
  KEY `fk_ur_rol` (`id_rol`),
  CONSTRAINT `fk_ur_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ur_rol`     FOREIGN KEY (`id_rol`)     REFERENCES `roles`(`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Usuarios finales (clientes/encuestados)
CREATE TABLE `usuarios_finales` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`       VARCHAR(100)    NOT NULL,
  `apellido`     VARCHAR(120)    NOT NULL,
  `celular`      VARCHAR(20)     NOT NULL,
  `correo`       VARCHAR(190)    NULL,
  `creado_el`     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_el` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usuarios_finales_celular` (`celular`),
  UNIQUE KEY `uk_usuarios_finales_correo`  (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ====================
-- 2) PLANTILLAS
-- ====================
CREATE TABLE `plantillas` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`       VARCHAR(150)    NOT NULL,
  `descripcion`  TEXT NULL,
  `estado`       ENUM('activa','inactiva') NOT NULL DEFAULT 'activa',
  `creado_el`     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_el` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `plantilla_preguntas` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_plantilla` BIGINT UNSIGNED NOT NULL,
  `tipo`         ENUM('unica','multiple','likert','texto','numero') NOT NULL,
  `texto`        VARCHAR(500) NOT NULL,
  `obligatoria`  TINYINT(1) NOT NULL DEFAULT 0,
  `orden`        INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `fk_pp_plantilla` (`id_plantilla`),
  CONSTRAINT `fk_pp_plantilla` FOREIGN KEY (`id_plantilla`) REFERENCES `plantillas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `plantilla_opciones` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pregunta` BIGINT UNSIGNED NOT NULL,
  `texto`       VARCHAR(300) NOT NULL,
  `valor`       INT NULL,
  `orden`       INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `fk_po_pregunta` (`id_pregunta`),
  CONSTRAINT `fk_po_pregunta` FOREIGN KEY (`id_pregunta`) REFERENCES `plantilla_preguntas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ====================
-- 3) ENCUESTAS
-- ====================
CREATE TABLE `encuestas` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo`       VARCHAR(255) NOT NULL,
  `descripcion`  TEXT NULL,
  `estado`       ENUM('borrador','publicada','archivada') NOT NULL DEFAULT 'borrador',
  `inicia_en`    DATETIME NULL,
  `termina_en`   DATETIME NULL,
  `id_plantilla` BIGINT UNSIGNED NULL,
  `created_at`   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_enc_estado_fechas` (`estado`,`inicia_en`,`termina_en`),
  KEY `idx_enc_id_plantilla` (`id_plantilla`),
  CONSTRAINT `fk_encuestas_plantilla` FOREIGN KEY (`id_plantilla`) REFERENCES `plantillas`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ====================
-- 4) RESPUESTAS
-- ====================
CREATE TABLE `respuestas_encuesta` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_encuesta`     BIGINT UNSIGNED NOT NULL,
  `id_usuario_final` BIGINT UNSIGNED NULL,
  `canal`           ENUM('enlace','correo','qr','kiosco') NOT NULL DEFAULT 'enlace',
  `enviada_en`      DATETIME NULL,
  `creado_el`        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_el`   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_respuestas_encuesta_fecha` (`id_encuesta`,`enviada_en`),
  KEY `idx_respuestas_usuario_final` (`id_usuario_final`),
  CONSTRAINT `fk_renc_encuesta`      FOREIGN KEY (`id_encuesta`)      REFERENCES `encuestas`(`id`)        ON DELETE CASCADE,
  CONSTRAINT `fk_renc_usuario_final` FOREIGN KEY (`id_usuario_final`) REFERENCES `usuarios_finales`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `respuestas_detalle` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_respuesta`   BIGINT UNSIGNED NOT NULL,
  `id_pregunta`    BIGINT UNSIGNED NOT NULL,  -- referencia a plantilla_preguntas
  `id_opcion`      BIGINT UNSIGNED NULL,      -- referencia a plantilla_opciones
  `respuesta_texto`  LONGTEXT NULL,
  `respuesta_numero` DECIMAL(12,3) NULL,
  `respuesta_json`   LONGTEXT NULL,
  `creado_el`        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_el`   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_detalle_resp_preg` (`id_respuesta`,`id_pregunta`),
  KEY `idx_detalle_opcion`    (`id_opcion`),
  CONSTRAINT `fk_rdet_respuesta` FOREIGN KEY (`id_respuesta`) REFERENCES `respuestas_encuesta`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rdet_pregunta`  FOREIGN KEY (`id_pregunta`)  REFERENCES `plantilla_preguntas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rdet_opcion`    FOREIGN KEY (`id_opcion`)    REFERENCES `plantilla_opciones`(`id`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ====================
-- 5) SEMILLA BÁSICA
-- ====================
INSERT INTO `roles` (`nombre`,`slug`) VALUES
('Administrador','admin'),
('Gerente','gerente');

-- Contraseñas BCRYPT ya listas:
-- admin -> admin_123  (cost=12)
-- gerente -> gerente_123 (cost=10)
INSERT INTO `usuarios` (`nombre`,`usuario`,`correo`,`contra`)
VALUES
('Administrador','admin','admin@local','$2y$12$SqoO6INZJtCPRN5xAeTZ5uo2D6Ve2vPqEmi1retgompYBMgTvs8JC'),
('Gerente General','gerente','gerente@local','$2y$10$lyn4zHB2UT.qurwymAWdo.e86BuKP59JtDDtOvjcq7JqulHwRKU5y');

-- Mapear roles
INSERT INTO `usuarios_roles` (`id_usuario`,`id_rol`)
SELECT u.id, r.id FROM usuarios u JOIN roles r ON u.usuario='admin' AND r.slug='admin';
INSERT INTO `usuarios_roles` (`id_usuario`,`id_rol`)
SELECT u.id, r.id FROM usuarios u JOIN roles r ON u.usuario='gerente' AND r.slug='gerente';

INSERT INTO `plantillas` (`nombre`,`descripcion`) VALUES ('Satisfacción general','Plantilla de ejemplo');
INSERT INTO `plantilla_preguntas` (`id_plantilla`,`tipo`,`texto`,`obligatoria`,`orden`)
VALUES
((SELECT id FROM plantillas WHERE nombre='Satisfacción general'),'likert','Califica el servicio recibido',1,1),
((SELECT id FROM plantillas WHERE nombre='Satisfacción general'),'texto','Comentarios adicionales',0,2);
INSERT INTO `plantilla_opciones` (`id_pregunta`,`texto`,`valor`,`orden`)
SELECT p.id,'Muy malo',1,1 FROM plantilla_preguntas p WHERE p.texto='Califica el servicio recibido' LIMIT 1;
INSERT INTO `plantilla_opciones` (`id_pregunta`,`texto`,`valor`,`orden`)
SELECT p.id,'Malo',2,2 FROM plantilla_preguntas p WHERE p.texto='Califica el servicio recibido' LIMIT 1;
INSERT INTO `plantilla_opciones` (`id_pregunta`,`texto`,`valor`,`orden`)
SELECT p.id,'Regular',3,3 FROM plantilla_preguntas p WHERE p.texto='Califica el servicio recibido' LIMIT 1;
INSERT INTO `plantilla_opciones` (`id_pregunta`,`texto`,`valor`,`orden`)
SELECT p.id,'Bueno',4,4 FROM plantilla_preguntas p WHERE p.texto='Califica el servicio recibido' LIMIT 1;
INSERT INTO `plantilla_opciones` (`id_pregunta`,`texto`,`valor`,`orden`)
SELECT p.id,'Excelente',5,5 FROM plantilla_preguntas p WHERE p.texto='Califica el servicio recibido' LIMIT 1;


```

## En la carpeta base de datos podrás encontrar una captura de la estructura de la base de datos

======================================================================================================================

## Back-end (API PHP)

### Conexión y helpers

- `php/app/bootstrap.php`: inicia sesión, crea **PDO** (errores con excepciones), helpers:
  - `db()` → conexión.
  - `json_out($arr,$status)` → respuesta JSON estandarizada.
  - `make_token()` → `md5` único para `token_publico`.

### Autenticación y roles (RBAC)

- `php/app/Auth.php`:  
  - `login($user,$pass)` → valida `password_verify` (bcrypt).  
  - `requiereLogin()` → 401 si no hay sesión.  
  - `tieneRol('admin'|'gerente')` → autorización simple.  
  - `yo()` → usuario actual para `/auth/whoami`.

> **Política:** solo un rol por usuario; el primero admin (id=1) está **protegido**.

### Endpoints principales

- **Auth**
  - `POST /php/api/auth/login.php` → `{ok, usuario, redirect?}`  
  - `GET  /php/api/auth/whoami.php` → `{ok, usuario}`  
  - `POST /php/api/auth/logout.php` → `{ok}`

- **Encuestas**
  - `GET  /php/api/encuestas/listar.php` → listado con estado, vigencia, respuestas.  
  - `POST /php/api/encuestas/publicar.php` → `{id_encuesta}` genera `token_publico` y `estado='publicada'`.  
  - `POST /php/api/encuestas/eliminar.php` → elimina encuesta **y dependencias** (transacción).

- **Público (responder)**
  - `POST /php/api/public/responder.php` → guarda usuario_final (upsert por celular), cabecera y detalle por pregunta. Valida **obligatorias** y rangos (Likert 1–5, texto 1–5 o 0–10, etc.).

- **Reportes**
  - `GET /php/api/reportes/totales.php?id_encuesta?` → estadísticas agregadas para gráficas y exportación (distribuciones y promedios).

======================================================================================================================

## Front-end

### Páginas y funciones clave

- **`html/dashboard_admin.html`**  
  KPIs, accesos a módulos, últimas encuestas y usuarios finales.  
  IDs ocultos en la UI (se usan en `data-id`).

- **`html/dashboard_gerente.html`**  
  Encuestas vigentes/publicadas, accesos a reportería.

- **`html/administrar_encuestas.html`**  
  Lista encuestas, **publica** (genera enlace) y **elimina**; enlace copiable.  
  **ID oculto**; columna de ID no visible.

- **`public/encuesta.php`**  
  Renderiza encuesta por `?t=<token_publico>`, captura datos del usuario final y envía a `/api/public/responder.php`.

### Reportes y exportación

- **`html/reportes_totales.html`**  
  - Gráficas **Chart.js** con **chartjs-plugin-datalabels** (números visibles).  
  - Tarjetas KPI (total encuestas, total respuestas, preguntas, promedio global).  
  - Exportación **CSV** (navegador) y **PDF** (jsPDF con gráficos embebidos).  
  - Botones de filtros con **texto negro** (legible).

======================================================================================================================

## Despliegue y entorno

### XAMPP (desarrollo)

1. Clona/copiar carpeta `VectorSystem` en `C:\xampp\htdocs\VectorSystem`.  
2. Importa `vectorsystem.sql` en **phpMyAdmin**.  
3. Ajusta credenciales en `php/app/bootstrap.php` (si aplica).  
4. Activa `pdo_mysql` en `php.ini` si no está.  
5. Navega: `http://localhost/VectorSystem/index.html` → login.

### Producción (Apache shared/VPS)

- Sube `VectorSystem/` a `public_html/`.  
- Verifica rutas (si tu base pública no es `/VectorSystem`, ajusta `BASE` en las vistas JS).  
- Crea DB y ejecuta `vectorsystem.sql`.  
- Opcional: habilita CORS restringido si hay subdominios.

======================================================================================================================

## Seguridad y cumplimiento

- **Contraseñas con bcrypt** (`password_hash` / `password_verify`).  
- **PDO + Prepared Statements** (mitiga SQL injection).  
- **Validación espejo** (cliente y servidor) y respuestas HTTP 4xx/5xx claras.  
- **Protección admin raíz (id=1)**: no se elimina ni degrada.  
- **No exponer IDs** en UI (solo en atributos `data-id` / valores de `<option>`).  
- **CORS** opcional para dominios autorizados.

======================================================================================================================

## Pruebas y aseguramiento de calidad

- **Autenticación**: login válido/ inválido, roles y redirecciones.  
- **Encuestas**: crear, publicar (token), vigencia (inicia/termina), eliminar (transacción).  
- **Público**: obligatoriedad por tipo, rangos (Likert 1–5, 0–10).  
- **Reportes**: conteos por categoría, promedio, exportaciones CSV/PDF.  
- **UI**: IDs ocultos, botones legibles (negro en filtros), datos coherentes.

> Recomendado: pruebas de regresión tras cambios en esquema o endpoints.

======================================================================================================================

## Solución de problemas

- **“No se pudo enviar” en encuesta pública**:  
  - Verifica que `/php/api/public/responder.php` sea accesible (sin 404/403).  
  - Asegura ruta correcta (base `/VectorSystem` en fetch/JS).  
  - Activa `error_reporting` temporal para diagnosticar (`ini_set('display_errors',1)`).

- **`Base table or view not found`**:  
  - Importar SQL **completo** y revisar nombre de tabla (ej. `usuarios` vs `usuario`).

- **CORS** (si dominios distintos):  
  - Habilitar encabezados en `bootstrap.php` (orígenes permitidos).

- **IDs visibles**:  
  - Ocultar columnas (`.col-id{display:none}`) y usar `data-id`.

======================================================================================================================

## Mantenimiento, backup y versiones

- **Backup DB**: `mysqldump vectorsystem > backup_YYYYMMDD.sql`.  
- **Etiquetado**: usar tags semánticos (`v1.0.0`, `v1.1.0`…) al cerrar entregas.  
- **Changelog** (ver abajo) para trazar mejoras y correcciones.  
- **Monitoreo**: logs de Apache/PHP para errores 500/4xx.

======================================================================================================================


## Bitácora de cambios (changelog)

- **v1.3.0**
  - Reportes totales **compactos**, números **visibles** con `chartjs-plugin-datalabels`.
  - Botones **CSV/PDF/Actualizar** con texto **negro** (legible).
  - Ocultamiento consistente de IDs en UI.

- **v1.2.0**
  - Exportación **CSV** (Excel) y **PDF** (jsPDF con gráficos embebidos).
  - Métricas abiertas soportan 1–5 u 0–10.

- **v1.1.0**
  - Publicación por **token** (acceso público sin registro).
  - **Upsert** de usuario final por celular.
  - Eliminación de encuestas con **transacción** y borrado en cascada.

- **v1.0.0**
  - Autenticación con **bcrypt** + **RBAC** (admin/gerente, 1 rol por usuario).
  - Dashboards admin/gerente, administración de encuestas y reportería inicial.

======================================================================================================================


## Licencia y créditos

- © Vector System. Todos los derechos reservados.  
- Librerías: **Chart.js**, **chartjs-plugin-datalabels**, **jsPDF**.  
- Infraestructura de desarrollo sobre **XAMPP**.

======================================================================================================================

> Para dudas técnicas o mejoras, consulta `php/app/bootstrap.php` y los endpoints en `php/api/`.  
> Para documentación de usuario/operación, ver las pantallas en `html/`.
> Cualquie duda que puedas llegar a tener sobre 
