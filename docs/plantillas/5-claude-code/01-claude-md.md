## 1. `.claude/CLAUDE.md` (núcleo)

Secciones, en este orden y sin relleno:

- **Estado**: etapa y qué hallazgos son críticos en ella. En desarrollo, la deuda de operación
  (producción, monitoreo, CD) no es crítica; las vulnerabilidades sí, siempre. Escala del proyecto y
  de cada módulo con escala mayor (Parte 2).
- **Stack**: una línea con versiones.
- **Comandos**: bloque con los de "Datos del proyecto".
- **Invariantes (no negociables)**: viñetas cortas; cada una nombra el *punto único* que la hace cumplir
  (servicio, método, enum). `<!-- DOMINIO -->` hasta que te las dé. Incluye las genéricas:
  - Las reglas de negocio lanzan una excepción de dominio propia; nunca atrapar la excepción base genérica.
  - Autorización centralizada (un punto por recurso: policy, guard, middleware o el equivalente del
    stack), nunca en vistas ni plantillas.
  - Valores enumerados en enums, no en listas literales.
  - Los campos de estado no se aceptan desde la entrada del usuario (asignación masiva o binding
    automático); solo el servicio los escribe.
  - Toda FK real con `ON DELETE` explícito; una columna nueva usada en filtros lleva backfill en la misma migración.
  - SQL crudo solo con bindings.
- **Terminado significa**: tests en verde, estilo limpio, análisis estático sin errores nuevos, E2E si
  hay UI (en qué anchos se revisa), sin secretos en el código ni en la configuración del agente.
- **Dónde está el detalle**: reglas por capa → `.claude/rules/<capa>.md`; módulos → `docs/arquitectura/`;
  porqués → `docs/adr/`; planes → `docs/planes/`; negocio → `docs/contexto/memoria/MEMORY.md`
  (consultarlo antes de asumir algo del negocio; lo aprobado en plan mode se copia a `docs/planes/`).
  "Lee el archivo del módulo antes de modificarlo."
- **Forma de trabajo**: resumen de la sección 10 y del criterio de flujo (Parte 1, 1.5) en ≤ 12
  líneas (reformular antes de actuar, formato
  de entrega, autonomía con verificado/no verificado, buscar antes de repetir, lectura dirigida,
  decisiones al plan en el momento, releer tras compactar, `/cerrar-sesion`, proponer `/error-caro`).
- **Convenciones**: límite de líneas por archivo (p. ej. 300) y por método (p. ej. 40), con trinquete;
  comentarios solo para el *porqué* no obvio; docblocks de una línea; salida escapada por defecto.

**Reglas por capa** (`.claude/rules/<capa>.md`, F-52): frontmatter `paths` con los patrones de la capa
(los toma del perfil), título `# Reglas — <capa>`, una línea que apunte a `docs/arquitectura/` y
`docs/adr/`, y secciones temáticas con viñetas imperativas (Transacciones y bloqueo, Autorización,
Validación, Migraciones…). El porqué va en un ADR enlazado. Se prefieren a un `CLAUDE.md` por carpeta
porque todas viven bajo `.claude/`, que ya es archivo de control, y no ensucian las carpetas de código.
Se cargan al tocar un archivo que casa y se pierden en la compactación hasta el siguiente toque: lo que
deba sobrevivir siempre va en el CLAUDE.md núcleo. `@imports` organizan, pero no reducen contexto.

**Política AGENTS.md** (F-51): si otros agentes usan el repositorio, `AGENTS.md` es la fuente canónica
de lo común y `.claude/CLAUDE.md` empieza con `@AGENTS.md` y añade solo lo propio de Claude Code; sin
el import, Claude Code ignora `AGENTS.md` en silencio cuando existe un CLAUDE.md. Si no hay otros
agentes, no se crea `AGENTS.md`. El test de registro falla si existen los dos sin el import.
