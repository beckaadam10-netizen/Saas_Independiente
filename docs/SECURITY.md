# Seguridad

## Implementado (Fase 1)

- Roles `client`, `professional`, `admin` con el middleware `role:` en cada área. `role` no es asignable en masa, y el registro web solo permite cliente o profesional.
- Administradores creados solo por consola, con contraseña de 12 caracteres como mínimo, y auditados.
- Suspensión de cuentas: la sesión se cierra en la siguiente petición.
- Límite de intentos: login (plantilla de Laravel), registro y verificación de correo (6 por minuto).
- Auditoría de solo inserción: el modelo impide editar o borrar sus filas.

## Reglas para las fases siguientes

- El dueño de un registro siempre se toma de la sesión. Policies en cada recurso, con 404 para registros ajenos (protección contra IDOR).
- Créditos: solo el servicio de billetera los modifica, en una transacción con `FOR UPDATE`, con clave de idempotencia y nunca con saldo negativo. Ningún saldo enviado por el navegador se toma como válido.
- Privacidad: antes de la confirmación, los profesionales solo ven una ubicación aproximada del cliente.
- Archivos: validación de tipo y tamaño de imágenes; los comprobantes de pago en un disco privado.
- Producción: HTTPS obligatorio y respaldos diarios de la base de datos.
