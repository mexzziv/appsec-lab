# AppSec Lab

Laboratorio de **seguridad de aplicaciones** de Iván Márquez, desarrollador backend que se está especializando en AppSec y DevSecOps.

Cada laboratorio reproduce **una clase de vulnerabilidad que encontré en sistemas de clientes**, en código nuevo y con datos ficticios. Incluye:

- una app vulnerable que corre con un solo comando de Docker;
- un exploit automatizado;
- la corrección, que se activa con `LAB_MODE=fixed`;
- tests de regresión que prueban **los dos modos**;
- un reporte con formato profesional: CVSS, CWE, impacto y remediación.

> ⚠️ Lee [AVISO.md](AVISO.md) antes de usar cualquier cosa de este repo.

## Laboratorios

| # | Laboratorio | Tema | Estado |
|---|---|---|---|
| 01 | [Multi-tenant breaker](labs/01-multi-tenant-breaker/) | Fugas de datos entre tenants en un SaaS Laravel: scope sin contexto, jobs en cola, IDOR, `exists:` | ✅ |
| 02 | Reglas Semgrep para Laravel multi-tenant | Detectar automáticamente en CI los patrones del lab 01 | 🔜 |
| 03 | SSRF en webhooks y DNS rebinding | Guardia de URLs con IP fijada (*pinning*) | 🔜 |
| 04 | Pipeline DevSecOps | gitleaks · Semgrep · Trivy · ZAP baseline · SBOM | 🔜 |
| 05 | Inyección de fórmulas en exportaciones CSV | CWE-1236 | 🔜 |
| 06 | Detección en un homelab Linux | Wazuh, reglas propias y post-mortems de incidentes | 🔜 |

## Write-ups

- [`writeups/portswigger/`](writeups/portswigger/): PortSwigger Web Security Academy
- [`writeups/hackthebox/`](writeups/hackthebox/): solo máquinas retiradas

## Plantillas

- [`plantillas/reporte-pentest.md`](plantillas/reporte-pentest.md): reporte completo
- [`plantillas/hallazgo.md`](plantillas/hallazgo.md): un hallazgo individual

## Casos de clientes

Los laboratorios salen de trabajo real para clientes, publicado **de forma anónima**: [`casos/`](casos/).

- **Cliente A**, SaaS de punto de venta multi-tenant: pentest interno con 10 hallazgos corregidos (fugas entre tenants, IDOR, escalada de privilegios y lógica de negocio) y diseño de controles (SSRF, inyección de fórmulas, LLM, hardening, PCI DSS SAQ-A).
- **Cliente B**, plataforma para proveedores de internet: arquitectura multi-tenant que falla cerrado, passkeys y auditoría con datos sensibles redactados.
