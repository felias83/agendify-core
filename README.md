# Agendify-core

API REST backend desarrollada con **Laravel** y **Laravel Sail** para la gestión de citas, servicios, proveedores y disponibilidad horaria, con autenticación vía **Laravel Sanctum** y documentación interactiva OpenAPI con **Scramble**.

## Stack principal

- **Framework:** Laravel (PHP)
- **Entorno local:** Laravel Sail (Docker)
- **Autenticación y roles:** Laravel Sanctum (`client`, `provider`, `admin`)
- **Documentación API:** Scramble (`/docs/api` y exportación `api.json`)
- **Pruebas automatizadas:** PHPUnit / Artisan Test (`RefreshDatabase`)

## Entidades y reglas de negocio

- **Entidades principales:** `User`, `Client`, `Provider`, `Service` y `Appointment`.
- **Creación de citas (`POST /api/v1/appointments`):**
  - Asocia la cita al `client_id` del usuario autenticado.
  - Valida `provider_id`, `service_id` y `scheduled_at` (fecha futura), calculando `ends_at` a partir de `duration_minutes`.
  - Ejecuta la creación dentro de `DB::transaction` con `lockForUpdate()` y comprobación de solapamientos contra citas no canceladas (`409 Conflict` si el horario ya está ocupado).
- **Transiciones y permisos (`cancel` / `complete`):**
  - Control de propiedad y rol (`403 Forbidden` ante accesos o acciones no autorizadas).
  - Validación de estados (`422 Unprocessable Entity` al intentar cancelar citas ya `cancelled` o `completed`).
- **Disponibilidad del proveedor (`ProviderAvailabilityController`):**
  - Calcula franjas libres según fecha (`date`) y servicio (`service_id`) dentro de la jornada laboral, excluyendo citas activas solapadas y respetando citas canceladas.

## Endpoints principales

- `POST /api/v1/register` y `POST /api/v1/login` — Registro e inicio de sesión.
- `GET /api/v1/providers`, `GET /api/v1/providers/{provider}` y `GET /api/v1/providers/{provider}/availability` — Consulta de proveedores y disponibilidad.
- `GET /api/v1/services` y `GET /api/v1/services/{service}` — Catálogo de servicios.
- `GET /api/v1/appointments`, `POST /api/v1/appointments`, `GET /api/v1/appointments/{appointment}` — Gestión de citas (protegido con `auth:sanctum`).
- `PATCH /api/v1/appointments/{appointment}/cancel` y `PATCH /api/v1/appointments/{appointment}/complete` — Cancelación y completado de citas.
- Rutas bajo `role:admin` para alta/asignación de proveedores y administración del catálogo de servicios.

## Puesta en marcha con Sail

1. Copiar el archivo de entorno y configurar variables:

```bash
cp .env.example .env
Levantar contenedores, instalar dependencias y generar clave:Bash./vendor/bin/sail up -d
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
Ejecutar migraciones:Bash./vendor/bin/sail artisan migrate
Pruebas y documentaciónEjecutar la suite de pruebas:Bash./vendor/bin/sail artisan test
Refrescar y exportar documentación OpenAPI (Scramble):Bash./vendor/bin/sail artisan scramble:clear
./vendor/bin/sail artisan scramble:export
Interfaz disponible en http://localhost/docs/api y esquema exportado en api.json.

About Laravel   

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:   
Simple, fast routing engine.   
Powerful dependency injection container.   
Multiple back-ends for session and cache storage.   
Expressive, intuitive database ORM.   
Database agnostic schema migrations.
Robust background job processing.
Real-time event broadcasting.Laravel is accessible, powerful, and provides tools required for large, robust applications.

Learning Laravel

Laravel has the most extensive and thorough documentation and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. 

Boost your skills by digging into our comprehensive video library.You can also watch bite-sized lessons with real-world projects on Laravel Learn, where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.  

Agentic Development   

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install Laravel Boost to supercharge your AI workflow:   

Bashcomposer require laravel/boost --dev
php artisan boost:install

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.   

Contributing
Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the Laravel documentation.

Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the Code of Conduct.

Security Vulnerabilities
If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via taylor@laravel.com. All security vulnerabilities will be promptly addressed.

License
The Laravel framework is open-sourced software licensed under the MIT license.