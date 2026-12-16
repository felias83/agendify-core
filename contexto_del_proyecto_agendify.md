# Contexto y Estado del Proyecto: Agendify Core API

Este documento contiene el resumen técnico, la arquitectura y el progreso actual de la API de reservas **Agendify**, construido en **Laravel** con **PostgreSQL** (ejecutándose bajo **Laravel Sail**).

---

## 1. Arquitectura y Reglas de Negocio
* **Stack Tecnológico:** PHP / Laravel, PostgreSQL, Laravel Sail, Carbon para manipulación de fechas.
* **Principios:** Diseño limpio y modular orientado a principios **SOLID** (controladores desacoplados con responsabilidades únicas, inyección de dependencias de Laravel).
* **Integridad de Datos (Borrado Lógico):** Todas las entidades principales tienen activado el *trait* `SoftDeletes` y su correspondiente columna `deleted_at` en la base de datos (`clients`, `providers`, `services`, `appointments`) para preservar historiales y evitar huérfanos.
* **Flujo de Citas:** Las citas nacen por defecto con estado `pending` (esperando aprobación del proveedor).

---

## 2. Componentes Implementados

### A. Motor de Disponibilidad (`AvailabilityController`)
* Calcula dinámicamente los huecos libres (`slots`) de un proveedor en una fecha dada y según la duración del servicio (`duration_minutes`).
* **Detección de solapamientos:** Utiliza comparación de rangos de tiempo con Carbon (`$slotStart->lt($appEnd) && $slotEnd->gt($appStart)`), ignorando citas en estado `cancelled`.
* **Endpoint:** `GET /api/providers/{provider}/availability?date=YYYY-MM-DD&service_id=X`

### B. Gestión de Citas y Concurrencia (`AppointmentController`)
* **Control de Concurrencia:** El método `store` está blindado contra condiciones de carrera (doble agendamiento) mediante transacciones atómicas (`DB::transaction`) y bloqueos pesimistas en PostgreSQL (`lockForUpdate()`).
* **Gestión de Estados:** Endpoint específico para aprobar o rechazar citas (`pending` -> `confirmed` o `cancelled`).
* **Endpoints:** 
  * CRUD estándar: `apiResource('appointments', AppointmentController::class)`
  * Cambio de estado: `PATCH /api/appointments/{appointment}/status`

### C. Catálogo de Servicios y Directorio de Clientes
* **Servicios (`ServiceController`):** CRUD RESTful completo (`apiResource('services', ServiceController::class)`), con validaciones parciales (`sometimes`) en el método `update`.
* **Clientes (`ClientController`):** CRUD RESTful completo (`apiResource('clients', ClientController::class)`), con validación de correo único ignorando el ID propio al actualizar.

---

## 3. Próximos Pasos Sugeridos
1. **Autenticación y Autorización (Laravel Sanctum):** Proteger los endpoints mediante tokens API para distinguir entre roles (clientes reservando vs. proveedores aprobando citas o editando servicios).
2. **CRUD de Proveedores (`ProviderController`):** Completar los endpoints de gestión de proveedores y sus horarios laborales dinámicos (actualmente fijos de 09:00 a 17:00).
3. **Notificaciones / Eventos:** Disparar eventos o correos cuando una cita cambia de `pending` a `confirmed`.

---

*Instrucción para la IA en el nuevo hilo: Toma este contexto como la base actual de mi código en producción local y continuemos construyendo sobre esta arquitectura.*