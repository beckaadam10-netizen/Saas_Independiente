<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalCertification extends Model
{
    /** verified_at y file_path no son asignables en masa. */
    protected $fillable = ['title', 'issuer', 'issued_on'];

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return ['issued_on' => 'date:Y-m-d', 'verified_at' => 'datetime'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class, 'professional_profile_id');
    }
}
