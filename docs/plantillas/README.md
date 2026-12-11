# Marco de trabajo con agentes de IA: núcleo universal + adaptador Claude Code

> **Versión 4.1 (2026-12-11).** Incorpora las pruebas de plataforma en Windows nativo con Claude Code
> 2.1.345: F-05, F-17 y F-55 confirmados; F-58 no concluyente, así que `Workflow` queda en `deny` y se
> recomienda `disableWorkflows` hasta probarlo.
>
> **Versión 4 (2026-12-11).** Aplica los hallazgos R-01..R-20 de la revisión independiente de la v3
> (`informes/revision-independiente-v3-2026-12-11.md`): vías de ejecución y lectura que los hooks no
> veían (Monitor, búsquedas por shell), barrera de secretos por plataforma con su variante degradada en
> Windows nativo, `disableSkillShellExecution`, lista oficial de rutas protegidas, flujo de revisión
> ejecutable, test rojo primero, auditoría fuera del espacio de trabajo y plantilla partida en archivos.
> Sigue siendo una plantilla reutilizable: no fija stack ni sistema operativo. Necesita su propia
> revisión independiente (principio 13) antes de usarse en un proyecto real.

## Cómo usar este archivo (presupuesto de contexto)

1. **En el repositorio la plantilla vive partida** en `docs/plantillas/` (carpeta de control), un archivo
   por parte, para que ninguna lectura cargue el conjunto (principio 10):

   | Archivo en `docs/plantillas/` | Contenido | Cuándo se lee |
   |------------------------------|-----------|---------------|
   | `README.md` | Este índice | Al empezar |
   | `0-arranque.md` | Modo, datos del proyecto, primer mensaje | Se pega |
   | `1-nucleo.md` | Fundamentos, principios, roles, flujo, adopción gradual | Siempre, al inicio |
   | `2-escalas.md` | Perfiles de escala E1–E3 | Al fijar la escala y en cada plan |
   | `3-normas.md` | Normas como reglas verificables | Fase G, auditoría completa, planes E2/E3 |
   | `4-especialidades.md` | Skills por especialidad | Fase C |
   | `5-claude-code/NN-<sección>.md` | Adaptador Claude Code: un archivo por sección, con el número de la sección (`00-mapa`, `00-estructura`, `01-claude-md` … `10-disciplina` … `15-criterio-aceptacion`) | Solo la sección que pide la fase |
   | `anexo-claude-code.md` | Hechos de la plataforma (F-NN) | Solo al verificar o en modo B |

   Este archivo único es la **fuente de edición**; la carpeta se obtiene con
   `herramientas/partir_plantilla.py` (Python, solo librería estándar; cualquier script equivalente
   sirve) partiéndolo por los
   encabezados de primer nivel (`# Parte …`, `# Anexo …`) y, dentro de la Parte 5, por los de segundo
   nivel (`## …`). Si se edita la carpeta, se regenera el
   único, o al revés, nunca los dos a mano.
2. En la primera sesión pega **solo `0-arranque.md`** (o, en este archivo, desde "Parte 0" hasta
   "Fin de la Parte 0").
3. El agente lee el resto **por partes**, según la tabla. Nunca carga la carpeta entera.

Otra herramienta de agente (otro editor, otro CLI): se reutilizan las Partes 0–4 tal cual y se escribe
un adaptador equivalente a la Parte 5 con su "Mapa del núcleo".
