<?php

namespace App\Contracts;

use App\Models\Payment;

/** Lo que se compra con un pago revisado (recarga, plan Premium…). */
interface PaidThroughPayment
{
    /** Se ejecuta dentro de la transacción de aprobación. Debe ser idempotente. */
    public function onPaymentApproved(Payment $payment): void;

    /** Pago rechazado o cancelado: no se entrega nada. */
    public function onPaymentVoided(Payment $payment, string $status): void;

    /** Descripción corta para administración. */
    public function paymentDescription(): string;
}
