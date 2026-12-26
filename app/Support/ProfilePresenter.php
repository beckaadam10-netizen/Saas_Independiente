<?php

namespace App\Support;

use App\Models\ProfessionalCertification;
use App\Models\ProfessionalExperience;
use App\Models\ProfessionalPortfolio;
use App\Models\ProfessionalProfile;

/** Define qué datos del perfil ve el dueño y cuáles son públicos. */
final class ProfilePresenter
{
    /** @return array<string, mixed> */
    public static function public(ProfessionalProfile $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->user->name,
            'headline' => $p->headline,
            'bio' => $p->bio,
            'years_experience' => $p->years_experience,
            'city' => $p->city,
            'is_available' => $p->is_available,
            'verified' => $p->verified_at !== null,
            'premium' => (bool) app(\App\Services\PremiumService::class)->benefit($p->user, 'premium_badge'),
            'photo_url' => $p->photoUrl(),
            'member_since' => $p->created_at->format('Y-m'),
            'rating' => \App\Services\ReviewService::summaryFor($p->user_id),
            'reviews' => \App\Models\Review::visible()->where('reviewee_id', $p->user_id)->where('direction', \App\Models\Review::TO_PROFESSIONAL)
                ->with('reviewer:id,name')->latest()->limit(5)->get()
                ->map(fn ($r) => ['rating' => $r->rating, 'comment' => $r->comment, 'author' => strtok($r->reviewer->name, ' '), 'date' => $r->created_at->format('Y-m-d')])->values(),
            'cv_highlighted' => \App\Models\PromotionCampaign::running()->where('professional_profile_id', $p->id)->whereHas('promotion', fn ($q) => $q->where('type', 'cv'))->exists(),
            'verification_requested' => $p->verification_requested_at !== null && $p->verified_at === null,
            'specialties' => $p->specialties->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
            'experiences' => $p->experiences->map(fn (ProfessionalExperience $e) => [
                'id' => $e->id,
                'type' => $e->type,
                'title' => $e->title,
                'organization' => $e->organization,
                'started_on' => $e->started_on->format('Y-m-d'),
                'ended_on' => $e->ended_on?->format('Y-m-d'),
                'description' => $e->description,
            ])->values(),
            // Público: solo título, emisor y si fue verificada. El archivo nunca.
            'certifications' => $p->certifications->map(fn (ProfessionalCertification $c) => [
                'id' => $c->id,
                'title' => $c->title,
                'issuer' => $c->issuer,
                'issued_on' => $c->issued_on?->format('Y-m-d'),
                'verified' => $c->verified_at !== null,
            ])->values(),
            'portfolio' => $p->portfolio->map(fn (ProfessionalPortfolio $i) => [
                'id' => $i->id,
                'title' => $i->title,
                'description' => $i->description,
                'image_url' => $i->imageUrl(),
            ])->values(),
        ];
    }

    /** Lo público más lo que solo ve el dueño. @return array<string, mixed> */
    public static function owner(ProfessionalProfile $p): array
    {
        $data = self::public($p);
        $data['certifications'] = $p->certifications->map(fn (ProfessionalCertification $c) => [
            ...collect($data['certifications'])->firstWhere('id', $c->id),
            'has_file' => $c->file_path !== null,
        ])->values();

        return $data;
    }
}
