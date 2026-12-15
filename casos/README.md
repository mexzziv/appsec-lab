# Casos de clientes (anonimizados)

Trabajo de seguridad hecho para clientes reales. Por confidencialidad **no se publican nombres, código, infraestructura, fechas exactas ni datos**. Solo se describen la clase de problema, el enfoque y el resultado, y las técnicas se reproducen en los [laboratorios](../labs/) con código nuevo.

---

## Cliente A · SaaS de punto de venta multi-tenant

**Contexto.** Plataforma en producción que da servicio a varios comercios con aplicación y base de datos compartidas, más clientes móviles y web.

**Trabajo realizado.** Pentest interno de caja blanca, autorizado por el cliente y limitado a un entorno local de desarrollo, como paso previo a una auditoría externa.

**Resultado.** 10 hallazgos, todos corregidos y con tests de regresión.

| Severidad | Clase de hallazgo | Reproducido en |
|---|---|---|
| 🔴 | Fuga de datos entre tenants en procesos en segundo plano | [Lab 01 · V2](../labs/01-multi-tenant-breaker/) |
| 🔴 | Fuga de datos entre tenants por contexto de tenant sin resolver | [Lab 01 · V1](../labs/01-multi-tenant-breaker/) |
| 🔴 | IDOR en mensajería con clientes finales | [Lab 01 · V3](../labs/01-multi-tenant-breaker/) |
| 🟠 | Escalada de privilegios entre tenants por validación sin aislamiento | [Lab 01 · V4](../labs/01-multi-tenant-breaker/) |
| 🟠 | Suplantación administrativa sin restricción de tenant | — |
| 🟠 | Lógica de negocio: reembolsos sin tope contra el total real | 🔜 |
| 🟠 | Lógica de negocio: montos negativos por descuentos sin tope | 🔜 |
| 🟡 | Cambio de contraseña sin revocar otras sesiones | — |
| 🟡 | Falla funcional en el login con segundo factor | — |
| 🟢 | Secreto de segundo factor serializable (defensa en profundidad) | — |

**Controles diseñados y documentados para el cliente:**
- protección SSRF en webhooks configurables por el usuario, con defensa contra DNS rebinding;
- neutralización de inyección de fórmulas en exportaciones CSV y Excel;
- guía de seguridad para funciones con LLM: prompt injection y fuga de datos;
- política CORS, higiene de logs y revisión de SQL crudo;
- protección contra bots y scraping;
- checklist de hardening para producción y alcance de cumplimiento PCI DSS SAQ-A.

---

## Cliente B · Plataforma de gestión para proveedores de internet

**Contexto.** SaaS multi-tenant para la operación comercial y técnica de proveedores de internet.

**Trabajo realizado.** Diseño de seguridad desde la arquitectura:
- aislamiento con **una base de datos por tenant**, que **falla cerrado** si no hay contexto de tenant;
- resolución del tenant antes de la autenticación;
- autenticación con **passkeys**, sin registro administrativo público ni credenciales precargadas;
- **bitácora de auditoría** con *before/after*, en la que contraseñas, tokens y datos de contacto se redactan de forma recursiva;
- secretos técnicos cifrados en reposo y ocultos al serializar;
- runbooks de respaldo, restauración y respuesta a incidentes.
