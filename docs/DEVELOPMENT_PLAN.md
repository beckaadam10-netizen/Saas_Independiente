# Plan de desarrollo

Cada fase se entrega con pruebas automáticas y documentación. No se avanza con pruebas fallidas.

| Fase | Contenido | Documento | Estado |
|---|---|---|---|
| 1 | Arquitectura, autenticación, roles, auditoría | ARCHITECTURE, BUSINESS_RULES, SECURITY (base) | ✅ |
| 2 | Usuarios y perfiles, CV, experiencia, certificaciones, portafolio | DATABASE | Pendiente |
| 3 | Categorías y especialidades administrables | DATABASE | Pendiente |
| 4 | Geolocalización, zonas de atención, disponibilidad | GEOLOCATION | Pendiente |
| 5 | Solicitudes y ofertas | HIRING_FLOW | Pendiente |
| 6 | Contrataciones (confirmación y cobro único) | HIRING_FLOW | Pendiente |
| 7 | Billetera y libro de créditos | CREDIT_SYSTEM | Pendiente |
| 8 | Recargas con comprobante y aprobación | CREDIT_SYSTEM | Pendiente |
| 9 | Plan Anual Premium | PREMIUM_PLAN | Pendiente |
| 10 | Promociones y motor de posicionamiento | BUSINESS_RULES | Pendiente |
| 11 | Panel administrativo | API | Pendiente |
| 12 | Reportes financieros y comerciales | — | Pendiente |
| 13 | Pruebas integrales (concurrencia, privacidad, aislamiento) | — | Pendiente |
| 14 | Despliegue (Docker, VPS, respaldos) | — | Pendiente |

Nota de orden: la billetera (F7) se implementa antes de activar el cobro de la contratación (F6), que depende de ella.
