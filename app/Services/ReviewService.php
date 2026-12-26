<?php

namespace App\Services;

use App\Enums\HiringStatus;
use App\Models\Review;
use App\Models\ServiceHiring;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Calificaciones: solo sobre contrataciones completadas, una por parte. */
class ReviewService
{
    public function __construct(private AuditLogger $audit) {}

    public function create(ServiceHiring $hiring, User $reviewer, int $rating, ?string $comment): Review
    {
        $hiring->loadMissing('professional');
        abort_unless($hiring->involves($reviewer), 404);
        if ($hiring->status !== HiringStatus::Completed) {
            throw ValidationException::withMessages(['rating' => 'Solo puedes calificar un trabajo completado.']);
        }

        $isClient = $reviewer->id === $hiring->client_id;

        try {
            $review = Review::forceCreate([
                'service_hiring_id' => $hiring->id,
                'reviewer_id' => $reviewer->id,
                'reviewee_id' => $isClient ? $hiring->professional->user_id : $hiring->client_id,
                'direction' => $isClient ? Review::TO_PROFESSIONAL : Review::TO_CLIENT,
                'rating' => $rating,
                'comment' => $comment,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['rating' => 'Ya calificaste este trabajo.']);
        }

        Notifier::send($review->reviewee, 'Recibiste una calificación', "Te calificaron con {$rating} de 5 estrellas.");

        return $review;
    }

    public function setHidden(Review $review, bool $hidden, ?string $reason): void
    {
        DB::transaction(function () use ($review, $hidden, $reason) {
            $old = ['hidden' => $review->hidden_at !== null];
            $review->forceFill(['hidden_at' => $hidden ? now() : null, 'hidden_reason' => $hidden ? $reason : null])->save();
            $this->audit->record($hidden ? 'review.hidden' : 'review.restored', $review, $old, ['hidden' => $hidden, 'reason' => $reason]);
        });
    }

    /** Promedio y cantidad de calificaciones visibles recibidas como profesional. @return array{avg: float|null, count: int} */
    public static function summaryFor(int $userId, string $direction = Review::TO_PROFESSIONAL): array
    {
        $row = Review::visible()->where('reviewee_id', $userId)->where('direction', $direction)->selectRaw('AVG(rating) AS a, COUNT(*) AS c')->first();

        return ['avg' => $row->c ? round((float) $row->a, 1) : null, 'count' => (int) $row->c];
    }
}
