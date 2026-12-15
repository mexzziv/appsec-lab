# Lab 01 · Multi-tenant breaker

> ⚠️ **App intencionalmente vulnerable.** Solo escucha en `127.0.0.1`. No la expongas a internet.

Un SaaS de punto de venta mínimo (Laravel 12) en el que varios negocios (*tenants*) comparten aplicación y base de datos, aislados por una columna `tenant_id` y un *global scope*. Este patrón es muy común y falla de formas sutiles.

Los cuatro fallos reproducen **clases de hallazgos reales** del pentest al [Cliente A](../../casos/), en código nuevo y con datos ficticios. Los nombres, endpoints y modelos de este lab no coinciden con los del cliente.

## Escenario

| Actor | Tenant | Rol |
|---|---|---|
| Alice | `acme` (abarrotes) | admin, víctima |
| Gabriel | `globex` (farmacia) | admin, víctima |
| **Mallory** | `evilcorp`, su propia cuenta de prueba gratuita | admin, **atacante** |
| **Mallory (cajera)** | `globex` | cajera, **atacante** con poco privilegio |

Los tokens tienen la forma `{tenant}::{secreto}` y están en `src/database/seeders/DatabaseSeeder.php`.

## Vulnerabilidades

| ID | Severidad | Clase | Endpoint |
|---|---|---|---|
| V1 | 🟠 Alta (8.5) | Contexto de tenant sin resolver: el scope no filtra (CWE-639) | `GET /api/orders` |
| V2 | 🟠 Alta (8.5) | Job en cola sin contexto de tenant (CWE-668) | `POST /api/exports` |
| V3 | 🟠 Alta (7.7) | IDOR: modelo sin aislamiento (CWE-639) | `GET /api/conversations/{id}/messages` |
| V4 | 🟠 Alta (8.5) | Escalada de privilegios entre tenants con `exists:` (CWE-269) | `PATCH /api/team/role` |

El análisis completo, con CVSS, prueba de concepto y corrección, está en [`REPORTE.md`](REPORTE.md).

## Uso

```bash
# 1. Levantar en modo vulnerable
docker compose up -d --build --wait app worker

# 2. Explotar
python3 exploits/exploit.py          # → 4/4 vulnerabilidades explotables

# 3. Aplicar las correcciones y volver a probar
LAB_MODE=fixed docker compose up -d --force-recreate --wait app worker
python3 exploits/exploit.py          # → 0/4

# 4. Tests de regresión (prueban ambos modos)
docker run --rm --entrypoint php appsec-lab/multi-tenant-breaker artisan test --do-not-cache-result

docker compose down -v
```

Cada vulnerabilidad tiene un test en modo `vulnerable`, que demuestra que el exploit funciona, y otro en modo `fixed`, que demuestra que la corrección lo bloquea: `src/tests/Feature/TenantIsolationTest.php`.

## Dónde mirar en el código

| Archivo | Qué contiene |
|---|---|
| `src/app/Lab/TenantScope.php` | Raíz de V1 y V2: sin tenant, el scope no filtra. La corrección falla cerrado (`1 = 0`) |
| `src/app/Http/Middleware/ResolveTenant.php` | V1: token sin prefijo o con prefijo ajeno |
| `src/app/Jobs/ExportOrdersJob.php` | V2: el worker es otro proceso, así que el tenant tiene que viajar con el job |
| `src/app/Models/Conversation.php` | V3: modelo que "olvidó" el trait de tenant |
| `src/app/Http/Controllers/LabController.php` | V4: `exists:users,id` valida contra la tabla cruda |

La app es un *overlay* sobre `laravel/laravel` que se instala dentro del `Dockerfile`; no necesitas PHP en tu equipo.
