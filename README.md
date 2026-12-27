# Aula — Gestión escolar

API REST multiinstitución (`/api/v1`) con Laravel 13, PHP 8.3+ y PostgreSQL 15 o superior. El panel central usa `/api/platform/v1`; la interfaz Nuxt vive en un repositorio independiente. El contrato ejecutable de todos los endpoints está en [docs/openapi.json](docs/openapi.json).

## Ejecutar en este equipo

```powershell
php artisan migrate
php artisan school:check
php artisan serve --host=127.0.0.1 --port=8000
```

La conexión local está en `.env`. La API responde en http://127.0.0.1:8000/api/v1 (comprobación de disponibilidad en `/up`). Las cuentas de demostración, exclusivas de desarrollo, ingresan con `POST /api/v1/auth/login` y son:

| Rol | Correo | Contraseña de demostración |
| --- | --- | --- |
| Administrador | admin@aula.local | Aula2026!Demo |
| Apoderado | familia@aula.local | Familia2026!Demo |
| Docente | docente@aula.local | Docente2026!Demo |

Los seeders no reemplazan contraseñas ni cuentas existentes. La demostración se crea en el año escolar en curso. Cambia tu contraseña con `PUT /api/v1/auth/password`. Los alumnos iniciales son ficticios y sus documentos comienzan con `DEMO`.

## Funcionalidades

- Autenticación con tokens (Laravel Sanctum): inicio y cierre de sesión, cambio y recuperación de contraseña, expiración, límite de intentos, revisión/revocación de sesiones y verificación TOTP en dos pasos con códigos de recuperación de un solo uso.
- Usuarios: creación, edición, cambio de rol, desactivación/reactivación y vinculación de apoderados o docentes. No se puede desactivar la propia cuenta ni quitar el último administrador activo.
- Alumnos: documento único, datos personales y del apoderado, búsqueda, edición e inactivación.
- Años escolares, niveles inicial/primaria/secundaria, secciones, vacantes y catálogo de cursos.
- Matrícula única por alumno/año y fecha efectiva de ingreso; anulación, reactivación, constancia, exportación CSV y renovación masiva al siguiente grado.
- Traslado entre secciones del mismo año, nivel y grado, con control de capacidad e historial efectivo por fecha.
- Cuotas mensuales, pagos parciales, saldos, vencimientos, recibos, reportes, exportaciones y cierre/reapertura diaria de caja.
- Documentos privados con requisitos por año/nivel y política de matrícula provisional o bloqueada.
- Importación transaccional de alumnos desde una plantilla CSV.
- Docentes y horarios, con detección de cruces de aula o profesor.
- Asistencia diaria e histórica con correcciones justificadas y pertenencia reconstruida según ingreso y traslados.
- Calificaciones AD/A/B/C, apertura/cierre/publicación de bimestres y libretas que muestran a las familias solo períodos publicados.
- Portal de apoderados limitado a alumnos vinculados: notas, asistencia, horarios, pagos y documentos.
- Auditoría de cambios con actor, valores anteriores/nuevos y ocultación de contraseñas.
- Identidad del colegio: nombre, contacto, logo y color.
- Aislamiento multiinstitución por colegio, resolución por cabecera/subdominio y administración central para aprovisionar, suspender y reactivar instituciones.
- Roles y permisos configurables por colegio, sin depender de nombres de rol fijos.
- Admisión completa: postulante, expediente, evaluación, estados y conversión transaccional a estudiante/matrícula.
- Evaluación por competencias y criterios, consolidación automática y bloqueo de períodos cerrados/publicados.
- Becas/descuentos, convenios de pago, ajustes y mora idempotente, integrados al estado de cuenta.
- Comunicados segmentados, borradores, programación, publicación, lectura y trazabilidad de entregas.
- PDFs privados para recibos, estados de cuenta, constancias y libretas.
- Respaldos PostgreSQL y adjuntos con checksums; restauración comprobada en una base nueva.

## Permisos

| Rol | Acceso |
| --- | --- |
| Administrador | Todos los módulos, usuarios, configuración, auditoría, docentes y edición de horarios. |
| Secretaría | Alumnos, matrículas, traslados, pagos, documentos, asistencia, notas y consulta de horarios. |
| Docente | Consulta de su horario, notas de los cursos/secciones asignados y asistencia de esas secciones. |
| Apoderado | Solo portal y documentos/recibos/libretas de los alumnos vinculados. |

La tabla describe los perfiles base. Cada ruta exige su propio permiso (`students.view`, `billing.manage`, `academic.manage`, etc.), por lo que un rol personalizado accede exactamente a los módulos que se le asignen. Definir y asignar roles requiere `settings.manage`, y quien gestiona usuarios no puede crear ni editar cuentas con más permisos que los propios.

Para habilitar un docente: registra su ficha en **Docentes**, asigna sus clases en **Horarios** y crea una cuenta con rol **Docente** vinculada a esa ficha. Cada ficha admite una cuenta. Retirar la clase revoca el acceso a ese curso/sección; inactivar la ficha bloquea el acceso docente. La asistencia es diaria por sección, compartida entre sus docentes. Las libretas completas quedan para administración y familias; el docente consulta las notas de sus cursos.

Al desactivar un usuario se rechaza el inicio de sesión y se revocan sus tokens y se rechazan sus siguientes peticiones. Los roles se verifican en el servidor. Cambiar un apoderado a otro rol elimina sus vínculos familiares; al volver a apoderado deben asignarse de nuevo. Restablecer o cambiar la contraseña revoca los demás tokens de la cuenta.

## Recuperación de contraseña

El cliente llama a `POST /api/v1/auth/forgot-password`. El correo contiene un enlace a `FRONTEND_URL/restablecer-contrasena?token=...&email=...`; la pantalla del frontend envía el token y la nueva contraseña a `POST /api/v1/auth/reset-password`. El enlace es de un solo uso y vence en 60 minutos. La respuesta no revela si el correo existe. Las cuentas desactivadas no pueden restablecer la contraseña.

En desarrollo, `MAIL_MAILER=log` escribe el mensaje y su enlace en `storage/logs/laravel.log`; no envía correo real. Usa el enlace local que aparece allí para probar el flujo. No compartas esos logs. `FRONTEND_URL` debe ser el origen de tu aplicación cliente porque los enlaces y CORS usan ese valor.

El envío real queda para cuando se configure el proveedor SMTP. La plantilla está en `deploy/production.env.example`.

## Seguridad de la cuenta

Cada usuario puede revisar y cerrar sus sesiones desde su perfil. Activar la verificación en dos pasos genera una clave TOTP compatible con aplicaciones de autenticación; la cuenta no queda protegida hasta confirmar un código válido. Al activarla se entregan ocho códigos de recuperación que se muestran una sola vez, se guardan únicamente como hashes y se consumen individualmente.

Las cuentas de **Aula Central** usan el mismo segundo factor y pueden configurarlo desde el botón de seguridad del panel. Esto protege el acceso que aprovisiona o suspende instituciones; no se comparte el secreto entre una cuenta central y las cuentas de cada colegio.

Activar o desactivar la verificación, cambiar la contraseña o solicitar el cierre global revoca las demás sesiones. Para desactivar 2FA se exige la contraseña actual y un código temporal o de recuperación. Los secretos TOTP se cifran con `APP_KEY`: respalda esa clave de forma independiente, porque perderla impide validar los secretos existentes.

## Instalar en otro equipo

Requiere PHP 8.3+ con PDO PostgreSQL (`pdo_pgsql`) y SQLite (pruebas), mbstring, OpenSSL, XML, ctype, curl, fileinfo, DOM y tokenizer; Composer; PostgreSQL 15 o superior, con las extensiones estándar `citext` y `unaccent` (las activan las migraciones). Para respaldos, también los ejecutables `psql` y `pg_dump` en PATH.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Configura la base en `.env` y después:

```powershell
php scripts/create-database.php
php artisan migrate --seed
php artisan school:check
php artisan serve
```

El seeder principal incluye la demostración de los módulos adicionales. En una instalación local existente, `php artisan db:seed --class=ExpansionSeeder` agrega las cuentas de familia/docente si faltan. Los seeders están bloqueados en producción. No ejecutes `migrate:fresh` sobre información que quieras conservar.

## Validación

```powershell
php artisan test
php artisan openapi:generate --check
php scripts/check-database.php
php artisan school:check
```

PHPUnit usa SQLite en memoria por defecto; la CI las ejecuta sobre PostgreSQL, y en local puedes hacer lo mismo definiendo `DB_CONNECTION=pgsql` y las variables `DB_*` de una base **exclusiva para pruebas**, porque se vacía. Algunas comprobaciones solo se ejecutan con PostgreSQL. La suite y cubre flujos escolares, multitenencia, plataforma, permisos dinámicos, admisión, competencias, finanzas avanzadas, comunicaciones, PDFs y el contrato OpenAPI, además de autenticación, docentes, asistencia, documentos, caja, promoción, importación y respaldos. `check-database.php` prueba matrícula, rechazo de duplicados, anulación y reactivación en la base local dentro de una transacción que revierte los datos temporales; puede dejar saltos en los identificadores.

Con la API servida en el puerto 8000 puedes probarla con cualquier cliente HTTP (cabecera `Authorization: Bearer <token>`). No hay recorrido de navegador porque no hay interfaz en este proyecto.

## Pasar datos desde la instalación anterior en MySQL

1. Actualiza las variables `DB_*` de `.env` para PostgreSQL y completa las `LEGACY_DB_*` con los datos de MySQL (ver `.env.example`). Conserva la misma `APP_KEY`: cifra los secretos de dos pasos.
2. `php scripts/create-database.php` y `php artisan migrate` (sin `--seed`).
3. `php artisan school:copy-from-mysql`. Copia en una sola transacción, compara cantidades y no modifica MySQL. Necesita `pdo_mysql` solo para este paso.

Los documentos adjuntos viven en `storage/app/private` y no se mueven. Los respaldos generados con la versión MySQL no se restauran con `school:restore`.

## Respaldos y restauración

```powershell
php artisan school:backup
php artisan school:restore storage/app/backups/NOMBRE_DEL_RESPALDO --database=aula_restaurada
```

El respaldo contiene el SQL, un inventario `manifest.json` con cantidades por tabla y checksums SHA-256, y los documentos/logos referenciados por la base. Se guarda fuera de `public/`, en `storage/app/backups`. No incluye `.env`, `APP_KEY`, logs, capturas QA ni archivos huérfanos. Cuando `BACKUP_ENCRYPTION_KEY` está configurada, el SQL y cada adjunto se cifran y autentican por bloques con AES-256-GCM; en producción la clave es obligatoria. Genera una clave con `php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"`, consérvala fuera del servidor y no la reemplaces mientras existan respaldos que dependan de ella.

En producción el comando exige mantenimiento. Detén también trabajos externos que escriban datos durante la copia; `pg_dump` toma una instantánea consistente de la base, mientras el mantenimiento permite coordinar los adjuntos y el inventario:

```sh
php artisan down
php artisan school:backup
php artisan up
```

Revisa el resultado antes de considerar válida la copia. Un directorio sin `manifest.json` está incompleto. Los respaldos cifrados necesitan la misma `BACKUP_ENCRYPTION_KEY` para verificarse y restaurarse; perderla hace irrecuperables los datos. Programa este procedimiento y la copia externa con el programador del servidor; la frecuencia y retención se decidirán al contratar alojamiento. Si `psql` o `pg_dump` no están en PATH, configura `PSQL_BINARY` y `PG_DUMP_BINARY` con sus rutas completas.

La restauración solo acepta una base que **no exista**, distinta de la activa, y necesita permiso `CREATE DATABASE`. Valida checksums, importa el SQL y compara las cantidades de registros. Los adjuntos se copian a un directorio nuevo bajo `storage/app/restores`. La base y los archivos que usa la aplicación se conservan. Si la importación falla, puede quedar una base destino parcial; no la uses como restauración válida.

Restaura únicamente respaldos propios de confianza: un dump SQL es código ejecutable para la base. Para pasar a una copia restaurada, detén la aplicación, conserva la configuración anterior, apunta `DB_DATABASE` a la base verificada y copia sus adjuntos al almacenamiento privado de una instalación separada. Recupera también la clave original si corresponde, ejecuta `php artisan optimize:clear`, `php artisan migrate` y `php artisan school:check`, verifica documentos y acceso y recién entonces habilita esa instalación. No se cambia automáticamente la base activa.

## Publicación posterior

La aplicación está preparada para un servidor PHP/PostgreSQL; dominio, alojamiento y envío de correo real se configuran después.

1. Usar `deploy/production.env.example` como referencia, crear una base vacía y una cuenta PostgreSQL propia sin superusuario, dueña de la base, completar SMTP, `FRONTEND_URL` (origen HTTPS del frontend, usado por CORS y por los correos) y configurar HTTPS.
2. Instalar dependencias con `composer install --no-dev --optimize-autoloader` y generar una clave con `php artisan key:generate` solo para una instalación nueva.
3. Ejecutar `php artisan migrate --force` sin datos demo y crear el primer administrador con `php artisan school:admin admin@tu-colegio.example "Administrador"`. La contraseña se pide oculta.
4. Configurar el servidor con raíz en `public/`; `deploy/nginx.conf.example` es una plantilla que requiere adaptar dominio, certificado, rutas y socket PHP-FPM. Dar escritura al proceso web únicamente donde la aplicación lo necesita: `storage/` y `bootstrap/cache/`. Ajustar PHP `upload_max_filesize` a 5M o más y `post_max_size` a 8M o más.
5. Ejecutar `php artisan config:cache`, `php artisan route:cache` y `php artisan school:check --production`.
6. Mantener los workers de cola con Supervisor usando `deploy/supervisor.conf.example`. Reiniciarlos después de cada despliegue con `php artisan queue:restart`.
7. Ejecutar el scheduler cada minuto (`* * * * * cd /var/www/aula && php artisan schedule:run >> /dev/null 2>&1`). Este proceso publica comunicados programados; si no está activo, permanecerán pendientes.
8. Probar acceso, recuperación por correo, subida/descarga privada y una restauración antes de habilitar uso real. Configurar respaldos externos; usar `/up` para liveness y `/api/health/ready` para comprobar base, caché, almacenamiento y cola. Cada respuesta incluye `X-Request-ID`, que también se adjunta al contexto de logs JSON para correlacionar incidentes.

`school:check --production` valida configuración, no certifica entrega de correo ni el certificado HTTPS. No publicar `.env`, copias SQL ni `storage/`. Los recibos son constancias internas: no hay integración tributaria ni cobros mediante una pasarela de pago.

## Estructura y decisiones

Misma organización que la API del CRM: cada capa tiene su carpeta `v1` y un subdirectorio por módulo (Authentication, Student, Enrollment, Billing, Academic, Teaching, Document, Portal, Admin...).

- `app/Http/Controllers/API/v1/<Módulo>`: delgados. Reciben un request validado y lo delegan: `(new CreateStudentAction(new Student))->execute(CreateStudentDto::fromRequest($request))`. Los de recurso autorizan con su Policy (`HasMiddleware` + `Controller::authorizeResource`). `Helpers/ApiResponse` construye las respuestas de mensaje.
- `app/Http/Requests/API/v1/<Módulo>`: reglas de validación. La autorización la deciden las rutas (`can:staff`, `can:admin`...) y las Policies, no el request.
- `app/DTOs/v1/<Módulo>`: objetos con los datos ya validados. Un DTO de alta y otro de edición por entidad (`CreateStudentDto`, `UpdateStudentDto`), con `fromRequest(<Request concreto>)`.
- `app/Actions/v1/<Módulo>`: un caso de uso por clase. Reciben el modelo en el constructor, `execute(Dto)` encadena los pasos y devuelve el `JsonResponse` (`ApiResponse` + Resource + mensaje de `lang/es/custom.php`). Las que se usan fuera de HTTP (seeders, scripts, pruebas) exponen además `getElement()` o `getPayment()`.
- `app/Http/Resources/v1`: una clase explícita por recurso, con `whenLoaded` y `whenCounted` para las relaciones.
- `app/Policies/v1`, `app/Providers/AuthorizationServiceProvider.php`: una Policy por recurso (registradas en el proveedor) y gates de rol (`admin`, `staff`, `academic`, `family`).
- `app/Services`: lógica compartida y de consulta que no es un caso de uso (`EnrollmentTimeline`, `DocumentCompliance`, `ClassroomCapacity`, `CashClosingService`, `GradeSheet`, `PromotionRules`, `StudentCsvParser`, `SchoolBackup`...).
- `app/Support`, `app/Exports`: utilidades sin dominio (`Csv` seguro ante fórmulas, `Money`) y plantillas de exportación.
- `app/Models`: relaciones y atributos calculados.
- `routes/api.php` carga `routes/v1/api.php` (públicas y de cualquier usuario autenticado) y `routes/v1/admin.php` (administración y secretaría).
- `app/Console/Commands`: comprobación, respaldo, restauración, publicación de comunicados, contrato OpenAPI y creación de administradores escolares/centrales.
- `database/migrations`, `database/seeders`: esquema y demostración local.
- `tests`, `scripts`: pruebas automatizadas y comprobaciones locales.
- `deploy`: plantillas para configurar la publicación posteriormente.

La matrícula bloquea alumno, aula y año dentro de una transacción y usa una restricción única por alumno/año. Las anulaciones conservan historial y liberan vacantes. Las constancias reflejan datos actuales, no una copia histórica inmutable. La auditoría es interna a la aplicación; no es un registro externo inmutable. Los PDFs se generan en el servidor y se descargan siempre tras autorización.

## Control de versiones

Este repositorio contiene solo el backend. El frontend vive en su propio repositorio, separado, y consume esta API. `.gitignore` excluye credenciales, dependencias, archivos privados, respaldos, logs y artefactos de pruebas; `composer.lock` conserva las versiones PHP instaladas.
