<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Specialty;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Catálogo inicial. Idempotente: no duplica si ya existe. Administración puede editarlo después. */
class CatalogSeeder extends Seeder
{
    private const CATALOG = [
        ['Electricidad', 'zap', ['Instalaciones domiciliarias', 'Tableros eléctricos', 'Iluminación']],
        ['Plomería', 'droplets', ['Reparación de fugas', 'Instalación sanitaria', 'Destape de cañerías']],
        ['Construcción', 'hard-hat', ['Obra gruesa', 'Remodelaciones']],
        ['Albañilería', 'brick-wall', ['Muros y revoques', 'Pisos y cerámica']],
        ['Pintura', 'paint-roller', ['Pintura de interiores', 'Pintura de exteriores']],
        ['Carpintería', 'hammer', ['Muebles a medida', 'Puertas y ventanas']],
        ['Cerrajería', 'key-round', ['Apertura de puertas', 'Cambio de chapas']],
        ['Limpieza', 'sparkles', ['Limpieza de hogar', 'Limpieza de oficinas']],
        ['Jardinería', 'trees', ['Mantenimiento de jardines', 'Poda']],
        ['Mecánica', 'wrench', ['Mecánica automotriz', 'Mecánica de motos']],
        ['Tecnología', 'cpu', ['Soporte técnico', 'Desarrollo de software']],
        ['Reparación de computadoras', 'laptop', ['Reparación de laptops', 'Instalación de software']],
        ['Redes y cámaras', 'cctv', ['Cableado de redes', 'Cámaras de seguridad']],
        ['Transporte', 'truck', ['Fletes', 'Transporte de carga']],
        ['Mudanzas', 'package', ['Mudanzas locales', 'Embalaje']],
        ['Belleza', 'scissors', ['Peluquería', 'Manicure y pedicure', 'Maquillaje']],
        ['Fotografía', 'camera', ['Fotografía de eventos', 'Fotografía de productos']],
        ['Eventos', 'party-popper', ['Organización de eventos', 'Catering']],
        ['Abogados', 'scale', ['Derecho civil', 'Derecho laboral', 'Derecho familiar']],
        ['Contadores', 'calculator', ['Contabilidad para negocios', 'Declaraciones de impuestos']],
        ['Arquitectos', 'drafting-compass', ['Diseño de planos', 'Dirección de obra']],
        ['Ingenieros', 'ruler', ['Ingeniería civil', 'Ingeniería eléctrica']],
        ['Consultores', 'briefcase', ['Consultoría empresarial', 'Marketing']],
        ['Educación', 'graduation-cap', ['Clases particulares', 'Idiomas']],
    ];

    public function run(): void
    {
        foreach (self::CATALOG as $order => [$name, $icon, $specialties]) {
            $category = Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'icon' => $icon, 'sort_order' => $order]);
            foreach ($specialties as $specialty) {
                Specialty::firstOrCreate(['category_id' => $category->id, 'name' => $specialty]);
            }
        }
    }
}
