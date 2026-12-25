<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalExperience extends Model
{
    public const TYPES = ['work' => 'Experiencia', 'education' => 'Formación'];

    protected $fillable = ['type', 'title', 'organization', 'started_on', 'ended_on', 'description'];

    protected function casts(): array
    {
        return ['started_on' => 'date:Y-m-d', 'ended_on' => 'date:Y-m-d'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class, 'professional_profile_id');
    }
}
