# AppSec Lab

Portafolio público de seguridad de aplicaciones. Idioma: español de México.

- Cada lab vive en `labs/NN-nombre/` con: `src/` (overlay sobre el framework, se instala en el Dockerfile), `exploits/`, `README.md` y `REPORTE.md`.
- Toda vulnerabilidad se conmuta con `LAB_MODE=vulnerable|fixed` y tiene test en **ambos** modos.
- Los proyectos privados se tratan como clientes con identidad protegida: Cliente A (SaaS de punto de venta), Cliente B (plataforma para proveedores de internet). Nunca publicar sus nombres, el de la organización ni el de sus personas, ni código, rutas, clases, issues, commits, fechas exactas o datos. Solo se reproducen *clases* de fallas, en código nuevo y con datos ficticios.
- Las apps se publican únicamente en `127.0.0.1`; los exploits se niegan a correr contra otros hosts.
- No hay PHP en el host: todo corre en Docker (`docker run --rm --entrypoint php appsec-lab/<lab> artisan test`).
- Laravel: `artisan serve` no pasa variables de entorno como `LAB_MODE` al servidor hijo; usar `php -S`.
