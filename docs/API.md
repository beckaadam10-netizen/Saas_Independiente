# Rutas de la aplicación

La aplicación es un monolito con Inertia: las rutas devuelven páginas Vue (GET) o procesan formularios (POST/PUT/DELETE) con sesión y CSRF. Todavía no hay una API pública con tokens; si se necesita una app móvil, se agregará bajo `/api` con Sanctum.

**Reglas generales:**
- Todas, salvo la portada, el perfil público y la autenticación, requieren sesión iniciada y correo verificado (`auth`, `verified`).
- El dueño de cada registro se toma de la sesión. Un recurso ajeno responde 404.

| Área | Middleware | Rutas principales |
|---|---|---|
| Pública | — | `GET /` · `GET /profesionales/{perfil}` |
| Cliente | `role:client` | `GET /cliente` · `GET /cliente/cerca` · `PUT /cliente/ubicacion` · `GET,POST /cliente/solicitudes` (10/h) · `GET /cliente/solicitudes/{id}` · `POST …/ofertas/{oferta}/elegir` · `POST …/cancelar` |
| Profesional | `role:professional` | `/profesional/perfil` (+ foto, verificación) · `experiencias`, `certificaciones`, `portafolio`, `especialidades` · `zonas`, `horario` · `GET /profesional/solicitudes` · `POST …/{id}/oferta` (30/min) · `DELETE …/{id}/oferta` · `POST …/{id}/confirmar` · `POST …/{id}/rechazar` · `GET contrataciones` · `GET billetera` · `GET,POST recargas` · `GET,POST premium` · `GET,POST promociones` |
| Partes de una contratación | Sesión; se verifica que sea parte | `POST /contrataciones/{id}/iniciar`, `completar`, `cancelar`, `calificar`, `reclamo` (5/h) |
| Archivos privados | Sesión; se verifica el permiso | `GET /certificaciones/{id}/archivo` · `GET /solicitudes/fotos/{id}` · `GET /pagos/{id}/comprobante` |
| Notificaciones | Sesión | `GET /notificaciones` · `POST /notificaciones/leidas` · `GET /notificaciones/{id}` (solo redirige a rutas internas) |
| Administración | `role:admin` | `/admin` (panel) · `usuarios` · `verificaciones` · `catalogo` · `pagos` (+ paquetes, instrucciones) · `billeteras` · `tarifas` · `premium` · `parametros` · `reclamos` · `resenas` · `auditoria` |

**Tareas programadas** (`php artisan schedule:work`, o cron en producción):

| Tarea | Frecuencia |
|---|---|
| `requests:expire` (vence solicitudes y libera selecciones sin confirmar) | Cada 15 min |
| `premium:expire` | Cada hora |
| `promotions:expire` | Cada hora |
| `wallets:verify` | Diaria, 03:00 |

**Cola:** las notificaciones de solicitudes nuevas (`NotifyMatchingProfessionals`) se procesan en cola. Correr `php artisan queue:work`, o `QUEUE_CONNECTION=sync` en desarrollo.
