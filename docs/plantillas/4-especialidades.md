# Parte 4 · Skills por especialidad

Los skills de ciclo de vida del adaptador siguen el flujo de 1.5. Estos encapsulan los estándares de cada
especialidad y se cargan **solo cuando la tarea toca sus archivos** (por patrón de rutas) o cuando un
rol los pide. Cada uno: qué estándar aplica, reglas cortas que apuntan a su fuente (principio 1), un
ejemplo de salida esperada y su criterio de terminado. Se crean solo los que el proyecto use.

| Skill | Se activa con | Cubre |
|-------|---------------|-------|
| `estandar-frontend` | Vistas, componentes, estilos | Accesibilidad WCAG 2.2 AA, estados vacío/carga/error, salida escapada, i18n, rendimiento percibido |
| `estandar-backend` | Servicios, controladores, dominio | Puntos únicos, excepciones de dominio, transacciones, idempotencia, validación en el borde |
| `estandar-datos` | Migraciones, modelos, consultas | Migraciones reversibles, índices para filtros nuevos, backfill, bloqueo, máquina de estados (E2+) |
| `estandar-apis` | Contratos, rutas públicas, eventos, mensajes | OpenAPI/AsyncAPI/JSON Schema, versionado, errores estándar, paginación, compatibilidad |
| `estandar-seguridad` | Autenticación, autorización, datos personales, entradas externas | ASVS por escala, amenazas STRIDE, secretos, registro sin datos sensibles |
| `estandar-infra` | CI, despliegue, contenedores, servidor de pruebas | SHA fijado, mínimos privilegios, snapshots y rollback, entornos separados |
| `estandar-analitica` (E3) | ETL, modelos dimensionales, reportes | Idempotencia, reprocesos, linaje, dimensiones lentas, reconciliación |
| `comunicacion` | Textos visibles, mensajes de commit y PR, documentación | Tono, mensajes de error útiles, plantilla de PR, changelog |

Un skill de especialidad no repite el estándar completo: resume lo verificable y enlaza la fuente.
Supera 500 líneas → se parte o se mueve material a archivos de referencia del mismo directorio.
