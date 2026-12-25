<?php

namespace App\Services;

use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Models\CreditRefund;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/**
 * ÚNICO punto que modifica créditos. Cada operación:
 *  - corre en una transacción SQL y bloquea la billetera (FOR UPDATE),
 *  - es idempotente por clave (repetirla devuelve el mismo movimiento),
 *  - nunca deja el saldo negativo,
 *  - deja una línea inmutable con saldo anterior y posterior.
 * No existen transferencias entre usuarios ni retiros.
 */
class WalletService
{
    public function __construct(private AuditLogger $audit) {}

    public function walletFor(User $user): Wallet
    {
        if (! $user->isProfessional()) {
            throw new LogicException('Solo los profesionales tienen billetera de créditos.');
        }

        try {
            return Wallet::where('user_id', $user->id)->first() ?? Wallet::forceCreate(['user_id' => $user->id, 'balance' => 0]);
        } catch (UniqueConstraintViolationException) {
            return Wallet::where('user_id', $user->id)->firstOrFail();
        }
    }

    /** Acredita créditos (recarga, devolución, promocionales, ajuste positivo). */
    public function credit(User $user, int $credits, WalletTransactionType $type, string $reason, string $idempotencyKey, ?Model $reference = null): WalletTransaction
    {
        if ($credits <= 0) {
            throw new InvalidArgumentException('La cantidad a acreditar debe ser positiva.');
        }

        return $this->apply($user, $credits, $type, $reason, $idempotencyKey, $reference);
    }

    /** Debita créditos. Lanza InsufficientCreditsException si no alcanza el saldo. */
    public function debit(User $user, int $credits, WalletTransactionType $type, string $reason, string $idempotencyKey, ?Model $reference = null): WalletTransaction
    {
        if ($credits <= 0) {
            throw new InvalidArgumentException('La cantidad a debitar debe ser positiva.');
        }

        return $this->apply($user, -$credits, $type, $reason, $idempotencyKey, $reference);
    }

    /** Devuelve un cobro una sola vez, con un movimiento compensatorio. */
    public function refund(WalletTransaction $charge, string $reason, ?User $approvedBy = null): WalletTransaction
    {
        if (! $charge->type->isRefundableCharge() || $charge->amount >= 0) {
            throw new LogicException('Solo se pueden devolver cobros de contratación o promoción.');
        }

        return DB::transaction(function () use ($charge, $reason, $approvedBy) {
            if (CreditRefund::where('charge_transaction_id', $charge->id)->lockForUpdate()->exists()) {
                throw new LogicException('Este cobro ya fue devuelto.');
            }

            $tx = $this->apply($charge->wallet->user, abs($charge->amount), WalletTransactionType::Refund, $reason, "refund:{$charge->id}", $charge);
            CreditRefund::forceCreate([
                'charge_transaction_id' => $charge->id,
                'refund_transaction_id' => $tx->id,
                'reason' => $reason,
                'approved_by' => $approvedBy?->id,
            ]);
            $this->audit->record('credits.refunded', $tx, null, ['charge_id' => $charge->id, 'credits' => $tx->amount, 'reason' => $reason]);

            return $tx;
        });
    }

    private function apply(User $user, int $amount, WalletTransactionType $type, string $reason, string $key, ?Model $reference): WalletTransaction
    {
        $wallet = $this->walletFor($user);

        try {
            return DB::transaction(function () use ($wallet, $amount, $type, $reason, $key, $reference) {
                $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

                // Idempotencia: la misma clave devuelve el movimiento ya registrado.
                if ($existing = WalletTransaction::where('idempotency_key', $key)->first()) {
                    return $this->assertSameOperation($existing, $wallet, $amount, $type);
                }

                $after = $wallet->balance + $amount;
                if ($after < 0) {
                    throw new InsufficientCreditsException($wallet->balance, abs($amount));
                }

                $tx = WalletTransaction::forceCreate([
                    'wallet_id' => $wallet->id,
                    'type' => $type,
                    'amount' => $amount,
                    'balance_before' => $wallet->balance,
                    'balance_after' => $after,
                    'reason' => mb_substr($reason, 0, 255),
                    'reference_type' => $reference?->getMorphClass(),
                    'reference_id' => $reference?->getKey(),
                    'status' => 'completed',
                    'idempotency_key' => $key,
                    'created_by' => Auth::id(),
                ]);

                $wallet->forceFill(['balance' => $after])->save();

                return $tx;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Carrera con la misma clave: devolvemos el movimiento que ganó.
            $existing = WalletTransaction::where('idempotency_key', $key)->first() ?? throw $e;

            return $this->assertSameOperation($existing, $wallet, $amount, $type);
        }
    }

    private function assertSameOperation(WalletTransaction $tx, Wallet $wallet, int $amount, WalletTransactionType $type): WalletTransaction
    {
        if ($tx->wallet_id !== $wallet->id || $tx->amount !== $amount || $tx->type !== $type) {
            throw new LogicException('La clave de idempotencia ya se usó para otra operación.');
        }

        return $tx;
    }

    /**
     * Verifica que cada billetera cuadre con su libro: saldo = suma de
     * movimientos = saldo posterior del último movimiento.
     *
     * @return list<array{wallet_id: int, balance: int, ledger_sum: int, last_after: int|null}>
     */
    public function findInconsistencies(): array
    {
        return DB::table('wallets')
            ->leftJoinSub(DB::table('wallet_transactions')->selectRaw('wallet_id, SUM(amount) AS s, MAX(id) AS last_id')->groupBy('wallet_id'), 'l', 'l.wallet_id', '=', 'wallets.id')
            ->leftJoin('wallet_transactions as last', 'last.id', '=', 'l.last_id')
            ->selectRaw('wallets.id AS wallet_id, wallets.balance, COALESCE(l.s, 0) AS ledger_sum, last.balance_after AS last_after')
            ->get()
            ->filter(fn ($r) => (int) $r->balance !== (int) $r->ledger_sum || ($r->last_after !== null && (int) $r->last_after !== (int) $r->balance))
            ->map(fn ($r) => ['wallet_id' => (int) $r->wallet_id, 'balance' => (int) $r->balance, 'ledger_sum' => (int) $r->ledger_sum, 'last_after' => $r->last_after === null ? null : (int) $r->last_after])
            ->values()->all();
    }
}
