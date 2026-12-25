# Reglas de negocio

Metaline.dev es un **intermediario tecnológico**: conecta clientes con profesionales. No realiza los trabajos, no cobra al cliente el precio del servicio, no administra ni retiene ese dinero y no garantiza trabajo a nadie. El cliente paga directamente al profesional.

## Monetización (las únicas fuentes de ingreso)

1. Recargas de créditos.
2. Descuento de créditos por contratación confirmada.
3. Plan Anual Premium.
4. Promociones de visibilidad para usuarios gratuitos.

No existen planes ni cobros mensuales. Al cliente nunca se le cobra.

## Modalidades del profesional

| | Gratuita | Premium anual (`ANNUAL_PREMIUM`) |
|---|---|---|
| Precio | Bs 0 | Bs 2.000 (inicial, configurable) |
| Duración | — | 365 días, renovación manual |
| Contrataciones | Consumen créditos | **También** consumen créditos |
| Promociones | Se pagan con créditos | Incluidas según los beneficios del plan |

Premium compra visibilidad y herramientas, **no** trabajo garantizado ni créditos gratis. Al vencer pasa a `expired`, el profesional vuelve a la modalidad gratuita y conserva perfil, historial, billetera y créditos.

## Créditos

- Valor inicial: 1 crédito = Bs 2. Paquetes iniciales: Bs 20 = 10, 50 = 25, 100 = 50, 200 = 100, 500 = 250.
- Contratación confirmada: 5 créditos. Promociones: 3 (24 h), 10 (7 días), 18 (15 días), 30 (30 días), especialidad 8, CV destacado 10.
- **Todos los precios, paquetes y tarifas se leen de tablas configurables por administración.** Nunca se escriben en código.
- Sin transferencias entre profesionales, sin retiros, sin vencimiento arbitrario, sin saldo negativo.

## Contratación

- Publicar, recibir solicitudes y enviar ofertas **no** consume créditos.
- Seleccionar una oferta tampoco cobra. El cobro ocurre **solo** cuando el profesional confirma, una única vez por contratación.
- Si el profesional no confirma, no se cobra.

## Decisiones tomadas (2026-12-25)

| Tema | Decisión |
|---|---|
| Pago de recargas y Premium | Comprobante (QR o transferencia) + aprobación de un administrador. Pasarela automática en el futuro. |
| Mapas | OpenStreetMap con Leaflet. |
| Devolución de créditos de una contratación cancelada | Solo por reclamo revisado y aprobado por administración (la política es configurable). |
| Roles | Cliente o profesional, elegido al registrarse. Los administradores solo se crean por consola. |
