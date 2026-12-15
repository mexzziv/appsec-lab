# Reporte de pruebas de penetración · Lab 01 Multi-tenant breaker

| | |
|---|---|
| **Objetivo** | API REST multi-tenant (Laravel 12), instancia local `127.0.0.1:8000` |
| **Tipo** | Caja gris: credenciales de un tenant atacante y acceso al código |
| **Fecha** | 2026-12-15 |
| **Autor** | Iván Márquez |
| **Alcance** | Solo `/api/*` del laboratorio. Fuera de alcance: DoS e infraestructura |

## Resumen ejecutivo

Un atacante que **solo necesita abrir una cuenta gratuita** puede leer los pedidos, exportaciones y conversaciones con clientes de **todos los negocios** de la plataforma, y además convertirse en administrador de otro negocio donde tenga una cuenta de bajo privilegio.

Los cuatro hallazgos vienen de la misma suposición equivocada: **"si no hay tenant en contexto, no pasa nada"**. Las correcciones convierten esa suposición en *fallar cerrado*: sin tenant no se devuelve ningún dato.

| ID | Hallazgo | CVSS 3.1 | Severidad |
|---|---|---|---|
| V1 | Bypass de aislamiento con token sin prefijo de tenant | 8.5 | Alta |
| V2 | Exportación asíncrona con datos de todos los tenants | 8.5 | Alta |
| V3 | IDOR en conversaciones de clientes | 7.7 | Alta |
| V4 | Escalada de privilegios entre tenants | 8.5 | Alta |

---

## V1 · Bypass de aislamiento con token sin prefijo de tenant

**CVSS:** `AV:N/AC:L/PR:L/UI:N/S:C/C:H/I:L/A:N`: **8.5** · **CWE-639**

**Descripción.** El middleware `ResolveTenant` autentica al usuario solo con la parte secreta del token. Si el token no trae el prefijo `{tenant}::`, la petición sigue adelante **sin tenant en contexto**, y `TenantScope` en ese caso no agrega ningún filtro. Variante: con el prefijo de otro tenant (`globex::<secreto de Mallory>`) se acepta el tenant ajeno sin comprobar que el usuario pertenezca a él.

**Prueba de concepto.**
```bash
curl -s -H 'Authorization: Bearer mallory-demo-token' http://127.0.0.1:8000/api/orders
# → pedidos de acme, globex y evilcorp
```

**Impacto.** Lectura de todos los datos financieros de la plataforma.

**Corrección.**
- El prefijo de tenant es obligatorio.
- El `tenant_id` del usuario debe coincidir con el del tenant resuelto; si no, responde 403.
- Defensa en profundidad: `TenantScope` sin tenant agrega `1 = 0` (falla cerrado).

---

## V2 · Exportación asíncrona con datos de todos los tenants

**CVSS:** `AV:N/AC:L/PR:L/UI:N/S:C/C:H/I:L/A:N`: **8.5** · **CWE-668**

**Descripción.** `POST /api/exports` encola `ExportOrdersJob`. El worker de la cola es **otro proceso**: el tenant que el middleware fijó en la petición HTTP no existe ahí, y el job no lo lleva consigo. Dentro del worker, `Order::all()` devuelve los pedidos de todos los tenants y el CSV queda guardado en la exportación del atacante.

**Prueba de concepto.** `POST /api/exports` con el token legítimo de Mallory, y después `GET /api/exports/{id}`: el CSV incluye filas con `tenant_id` 1 y 2.

**Por qué los tests normales no lo detectan.** Con `QUEUE_CONNECTION=sync`, que es lo habitual en tests, el job corre dentro de la misma petición y sí "ve" el tenant. El test de este laboratorio usa la cola `database` y limpia el contexto antes de ejecutar el worker, igual que en producción.

**Corrección.**
- El `tenantId` se serializa en el job y se restaura en `handle()`.
- Un job sin tenant se rechaza.
- El contexto se limpia en `finally` para no contaminar el siguiente job del mismo worker.

---

## V3 · IDOR en conversaciones de clientes

**CVSS:** `AV:N/AC:L/PR:L/UI:N/S:C/C:H/I:N/A:N`: **7.7** · **CWE-639**

**Descripción.** El modelo `Conversation` no aplica `TenantScope`. Con IDs secuenciales, cualquier usuario autenticado lee conversaciones de otros negocios, incluidos el teléfono, la dirección y el RFC de sus clientes.

**Prueba de concepto.** `GET /api/conversations/1/messages` con el token de Mallory devuelve la conversación de Acme.

**Corrección.** El modelo usa `BelongsToTenant`, y una conversación ajena responde 404, no 403, para no confirmar que existe.

**Recomendación adicional.** Agregar una regla de análisis estático que falle en CI si un modelo con columna `tenant_id` no usa el trait. Ese será el siguiente laboratorio.

---

## V4 · Escalada de privilegios entre tenants

**CVSS:** `AV:N/AC:L/PR:L/UI:N/S:C/C:L/I:H/A:N`: **8.5** · **CWE-269**

**Descripción.** `PATCH /api/team/role` valida `user_id` con `exists:users,id`. Esa regla consulta la **tabla cruda**, sin pasar por ningún scope, y `User` es global por diseño porque el login necesita buscar usuarios antes de conocer el tenant. Así, el admin de *cualquier* tenant puede cambiar el rol de *cualquier* usuario.

**Cadena de ataque.**
1. Mallory abre un tenant gratuito (`evilcorp`) y queda como admin ahí.
2. Con ese token promueve su cuenta de **cajera en Globex** a `admin`.
3. Ahora administra la farmacia de la víctima. También podría degradar al dueño real.

**Corrección.**
- `Rule::exists('users', 'id')->where('tenant_id', <tenant actual>)` responde 422 si el usuario es de otro tenant.
- Revisión general: toda regla `exists:`/`unique:` sobre un modelo con `tenant_id` debe llevar el filtro de tenant.

---

## Lecciones generales

1. **Fallar cerrado.** La ausencia de contexto de seguridad nunca debe significar "sin restricciones".
2. **El contexto no cruza procesos solo.** Colas, schedulers, comandos y websockets necesitan propagar el tenant de forma explícita.
3. **La validación del framework no conoce tu modelo de seguridad.** `exists:` y `unique:` consultan la BD directamente.
4. **Tests de seguridad con dos tenants reales.** Un test con un solo tenant no puede detectar una fuga entre tenants.
