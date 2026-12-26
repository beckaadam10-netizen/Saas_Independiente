<?php

namespace App\Services;

use App\Enums\HiringStatus;
use App\Models\PlatformSetting;
use App\Models\PremiumSubscription;
use App\Models\ProfessionalProfile;
use App\Models\PromotionCampaign;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ordena profesionales YA elegibles (cubren la zona, disponibles, con la
 * especialidad). Nunca agrega ni quita resultados: solo los reordena.
 *
 * - Puntaje orgánico: distancia, verificación, experiencia, trabajos
 *   completados y calificación (cuando existan reseñas).
 * - Impulso pagado: Premium (ranking_boost) y promociones vigentes.
 * - Como máximo `ranking_sponsored_slots` lugares patrocinados al inicio,
 *   marcados; el resto se ordena SOLO por mérito orgánico.
 */
class RankingService
{
    /**
     * @param  Collection<int, ProfessionalProfile>  $profiles  con `distance_km`
     * @param  list<int>  $specialtyIds  especialidades buscadas (para promociones de especialidad)
     * @return Collection<int, ProfessionalProfile> con atributos `organic_score`, `paid_boost`, `sponsored`, `featured`
     */
    public function rank(Collection $profiles, array $specialtyIds = []): Collection
    {
        if ($profiles->isEmpty()) {
            return $profiles;
        }

        $w = fn (string $k) => (int) PlatformSetting::get($k);
        $ids = $profiles->pluck('id')->all();

        $completed = DB::table('service_hirings')->whereIn('professional_profile_id', $ids)->where('status', HiringStatus::Completed->value)
            ->groupBy('professional_profile_id')->pluck(DB::raw('COUNT(*)'), 'professional_profile_id');

        $ratings = DB::table('reviews')->whereIn('reviewee_id', $profiles->pluck('user_id'))->whereNull('hidden_at')->where('direction', 'client_to_professional')
            ->groupBy('reviewee_id')->pluck(DB::raw('AVG(rating)'), 'reviewee_id');

        $campaigns = PromotionCampaign::running()->whereIn('professional_profile_id', $ids)->with('promotion:id,type')->get()->groupBy('professional_profile_id');

        $premiumBoost = $this->premiumBoosts($profiles->pluck('user_id')->all());

        foreach ($profiles as $p) {
            $organic = max(0, 100 - (float) $p->distance_km * $w('ranking_points_lost_per_km'))
                + ($p->verified_at ? $w('ranking_points_verified') : 0)
                + min($p->years_experience, $w('ranking_experience_cap_years')) * $w('ranking_points_per_experience_year')
                + min((int) ($completed[$p->id] ?? 0), $w('ranking_completed_cap')) * $w('ranking_points_per_completed_job');
            $organic += (float) ($ratings[$p->user_id] ?? 0) * $w('ranking_points_per_rating_star');

            $running = $campaigns->get($p->id, collect());
            $featured = $running->contains(fn ($c) => $c->promotion->type === 'featured');
            $specialtyPromo = $specialtyIds && $running->contains(fn ($c) => $c->promotion->type === 'specialty' && in_array($c->specialty_id, $specialtyIds, true));

            $paid = ($premiumBoost[$p->user_id] ?? 0)
                + ($featured ? $w('ranking_points_featured') : 0)
                + ($specialtyPromo ? $w('ranking_points_featured') : 0);

            $p->setAttribute('organic_score', round($organic, 2));
            $p->setAttribute('paid_boost', $paid);
            $p->setAttribute('featured', $featured || $specialtyPromo);
            $p->setAttribute('cv_highlighted', $running->contains(fn ($c) => $c->promotion->type === 'cv'));
            $p->setAttribute('sponsored', false);
        }

        $slots = max(0, $w('ranking_sponsored_slots'));
        $sponsored = $profiles->filter(fn ($p) => $p->paid_boost > 0)
            ->sortByDesc(fn ($p) => [$p->organic_score + $p->paid_boost, -$p->distance_km])
            ->take($slots)
            ->each(fn ($p) => $p->setAttribute('sponsored', true));

        $organic = $profiles->reject(fn ($p) => $p->sponsored)
            ->sortBy([['organic_score', 'desc'], ['distance_km', 'asc']]);

        return $sponsored->values()->concat($organic->values());
    }

    /** @param list<int> $userIds @return array<int, int> */
    private function premiumBoosts(array $userIds): array
    {
        $subs = PremiumSubscription::whereIn('user_id', $userIds)->where('status', 'active')
            ->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->with(['plan.benefits' => fn ($q) => $q->where('code', 'ranking_boost')->where('is_active', true)])
            ->get();

        $out = [];
        foreach ($subs as $s) {
            $out[$s->user_id] = (int) ($s->plan->benefits->first()?->value ?? 0);
        }

        return $out;
    }
}
