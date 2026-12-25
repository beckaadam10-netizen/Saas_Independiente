<?php

namespace App\Models;

use App\Contracts\PaidThroughPayment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $starts_at
 * @property \Illuminate\Support\Carbon|null $ends_at
 */
class PremiumSubscription extends Model implements PaidThroughPayment
{
    public const STATUS_LABELS = [
        'pending' => 'Pago en revisión', 'active' => 'Activo', 'expired' => 'Vencido', 'suspended' => 'Suspendido', 'cancelled' => 'Cancelado',
    ];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['price_bs' => 'decimal:2', 'duration_days' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PremiumPlan::class, 'premium_plan_id');
    }

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }

    public function isEffective(): bool
    {
        return $this->status === 'active' && $this->starts_at?->isPast() && $this->ends_at?->isFuture();
    }

    /**
     * Activa el plan. Si el profesional ya tiene un año activo o en cola, el
     * nuevo empieza cuando termina el último (renovación manual sin perder días).
     * NO otorga créditos.
     */
    public function onPaymentApproved(Payment $payment): void
    {
        if ($this->status === 'active') {
            return;
        }
        $lastEnd = static::where('user_id', $this->user_id)->where('status', 'active')->whereKeyNot($this->id)->max('ends_at');
        $start = $lastEnd && now()->lt($lastEnd) ? \Illuminate\Support\Carbon::parse($lastEnd) : now();

        $this->forceFill([
            'status' => 'active',
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays($this->duration_days),
        ])->save();
    }

    public function onPaymentVoided(Payment $payment, string $status): void
    {
        $this->forceFill(['status' => 'cancelled'])->save();
    }

    public function paymentDescription(): string
    {
        return "Plan Anual Premium ({$this->duration_days} días)";
    }
}
