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

        foreach (\App\Models\CreditPackage::INITIAL as $i => [$price, $credits]) {
            \App\Models\CreditPackage::firstOrCreate(['price_bs' => $price, 'credits' => $credits], ['name' => "$credits créditos", 'sort_order' => $i]);
        }

        $plan = \App\Models\PremiumPlan::firstOrCreate(['code' => \App\Models\PremiumPlan::ANNUAL], ['name' => 'Plan Anual Premium', 'price_bs' => '2000.00', 'duration_days' => 365]);
        foreach (\App\Models\PremiumPlan::INITIAL_BENEFITS as [$code, $label, $type, $value]) {
            $plan->benefits()->firstOrCreate(['code' => $code], ['label' => $label, 'type' => $type, 'value' => $value]);
        }

        foreach (\App\Models\Promotion::INITIAL as [$code, $name, $type, $hours, $active]) {
            \App\Models\Promotion::firstOrCreate(['code' => $code], ['name' => $name, 'type' => $type, 'duration_hours' => $hours, 'is_active' => $active]);
        }

        PlatformSetting::firstOrCreate(['key' => 'credit_value_bs'], ['value' => '2.00', 'type' => 'decimal', 'description' => 'Valor comercial de 1 crédito en Bs']);
    }
}
