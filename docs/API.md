# API de Aula — v1

Base: `/api/v1`. Todas las respuestas son JSON (salvo descargas de archivos y CSV).

## Convenciones

**Autenticación.** `POST /auth/login` devuelve un token. Envíalo en cada petición:
`Authorization: Bearer <token>`. Los tokens expiran a los `SANCTUM_TOKEN_EXPIRATION` minutos (720 por defecto), se revocan al cerrar sesión, cambiar o restablecer la contraseña y al desactivar la cuenta.

**Formato.** Las operaciones de escritura devuelven `{ "message": "...", "data": { ... } }`; una consulta de un recurso, `{ "data": { ... } }` y una lista como `{ "data": [ ... ], "links": {...}, "meta": {...} }` (paginada con `?page=` y `?per_page=`, máximo 100). Las respuestas que solo confirman una operación llevan `{ "message": "...", "data"?: {...} }` (p. ej. `data.imported`, `data.renewed`). Las fechas salen como `YYYY-MM-DD`; los importes, en centavos (`*_cents`).

**Códigos.**

| Código | Significado |
| --- | --- |
| 200 | Correcto (también al crear: la respuesta incluye `message` y el recurso en `data`) |
| 401 | Falta el token o no es válido |
| 403 | Sin permiso, o cuenta desactivada |
| 404 | No existe |
| 422 | Validación: `{ "message": "...", "errors": { "campo": ["..."] } }` |
| 429 | Demasiadas peticiones (login y recuperación: 5 por minuto; resto: 120 por minuto) |

**Roles.** `admin` (todo), `secretaria` (alumnos, matrículas, caja, documentos, asistencia y notas), `docente` (sus secciones y cursos), `apoderado` (sus alumnos). Cada columna "Rol" indica el mínimo requerido.

**Archivos.** Las subidas usan `multipart/form-data`. Las descargas requieren el mismo token: pide el archivo con `fetch` y la cabecera `Authorization`, no con un enlace directo.

**CORS.** Solo se permiten los orígenes de `FRONTEND_URL` (separados por coma).

## Autenticación

| Método y ruta | Rol | Descripción |
| --- | --- | --- |
| `GET /school` | público | Nombre, color y logo (para la pantalla de ingreso) |
| `GET /school/logo` | público | Archivo del logo |
| `POST /auth/login` | público | `email`, `password`, `device_name?` → `{ message, data: { token, token_type, user } }` |
| `POST /auth/forgot-password` | público | `email`. Responde igual exista o no la cuenta (202) |
| `POST /auth/reset-password` | público | `token`, `email`, `password`, `password_confirmation` |
| `GET /auth/me` | cualquiera | Usuario actual |
| `POST /auth/logout` | cualquiera | Revoca el token actual |
| `PUT /auth/password` | cualquiera | `current_password`, `password`, `password_confirmation`; revoca los demás tokens |

## Administración y secretaría

| Método y ruta | Descripción |
| --- | --- |
| `GET /dashboard` | Contadores, ocupación de secciones y matrículas recientes |
| `GET /students`, `GET /students/{id}` | Lista (`q`, `active`) y ficha |
| `POST /students`, `PUT /students/{id}` | Alta y edición |
| `GET /enrollments` | Lista (`q`, `year`, `status`) |
| `POST /enrollments` | `student_id`, `classroom_id`, `enrolled_on?`, `notes?` |
| `GET /enrollments/{id}` | Constancia, con `missing_documents` |
| `PATCH /enrollments/{id}/status` | `status` = `active` \| `cancelled`, `reason` si se anula |
| `GET /enrollments/export` | CSV con los mismos filtros |
| `GET /enrollments/{id}/transfer-options` | Secciones a las que se puede trasladar |
| `POST /enrollments/{id}/transfer` | `classroom_id`, `reason` |
| `GET /billing`, `GET /billing/{enrollment}` | Estados de cuenta |
| `POST /charges` | Genera cuotas: `enrollment_id`, `concept`, `amount`, `due_on`, `installments` |
| `POST /charges/{id}/payments` | `amount`, `paid_on`, `method`, `request_id` (uuid, idempotente), `reference?` |
| `PATCH /charges/{id}/cancel`, `PATCH /payments/{id}/void` | `reason` |
| `GET /billing-report`, `GET /billing-report/export` | Reporte y CSV (`from`, `to`, `method`, `type`) |
| `PATCH /documents/{id}` | Revisión: `status`, `review_note` |

## Solo administración

| Método y ruta | Descripción |
| --- | --- |
| `GET/POST /years`, `GET/PUT /years/{id}` | Años escolares (crear genera 4 bimestres) |
| `GET /years/{id}/terms` | Bimestres |
| `PUT /terms/{id}/dates`, `PUT /terms/{id}/status` | Fechas y estado (`open`, `closed`, `published`) |
| `PUT /years/{id}/requirements` | Documentos obligatorios por nivel |
| `GET /promotions/preview`, `POST /promotions` | Renovación masiva al siguiente grado |
| `GET /students-import/template`, `POST /students-import` | Plantilla y carga CSV (`file`) |
| `POST /cash-closing`, `PATCH /cash-closing/{id}/reopen` | Cierre y reapertura de caja |
| `GET/POST /classrooms`, `GET/PUT /classrooms/{id}` | Secciones |
| `GET/POST /courses`, `GET/PUT /courses/{id}` | Cursos |
| `GET/POST /teachers`, `GET/PUT /teachers/{id}` | Docentes |
| `GET/POST /users`, `GET/PUT /users/{id}`, `PUT /users/{id}/students` | Cuentas y vínculo de alumnos de un apoderado |
| `POST /lessons`, `DELETE /lessons/{id}` | Horarios |
| `GET /audit` | Auditoría (`type`) |
| `GET /settings`, `POST /settings` | Identidad del colegio (con `logo` en multipart) |

## Docentes, secretaría y administración

| Método y ruta | Descripción |
| --- | --- |
| `GET /lessons` | Horarios (un docente solo ve los suyos) |
| `GET /attendance`, `POST /attendance` | Lista del día por sección y registro de asistencia |
| `GET /grades`, `POST /grades` | Registro de notas por sección, curso y bimestre |

## Cualquier usuario autorizado sobre el alumno

| Método y ruta | Descripción |
| --- | --- |
| `GET/POST /students/{id}/documents` | Lista y subida (`kind`, `file`) |
| `GET /documents/{id}/download` | Descarga privada |
| `GET /payments/{id}/receipt` | Recibo |
| `GET /enrollments/{id}/report-card` | Libreta (las familias solo ven bimestres publicados) |

## Portal de apoderados

| Método y ruta | Descripción |
| --- | --- |
| `GET /portal/students` | Alumnos vinculados |
| `GET /portal/students/{id}` | Matrículas, horarios, pagos, notas y asistencia |
