# Base de datos

MySQL 8 en producción (MariaDB 10.4 en desarrollo local), `utf8mb4`. Llaves foráneas en todas las relaciones. Los montos de dinero van en `DECIMAL`; los créditos son enteros.

## Implementado

| Tabla | Propósito | Reglas de integridad |
|---|---|---|
| `users` | Cuentas. `role` (`client`, `professional`, `admin`), `phone`, `suspended_at`, ubicación guardada (`location_*`) | `role` no es asignable en masa |
| `audit_logs` | Acciones críticas con valores anteriores y nuevos | Solo inserción (el modelo bloquea editar y borrar) |
| `platform_settings` | Parámetros configurables por administración (clave, valor, tipo) | `key` única; hay valores por defecto en código mientras no se configuren |
| `professional_profiles` | Perfil y CV básico (1 por profesional) | `user_id` único; `verified_at` solo lo fija administración |
| `professional_experiences` | Experiencia (`work`) y formación (`education`) | `ended_on ≥ started_on` (validado) |
| `professional_certifications` | Certificaciones; archivo en el disco privado | `verified_at` solo lo fija administración; `file_path` nunca se expone |
| `professional_portfolios` | Fotos de trabajos (disco público) | Límite por perfil verificado con bloqueo de fila |
| `categories` | Catálogo administrable, máximo 2 niveles (`parent_id`) | `slug` único y estable; con hijos o especialidades no se borra, se desactiva |
| `specialties` | Especialidad dentro de una categoría | Nombre único por categoría; en uso no se borra |
| `service_areas` | Zonas de atención (centro + radio en km) | Límite y radio máximo configurables; coordenadas dentro de Bolivia |
| `professional_availabilities` | Horario semanal | Franjas sin inversión ni solapamiento |
| `service_requests` | Solicitudes del cliente (presupuesto `DECIMAL`, ubicación exacta privada, radio, estado, vencimiento) | `client_id`/`status`/`selected_offer_id` no asignables; `selected_offer_id` con FK a `service_offers` |
| `service_request_attachments` | Fotos de la solicitud (disco privado) | Máx. `request_max_attachments` |
| `service_offers` | Ofertas de profesionales (`amount` `DECIMAL`, estado) | Única por (solicitud, profesional): `offer_request_pro_unique` |
| `service_hirings` | Contratación confirmada (precio acordado, créditos cobrados, estado, cancelación) | Única por solicitud, por oferta y por movimiento de cobro (`wallet_transaction_id`) |
| `wallets` | Una billetera por profesional | `user_id` único; `balance` UNSIGNED (nunca negativo); solo `WalletService` la modifica |
| `wallet_transactions` | Libro de créditos de solo inserción | `idempotency_key` única; CHECK `balance_before + amount = balance_after` y `amount <> 0` |
| `pricing_rules` | Tarifas en créditos con vigencia | Versionadas por `code` (`valid_from`/`valid_to`) |
| `credit_refunds` | Devoluciones | Única por cobro (`charge_transaction_id`) y por movimiento de devolución |
| `credit_packages` | Paquetes de recarga configurables | Precio `DECIMAL`; los cambios no afectan recargas existentes |
| `payments` | Pagos por QR avisados con "Ya pagué" (polimórfico: recargas, Premium); `proof_path` opcional | Único por objeto pagado; `(method, reference_key)` único contra pagos duplicados |
| `recharges` | Recarga solicitada (copia de paquete, estado) | `wallet_transaction_id` único: se acredita una sola vez |
| `premium_plans` | Plan `ANNUAL_PREMIUM` (precio, duración, a la venta) | `code` único |
| `premium_benefits` | Beneficios configurables (int, bool, json) | Único por (plan, código) |
| `premium_subscriptions` | Compras de Premium (copia de precio y duración, estado, vigencia) | Una sola pendiente por usuario (validado); vigencia por `starts_at`/`ends_at` |
| `promotions` | Catálogo de promociones (tipo, duración, activa) | `code` único; precio en `pricing_rules` |
| `promotion_campaigns` | Promoción comprada o activada (vigencia, créditos, si fue incluida por Premium) | `wallet_transaction_id` único; fechas `DATETIME` |
| `reviews` | Calificaciones 1–5 en ambos sentidos, sobre contrataciones completadas | Única por (contratación, autor); CHECK 1–5; `hidden_at` para moderación |
| `complaints` | Reclamos de una parte de la contratación | Uno abierto por (contratación, autor); la resolución puede devolver créditos una vez |
| `notifications` | Notificaciones dentro de la app (Laravel) | Sin datos de contacto en el texto |
| `professional_specialties` | Especialidades de cada profesional | Par único (`prof_specialty_unique`); límite configurable `specialties_max_free` |

**Decisión:** `recharge_payments` se generalizó en `payments` (polimórfica), para reutilizarla en Premium sin duplicar tablas.

**Decisión:** no se creó `user_profiles`. Los datos del cliente (nombre, teléfono) caben en `users`, y su ubicación llega en la Fase 4. Crear la tabla ahora sería redundante.

## Planificado (fases siguientes)

`reviews`, `complaints`, `notifications` (F5–F11).
