<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditPackage extends Model
{
    /** Paquetes iniciales (se cargan con PricingSeeder; luego los edita administración). */
    public const INITIAL = [['20.00', 10], ['50.00', 25], ['100.00', 50], ['200.00', 100], ['500.00', 250]];

    protected $fillable = ['name', 'price_bs', 'credits', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price_bs' => 'decimal:2', 'credits' => 'integer', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function auditSnapshot(): array
    {
        return ['name' => $this->name, 'price_bs' => (string) $this->price_bs, 'credits' => $this->credits, 'is_active' => $this->is_active];
    }
}
