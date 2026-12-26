# Plan de desarrollo

Cada fase se entrega con pruebas automáticas y documentación. No se avanza con pruebas fallidas.

| Fase | Contenido | Documento | Estado |
|---|---|---|---|
| 1 | Arquitectura, autenticación, roles, auditoría | ARCHITECTURE, BUSINESS_RULES, SECURITY (base) | ✅ |
| 2 | Usuarios y perfiles, CV, experiencia, certificaciones, portafolio | DATABASE | ✅ |
| 3 | Categorías y especialidades administrables | DATABASE | ✅ |
| 4 | Geolocalización, zonas de atención, disponibilidad | GEOLOCATION | ✅ |
| 5 | Solicitudes y ofertas | HIRING_FLOW | ✅ |
| 6 | Contrataciones (confirmación y cobro único) | HIRING_FLOW | ✅ |
| 7 | Billetera y libro de créditos | CREDIT_SYSTEM | ✅ |
| 8 | Recargas por QR ("Ya pagué") y aprobación | CREDIT_SYSTEM | ✅ |
| 9 | Plan Anual Premium | PREMIUM_PLAN | ✅ |
| 10 | Promociones y motor de posicionamiento | BUSINESS_RULES | ✅ |
| 11 | Panel administrativo, verificaciones, reseñas, reclamos, notificaciones | API | ✅ |
| 12 | Reportes financieros y comerciales | BUSINESS_RULES | ✅ |
| 13 | Pruebas integrales (concurrencia, privacidad, aislamiento) | DEVELOPMENT_PLAN | ✅ |
| 14 | Despliegue (Docker, VPS, respaldos) | DEPLOYMENT | ✅ (preparado, sin desplegar) |

Nota de orden: la billetera (F7) se implementa antes de activar el cobro de la contratación (F6), que depende de ella.

## Fase 13: pruebas integrales

- **Concurrencia real** (`tests/Feature/Integration/ConcurrencyTest`): procesos PHP en paralelo (`Process::concurrently`) contra la base de pruebas.
  - Seis cobros simultáneos con saldo para dos: exactamente dos pasan, el saldo queda en 0 y el libro cuadra.
  - Cinco cobros con la misma clave: un solo cobro.
  - Cuatro confirmaciones simultáneas de una contratación: una sola contratación y un solo cobro.
  - Usa las sondas `test:debit-probe` y `test:confirm-probe`, que existen solo con `APP_ENV=testing`.
- **Recorrido completo por HTTP** (`EndToEndTest`): registro, perfil, recarga y aprobación, solicitud, contraoferta, elección, confirmación, trabajo, calificaciones y reporte. Incluye un barrido de privacidad y aislamiento: un extraño de cada rol recibe 403 o 404 en cada recurso privado, y nunca se filtran teléfono, correo ni dirección (ni en las notificaciones).
- **Recorrido visual** con datos de demostración (`php artisan db:seed --class=DemoSeeder`): se revisaron la solicitud vista por el profesional, el mapa, Cerca de mí y los reportes. Se corrigieron el resaltado doble en el menú, un eje con decimales para conteos y un texto contable engañoso sobre los créditos en circulación.
