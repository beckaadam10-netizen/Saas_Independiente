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

## Fase 6 (pendiente)

Cuando el profesional confirma, se verifica el saldo y se descuentan los créditos de la contratación en la misma transacción. El cobro ocurre una sola vez por contratación y nunca deja el saldo negativo. Luego la solicitud pasa a `confirmed` y se habilitan la dirección y el contacto. Si el profesional rechaza, no se cobra y el cliente puede elegir otra oferta.
