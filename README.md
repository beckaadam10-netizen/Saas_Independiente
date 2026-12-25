# Metaline Servicios

Marketplace de servicios para Bolivia: los clientes publican lo que necesitan con un presupuesto, los profesionales cercanos aceptan ese monto o hacen su oferta, y el cliente elige a quién contratar. Metaline.dev solo conecta a las partes; el pago del servicio se hace directamente entre ellas.

## Requisitos

PHP 8.2+, Composer, Node 20+, MySQL 8 o MariaDB 10.4+.

## Instalación local

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
# Crear las bases metaline_marketplace y metaline_marketplace_test
php artisan migrate
php artisan db:seed --class=CatalogSeeder   # catálogo inicial
php artisan db:seed --class=PricingSeeder   # tarifas iniciales en créditos
php artisan app:create-admin admin@tu-dominio.com
npm run dev   # en otra terminal: php artisan serve
```

## Pruebas

```bash
php artisan test   # usa la base metaline_marketplace_test
```

## Documentación

Ver [docs/](docs/): reglas de negocio, arquitectura, seguridad y plan de desarrollo.
