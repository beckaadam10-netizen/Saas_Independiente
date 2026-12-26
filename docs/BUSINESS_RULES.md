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

## Promociones (Fase 10)

| Promoción | Tipo | Duración | Créditos (tarifa inicial) |
|---|---|---|---|
| Perfil destacado 24 h / 7 / 15 / 30 días | `featured` | 24 h / 7 / 15 / 30 días | 3 / 10 / 18 / 30 |
| Promoción de especialidad | `specialty` | 7 días (**supuesto**, editable) | 8 |
| Destacar CV | `cv` | 30 días (**supuesto**, editable) | 10 |

- **Gratuito:** paga la tarifa vigente en una transacción; el cobro usa la clave `promotion:{id}`. Sin saldo suficiente no se crea nada.
- **Premium:** las promociones incluidas en su plan (`included_promotions`) se activan sin descontar créditos, una a la vez por tipo. Las no incluidas se pagan.
- **Comprar de nuevo** la misma promoción extiende desde el fin de la vigente.
- `promotions:expire` (cada hora) marca las vencidas. La vigencia real la define `ends_at`.

## Motor de posicionamiento (Fase 10)

Solo **reordena** profesionales ya elegibles (zona que cubre al cliente, disponibles, no suspendidos, con la especialidad): nunca agrega ni quita resultados.

- **Puntaje orgánico** = 100 − distancia × `ranking_points_lost_per_km` + verificado (`ranking_points_verified`) + años de experiencia × `ranking_points_per_experience_year` (con tope) + trabajos completados × `ranking_points_per_completed_job` (con tope). La calificación, con `ranking_points_per_rating_star`, se sumará cuando exista el módulo de reseñas.
- **Impulso pagado** = `ranking_boost` del plan Premium vigente + `ranking_points_featured` por un destacado vigente (o por una promoción de la especialidad buscada).
- **Lugares patrocinados:** como máximo `ranking_sponsored_slots` (3), al inicio de la lista y marcados "Patrocinado". Se ordenan por puntaje orgánico más impulso.
- **El resto** se ordena **solo por puntaje orgánico**: los gratuitos compiten en igualdad por mérito.
- Premium y promociones nunca reemplazan los controles de seguridad ni la verificación: la insignia de verificado solo la otorga administración.

Todos los pesos se editan en Administración → Parámetros, con auditoría.
## Verificación, reseñas y reclamos (Fase 11)

- **Verificación:** el profesional la solicita gratis, con su perfil completo (título, foto y teléfono). Administración revisa el perfil y las certificaciones y aprueba o rechaza con motivo. Nunca se vende ni la incluye Premium.
- **Reseñas:** solo sobre contrataciones completadas, una por cada parte, de 1 a 5 estrellas. Las que recibe un profesional alimentan su posicionamiento. Administración puede ocultar reseñas abusivas con motivo, y al ocultarlas dejan de sumar.
- **Reclamos:** cualquiera de las partes puede reclamar (uno abierto a la vez). Administración lo resuelve o lo rechaza y puede devolver los créditos de la contratación, una sola vez. Así se aplica la política por defecto `claim_review`.
- **Notificaciones:** se envían solo si la transacción se confirma, y nunca incluyen datos de contacto ni ubicación.

## Reportes (Fase 12)

Todo se calcula desde los registros, sin cifras cargadas a mano.

**Financiero:**
- **Ingresos en Bs** = pagos **aprobados**, por fecha de aprobación, separados en recargas y Premium. Los pendientes y rechazados no cuentan. Metaline nunca registra el precio de los servicios entre las partes.
- **Créditos emitidos** = recargas, promocionales, devoluciones y ajustes positivos. **Créditos consumidos** = contrataciones, promociones y ajustes negativos. Salen del libro de créditos.
- **Créditos en circulación** = suma de saldos, valorizada al valor vigente del crédito. Es un dato de referencia: **incluye créditos promocionales que no se cobraron**, así que no equivale a dinero recibido; para la contabilidad formal conviene registrarlo como ingreso diferido. Se exporta a CSV (separador `;`, UTF-8 con BOM).

**Comercial:** embudo (publicadas → con oferta → contratadas → completadas), solicitudes y contrataciones por mes, categorías con más demanda, nuevos usuarios y Premium activos.

**Estadísticas del profesional:** las básicas son para todos. Las completas (evolución mensual, tasa de éxito y créditos invertidos) se habilitan con el beneficio Premium `advanced_stats`.

## Perfil profesional y calificaciones (2026-12-26)

- El perfil tiene solo datos básicos (foto, título, descripción, años de experiencia, ciudad, teléfono privado, disponibilidad) y el portafolio. Experiencia, formación y certificaciones ya no se cargan desde la pantalla; lo existente se conserva.
- El **título profesional** se elige entre las categorías principales del catálogo, no se escribe. Al guardar, el título es el nombre de las categorías y se asignan **todas** sus especialidades activas, que es lo que usa el emparejamiento con solicitudes.
- El tope se cuenta por categoría: `specialties_max_free` (5) en la cuenta gratuita y el beneficio `specialties_max` (15) en Premium.
- Al completarse un trabajo, cliente y profesional reciben una notificación para calificarse: de 1 a 5 estrellas, con comentario opcional, una vez cada uno.
- **Destacar CV profesional** está desactivada (2026-12-26), porque el perfil ya no tiene sección de CV. No aparece en Promociones ni en las tarifas de la Billetera y no se puede comprar. En instalaciones nuevas se crea desactivada. Administración puede reactivarla desde Parámetros; las campañas que ya estaban corriendo terminan en su fecha.
