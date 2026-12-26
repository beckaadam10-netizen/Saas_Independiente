<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Comprobante de pago (disco privado): solo el dueño y administración. */
class PaymentProofController extends Controller
{
    public function __invoke(Request $request, Payment $payment): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $payment->user_id === $user->id, 404);

        abort_if($payment->proof_path === null, 404); // pagos por QR con "Ya pagué" no tienen archivo

        return Storage::disk('local')->response($payment->proof_path);
    }
}
