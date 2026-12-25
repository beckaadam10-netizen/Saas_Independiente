# Flujo de contratación

## Estados de la solicitud

```
published ──(primera oferta)──▶ receiving_offers ──(cliente elige)──▶ awaiting_professional_confirmation
    │                                  │                                        │
    ├──(vence)──▶ expired ◀──(vence)───┘                                        ├──(profesional confirma, F6)──▶ confirmed ▶ in_progress ▶ completed
    └──(cliente cancela)──▶ cancelled ◀──(cliente cancela)──────────────────────┘
```

`draft`, `offer_selected` y `disputed` existen en el modelo y se usarán en fases posteriores (reclamos en la F11).

## Ofertas

`pending` → `selected` (elegida) · `rejected` (la solicitud se canceló) · `withdrawn` (el profesional la retiró; puede volver a ofertar) · `expired` (la solicitud venció).

Hay **una oferta por profesional por solicitud** (índice único). Si vuelve a ofertar, se actualiza la misma oferta.

## Reglas (Fase 5, implementadas)

| Regla | Dónde |
|---|---|
| Publicar, ver y ofertar **no** consumen créditos | `ServiceRequestService` (no toca la billetera) |
| Un profesional ve la solicitud solo si: está disponible y no suspendido, tiene una especialidad de la categoría (o la especialidad pedida), y una de sus zonas alcanza el punto (distancia ≤ mayor entre el radio de la zona y el radio pedido por el cliente) | `ServiceRequestService::visibleTo` |
| El profesional ve la ubicación **aproximada**, la distancia redondeada y el nombre de pila. Nunca la dirección, el apellido ni el contacto | `RequestPresenter::forProfessional` |
| Fotos en disco privado: las ven el dueño, los profesionales que ven la solicitud o que ya ofertaron, y administración | `RequestAttachmentController` |
| Elegir es idempotente; con bloqueo de fila. Elegir **no cobra** | `ServiceRequestService::selectOffer` |
| El cliente cancela mientras no haya contratación confirmada | `RequestStatus::isCancellableByClient` |
| Vencimiento: `request_expiration_hours` (72 h), con la tarea `requests:expire` cada 15 min | `routes/console.php` |
| Límites anti-spam: 10 solicitudes por hora y 30 ofertas por minuto | `routes/web.php` |

## Fase 6: confirmación y cobro (implementada)

| Regla | Dónde |
|---|---|
| El profesional elegido ve "Te eligieron", el costo vigente (`PricingRule::creditsFor('hiring_confirmed')`) y su saldo | `RequestFeedController::show` |
| **Confirmar** es una sola transacción: se bloquea la solicitud, se debitan los créditos (`hiring:request:{id}`), se crea `service_hirings`, la solicitud pasa a `confirmed` y se rechazan las demás ofertas. Si algo falla, no queda nada | `HiringService::confirm` |
| **Sin cobro doble:** `service_hirings.service_request_id` es único, la clave de idempotencia del cobro es única, y confirmar dos veces devuelve la misma contratación | migración + servicio |
| **Saldo insuficiente:** no se cobra ni cambia nada; la oferta sigue elegida para que el profesional recargue y confirme dentro del plazo | `InsufficientCreditsException` |
| **Rechazar** no cobra: la oferta pasa a `withdrawn`, la solicitud vuelve a `receiving_offers` y el cliente elige otra | `HiringService::decline` |
| **Sin respuesta** en `hiring_confirmation_hours` (24 h): se libera igual que un rechazo | `requests:expire` → `releaseOverdueSelections` |
| **Contacto:** solo con contratación confirmada y solo para sus dos partes. El cliente ve nombre y teléfono del profesional; el profesional ve nombre completo, teléfono, dirección y ubicación exacta del cliente | `RequestPresenter::hiringFor*` |
| **Ciclo:** `confirmed` → `in_progress` (solo el profesional) → `completed` (cualquiera de los dos). La solicitud refleja el mismo estado | `HiringService::start/complete` |
| **Cancelar** una contratación activa (cualquiera de los dos, con motivo) | `HiringService::cancel` |

### Política de devolución al cancelar (`hiring_refund_policy`)

| Valor | Efecto |
|---|---|
| `claim_review` (**por defecto**) | No hay devolución automática. Se devuelve solo si un reclamo es revisado y aprobado (F11; hoy administración puede devolver desde Billeteras) |
| `auto_if_client_cancels` | Se devuelve automáticamente si cancela el **cliente** dentro de `hiring_auto_refund_hours` (2 h) desde la confirmación |
| `never` | Nunca se devuelve |

Toda devolución es un movimiento compensatorio y ocurre una sola vez por cobro.