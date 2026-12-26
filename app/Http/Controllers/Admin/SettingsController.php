<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\Promotion;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Parámetros del sistema (límites, plazos, posicionamiento, políticas) y catálogo de promociones. */
class SettingsController extends Controller
{
    /** Parámetros que se editan en pantallas propias (pagos, tarifas) o que no son editables aquí. */
    private const EXCLUDED = ['payment_instructions', 'payment_qr_path', 'credit_value_bs'];

    private const ALLOWED_VALUES = ['hiring_refund_policy' => ['claim_review', 'auto_if_client_cancels', 'never']];

    public function __construct(private AuditLogger $audit) {}

    public function index(): Response
    {
        return Inertia::render('admin/Settings', [
            'settings' => collect(PlatformSetting::DEFAULTS)->except(self::EXCLUDED)->map(fn ($def, $key) => [
                'key' => $key,
                'description' => $def['description'],
                'type' => $def['type'],
                'value' => (string) PlatformSetting::get($key),
                'options' => self::ALLOWED_VALUES[$key] ?? null,
            ])->values(),
            'promotions' => Promotion::orderBy('id')->get(['id', 'code', 'name', 'type', 'duration_hours', 'is_active']),
        ]);
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        abort_unless(array_key_exists($key, PlatformSetting::DEFAULTS) && ! in_array($key, self::EXCLUDED, true), 404);
        $def = PlatformSetting::DEFAULTS[$key];
        $value = trim((string) $request->validate(['value' => ['required', 'string', 'max:500']])['value']);

        $valid = match ($def['type']) {
            'int' => ctype_digit($value) && (int) $value <= 1000000,
            'decimal' => (bool) preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value),
            'bool' => in_array($value, ['true', 'false'], true),
            default => ! isset(self::ALLOWED_VALUES[$key]) || in_array($value, self::ALLOWED_VALUES[$key], true),
        };
        if (! $valid) {
            throw ValidationException::withMessages(['value' => 'Valor inválido para este parámetro.']);
        }

        DB::transaction(function () use ($key, $def, $value) {
            $setting = PlatformSetting::firstOrNew(['key' => $key], ['type' => $def['type'], 'description' => $def['description']]);
            $old = $setting->exists ? $setting->value : $def['value'];
            $setting->value = $value;
            $setting->save();
            $this->audit->record('setting.updated', $setting, [$key => $old], [$key => $value]);
        });

        return back()->with('success', 'Parámetro actualizado.');
    }

    public function updatePromotion(Request $request, Promotion $promotion): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:8760'],
            'is_active' => ['required', 'boolean'],
        ], [], ['name' => 'nombre', 'duration_hours' => 'duración']);

        DB::transaction(function () use ($promotion, $data) {
            $old = $promotion->only(['name', 'duration_hours', 'is_active']);
            $promotion->update($data);
            $this->audit->record('promotion.updated', $promotion, $old, $promotion->only(['name', 'duration_hours', 'is_active']));
        });

        return back()->with('success', 'Promoción actualizada. Su precio en créditos se edita en Tarifas.');
    }
}
