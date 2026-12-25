# Arquitectura

**Monolito modular**: Laravel 12 (PHP 8.4), Vue 3 + Inertia.js (`<script setup>`, TypeScript), Tailwind CSS, MySQL. Mapas con Leaflet + OpenStreetMap y gráficos con Apache ECharts. Redis y Docker se agregan en la fase de despliegue.

## Capas del backend

- **Controllers delgados**: reciben la petición, autorizan y delegan.
- **Form Requests**: toda la validación.
- **Policies + middleware `role:`**: autorización. La propiedad de cada registro se toma del usuario autenticado, nunca de lo que envía el navegador.
- **Services**: reglas de negocio. Cualquier operación con créditos vive en un único servicio, dentro de una transacción con bloqueo e idempotencia.
- **Jobs / Events / Notifications**: vencimientos (Premium, promociones) y avisos.
- **AuditLogger**: registra las acciones críticas y administrativas (tabla `audit_logs`, solo inserción).

## Módulos (por fase)

Identidad y roles (F1) · Perfiles y CV (F2) · Catálogo (F3) · Geolocalización (F4) · Solicitudes y ofertas (F5) · Contrataciones (F6) · Billetera (F7) · Recargas (F8) · Premium (F9) · Promociones y posicionamiento (F10) · Administración (F11) · Reportes (F12).

## Roles y acceso

| Rol | Inicio | Cómo se obtiene |
|---|---|---|
| `client` | `/cliente` | Registro web |
| `professional` | `/profesional` | Registro web |
| `admin` | `/admin` | `php artisan app:create-admin correo@dominio` |

`/dashboard` redirige al inicio de cada rol. `role` no es asignable en masa. Una cuenta suspendida (`suspended_at`) se desconecta en su siguiente petición.
