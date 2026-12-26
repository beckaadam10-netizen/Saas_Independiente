# Plan Anual Premium

**Código:** `ANNUAL_PREMIUM` · **Precio inicial:** Bs 2.000 · **Duración:** 365 días · **Renovación:** manual. No existen planes ni cobros mensuales.

## Regla central

Premium compra **visibilidad y herramientas**, no trabajo garantizado:
- **No otorga créditos.** Hay una prueba que lo verifica.
- **Cada contratación confirmada descuenta créditos** igual que en la cuenta gratuita.
- **Las promociones incluidas** (`included_promotions`) no descontarán créditos mientras el plan esté vigente (Fase 10).

## Estados de la suscripción

`pending` (pago en revisión) → `active` → `expired` · `suspended` (por administración, reversible) · `cancelled` (pago rechazado o cancelado).

Un plan está **vigente** si su estado es `active` y la fecha actual cae entre `starts_at` y `ends_at` (`PremiumService::currentSubscription`).

## Compra y renovación

- Se usa el mismo pago por QR que las recargas (tabla `payments`): **Pagar** muestra el QR y el código de pago, y **Ya pagué** deja la compra en revisión. Al aprobarse el pago, `starts_at` es ahora y `ends_at` es `starts_at + duration_days`.
- **Renovar estando activo:** el nuevo período empieza al terminar el último, así no se pierden días.
- Solo puede haber una compra en revisión a la vez.
- Cada compra guarda una copia del precio y la duración: cambiar el plan no afecta compras ya hechas.

## Vencimiento

`php artisan premium:expire` (cada hora) pasa a `expired` los planes cumplidos. Solo cambia el estado: se conservan el perfil, el historial, la billetera, los créditos y las fotos o zonas que superen el límite gratuito. Lo único que cambia es que no se puede **agregar** más allá del límite gratuito.

## Beneficios (`premium_benefits`, configurables)

| Código | Inicial | Uso |
|---|---|---|
| `portfolio_max_items` | 30 | Límite de fotos (gratis: `portfolio_max_items_free` = 6) |
| `specialties_max` | 15 | Límite de especialidades (gratis: 5) |
| `service_areas_max` | 6 | Límite de zonas de atención (gratis: 3) |
| `premium_badge` | true | Insignia Premium en el perfil público |
| `ranking_boost` | 20 | Puntos extra en el posicionamiento (F10) |
| `included_promotions` | todas las promociones | Promociones sin descontar créditos (F10) |
| `advanced_stats` | true | Estadísticas completas (F12) |
| `priority_support` | true | Soporte prioritario |

El límite efectivo es el mayor entre el gratuito y el del plan (`PremiumService::limit`). Un beneficio desactivado deja de aplicarse de inmediato.

## Administración

Desde Administración → Premium se editan el precio, la duración, si el plan está a la venta y el valor de cada beneficio (con validación por tipo). También se puede suspender o reactivar una suscripción con motivo. Todo queda auditado.
