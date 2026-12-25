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
| `professional_specialties` | Especialidades de cada profesional | Par único (`prof_specialty_unique`); límite configurable `specialties_max_free` |

**Decisión:** no se creó `user_profiles`. Los datos del cliente (nombre, teléfono) caben en `users`, y su ubicación llega en la Fase 4. Crear la tabla ahora sería redundante.

## Planificado (fases siguientes)

`credit_packages`, `recharges`, `recharge_payments` (F8) · `premium_plans`, `premium_subscriptions`, `premium_benefits` (F9) · `promotions`, `promotion_campaigns` (F10) · `reviews`, `complaints`, `notifications` (F5–F11).
