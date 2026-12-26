# Sistema de créditos

## Principios

- **Solo `WalletService` mueve créditos.** Ningún controlador modifica saldos, y los modelos `Wallet` y `WalletTransaction` no aceptan asignación masiva.
- **Libro de solo inserción** (`wallet_transactions`): el modelo bloquea editar y borrar. Las correcciones se hacen con movimientos compensatorios.
- **Saldo nunca negativo:** `wallets.balance` es `UNSIGNED` y el servicio rechaza el cobro con `InsufficientCreditsException`.
- **Coherencia en la base de datos:** `CHECK (balance_before + amount = balance_after)` y `CHECK (amount <> 0)`.
- **Concurrencia:** cada operación corre en una transacción con `SELECT … FOR UPDATE` sobre la billetera.
- **Idempotencia:** `idempotency_key` única. Repetir la misma clave devuelve el mismo movimiento; reusarla para otra operación es un error.
- **No existe:** transferencias entre profesionales, retiros ni vencimiento de créditos.
- **Verificación:** `php artisan wallets:verify` (programado a diario a las 03:00) compara el saldo con la suma del libro y con el último saldo posterior. Si algo no cuadra, lo deja en el log como crítico.

## Tipos de movimiento

| Tipo | Signo | Origen | Clave de idempotencia |
|---|---|---|---|
| `recharge` | + | Recarga aprobada (F8) | `recharge:{id}` |
| `hiring_charge` | − | Contratación confirmada (F6) | `hiring:{id}` |
| `promotion_charge` | − | Compra de promoción (F10) | `promotion:{id}` |
| `refund` | + | Devolución de un cobro (una por cobro, tabla `credit_refunds`) | `refund:{charge_id}` |
| `promotional_credit` | + | Administración | `admin:{uuid}` |
| `administrative_adjustment` | ± | Administración, con motivo obligatorio y auditoría | `admin:{uuid}` |

## Tarifas (`pricing_rules`)

- **Versionadas:** cambiar una tarifa cierra la versión vigente (`valid_to`) y abre una nueva (`valid_from`). El historial se conserva y el cambio se audita.
- **Sin precios inventados:** `PricingRule::creditsFor($code)` falla si no hay tarifa vigente. Nunca se cobra un precio que no esté configurado.

**Tarifas iniciales** (cargadas con `PricingSeeder`):

| Concepto | Créditos |
|---|---|
| Contratación confirmada | 5 |
| Perfil destacado 24 h | 3 |
| Perfil destacado 7 días | 10 |
| Perfil destacado 15 días | 18 |
| Perfil destacado 30 días | 30 |
| Promoción de especialidad | 8 |
| Destacar CV | 10 |

**Valor del crédito:** `platform_settings.credit_value_bs`, inicialmente Bs 2,00, editable por administración.

## Recargas (Fase 8)

1. El profesional elige un paquete activo (`credit_packages`) y presiona **Pagar**. Se abre una ventana con el QR de administración, el monto exacto y su **código de pago** (`MTL-0004`, fijo por profesional) para escribir en el concepto o glosa. El QR y las instrucciones son `payment_qr_path` y `payment_instructions`, editables por administración.
2. Paga desde la app de su banco y presiona **Ya pagué**. No sube comprobante ni escribe número de transacción. Se crea un `recharges` con una **copia** del precio y los créditos, y un `payments` pendiente (método `qr`, sin archivo) cuya referencia genera el servidor: código de pago + sufijo único (`MTL-0004-K7P2QX`).
3. Administración busca en la cuenta un pago por el monto exacto con ese código en el concepto y **aprueba**: en una transacción se bloquea el pago, se acredita con la clave `recharge:{id}`, la recarga pasa a `approved` y se audita. Aprobar dos veces no acredita dos veces. O **rechaza** con motivo: no se acredita nada.

**Pagos duplicados:**
- La referencia la genera el servidor y es única (`(method, reference_key)` único); el navegador no puede imponer referencia ni método.
- Un "Ya pagué" no acredita nada: los créditos solo entran cuando administración aprueba, una única vez.
- Máximo `recharge_max_pending` (3) recargas en revisión por profesional, y 10 solicitudes por hora, para evitar avisos falsos en masa.

**Comprobantes:** los pagos antiguos con archivo solo los ven el dueño y administración (`/pagos/{id}/comprobante`); los pagos por QR con "Ya pagué" no tienen archivo y esa ruta responde 404.

**Diseño:** la tabla `payments` es genérica (relación polimórfica `payable`) y la reutilizará la compra de Premium (F9). Así se evita duplicar `recharge_payments`.

Una pasarela de pago automática podrá reemplazar el paso 3 en el futuro sin cambiar la billetera.