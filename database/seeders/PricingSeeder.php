<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Models\PricingRule;
use Illuminate\Database\Seeder;

/** Tarifas iniciales. Idempotente: solo crea las que no existen. */
class PricingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PricingRule::INITIAL as $code => [$name, $credits]) {
            if (! PricingRule::where('code', $code)->exists()) {
                PricingRule::create(['code' => $code, 'name' => $name, 'credits' => $credits, 'valid_from' => now()]);
            }
        }

        PlatformSetting::firstOrCreate(['key' => 'credit_value_bs'], ['value' => '2.00', 'type' => 'decimal', 'description' => 'Valor comercial de 1 crédito en Bs']);
    }
}
