# AppSec Lab

Laboratorio de **seguridad de aplicaciones** de Iván Márquez, desarrollador backend que se está especializando en AppSec y DevSecOps.

Cada laboratorio reproduce **una clase de vulnerabilidad que encontré en sistemas de clientes**, en código nuevo y con datos ficticios. Incluye:

- una app vulnerable que corre con un solo comando de Docker;
- un exploit automatizado;
- la corrección, que se activa con `LAB_MODE=fixed`;
- tests de regresión que prueban **los dos modos**;
- un reporte con formato profesional: CVSS, CWE, impacto y remediación.

> ⚠️ Lee [AVISO.md](AVISO.md) antes de usar cualquier cosa de este repo.

## Cómo está hecho: Claude Code y verificación humana

Este repo se construye con **Claude Code** como equipo de agentes. Yo defino el alcance, las reglas y los criterios de aceptación; los agentes implementan, y **nada se publica sin verificación**:

- **`CLAUDE.md` con reglas de confidencialidad:** el agente no puede usar nombres, código ni datos de clientes; solo reproduce *clases* de fallas con datos ficticios.
- **Test en ambos modos:** cada vulnerabilidad tiene un test que demuestra que el exploit funciona (`vulnerable`) y otro que demuestra que la corrección lo bloquea (`fixed`). El CI corre los dos más el exploit de punta a punta.
- **Revisión manual de lo que la IA propone:** por ejemplo, los CVSS iniciales del lab 01 (9.6) estaban mal; al recalcularlos dan 8.5 y así quedaron en el reporte.
- **Transparencia:** los commits hechos con ayuda del agente llevan `Co-Authored-By: Claude`.

El mismo enfoque, con servidores MCP, subagentes y skills propios, está en [Pulso MX](https://github.com/mexzziv/pulso-mx).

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
