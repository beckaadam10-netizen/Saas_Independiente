# Guía para agentes

- Leer `docs/BUSINESS_RULES.md` antes de tocar cualquier cosa relacionada con créditos, Premium o contrataciones.
- Nunca escribir precios, tarifas, paquetes ni duraciones en el código: se leen de las tablas configurables.
- Los créditos se modifican solo a través del servicio de billetera (transacción, `lockForUpdate`, idempotencia, saldo nunca negativo, libro de movimientos de solo inserción).
- Los controladores son delgados: validación en Form Requests, autorización en Policies y en `role:`, reglas en Services.
- El dueño de cada registro sale de `$request->user()`; nunca de un `user_id` enviado por el navegador.
- La interfaz, los mensajes y los textos van en español (Bolivia). El dinero se muestra como `Bs 1.234,56`.
- Las pruebas usan MySQL (`metaline_marketplace_test`). Correr `php artisan test` y `npm run build` antes de dar algo por terminado.
- Trabajar por fases (`docs/DEVELOPMENT_PLAN.md`), cada una con pruebas y documentación.
