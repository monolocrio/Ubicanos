# Mono Loçrio · sitio web

## Estado

- **En producción.** GitHub Pages publica `main` en `https://monolocrio.github.io/Ubicanos/`: todo
  push a `main` es un despliegue. Nunca push directo a `main`; todo cambio va por rama + PR.
- Escala **E1** (sitio estático, sin datos ni usuarios). Alcance y omisiones:
  `docs/adr/2026-12-11-alcance-e1.md`.
- Críticos siempre: enlaces rotos, HTML inválido, datos visibles incorrectos (precios, horario,
  dirección), publicar archivos que no son del sitio, romper la CSP de `index.html`.

## Stack

HTML5, CSS y JavaScript sin dependencias. Único paso de generación: la lista del menú
(`herramientas/generar-menu.php`, PHP sin librerías); el resultado se commitea. GitHub Pages (Jekyll por defecto; `_config.yml`
decide qué se publica). Hooks en PHP 8.3 (Laragon).

## Comandos

```
php -S localhost:8000                                   # servidor local, desde la raíz
npx --yes html-validate@11.28.0 index.html Menu.html en/index.html en/Menu.html 404.html   # validar HTML
php tests/Hooks/guardia-comandos-test.php               # tests del hook
php herramientas/generar-menu.php                       # regenerar los dos menús tras cambiar datos/menu.json
```

Enlaces rotos: solo en el CI (`lycheeverse/lychee-action`).

## Invariantes (no negociables)

- Los **datos visibles** (precios, productos, horario, agenda, dirección, redes) solo cambian cuando
  el dueño lo pide; nunca se inventan ni se "corrigen" por cuenta propia.
- **El horario vive en diez sitios**, cinco en `index.html` y cinco en `en/index.html`, y cambian
  juntos: texto visible, franja de la semana (`.semana`, días con clase `abierto`), `meta description`,
  `og:description` y `openingHoursSpecification` del JSON-LD.
- **Dos idiomas:** cada página en español tiene su par en `en/` (mismas secciones, `hreflang` en las
  dos). Un texto visible que cambia en una cambia en la otra; el inglés lo aprueba el dueño.
- **Los productos y categorías** viven solo en `datos/menu.json` (`nombre_en`/`descripcion_en` para el
  inglés). La lista de `Menu.html` y `en/Menu.html` (y su JSON-LD) se genera con
  `herramientas/generar-menu.php`: no se edita a mano entre los marcadores `<!-- menu:...:inicio/fin -->`.
  El CI falla si no están regenerados.
- **URLs absolutas** con la base `https://monolocrio.github.io/Ubicanos/` en `canonical`, `og:*`,
  JSON-LD y `sitemap.xml`. Una página nueva entra en `sitemap.xml` (salvo `404.html`, con `noindex` y
  solo URLs absolutas); `lastmod` se actualiza al cambiar el contenido.
- **CSP de todas las páginas**: `script-src 'none'`. No se añade JavaScript ni recursos de otros dominios
  sin actualizar la CSP en el mismo cambio.
- **Solo se publica el sitio.** `docs/`, `tests/`, `CLAUDE.md`, `AGENTS.md` y `README.md` quedan
  fuera por `_config.yml` (lo que empieza por punto, como `.claude/`, ya lo excluye Jekyll); un archivo nuevo que no sea del sitio se añade a `exclude`.
- El local **no tiene teléfono**: no se añade ninguno.
- Imágenes en `img/`; la de Open Graph mide 1200×630.

## Terminado significa

- html-validate sin errores y tests del hook en verde (local); CI en verde en el PR.
- Revisado en el servidor local a 360 px y a 1280 px de ancho.
- Si cambió un dato repetido, cambió en todos sus sitios (ver Invariantes).
- Sin secretos ni rutas personales en el código ni en `.claude/`.

## Dónde está el detalle

- Porqués → `docs/adr/`. Plan de la rama → `docs/planes/<tema>.md` (línea `Rama: <rama>`).
- Plantilla del marco → `docs/plantillas/README.md` (se lee por partes, nunca entera).

## Forma de trabajo

- Solicitud no trivial (más de un archivo, ambigua o con entregable): reformula en 3–5 líneas (qué
  entendiste, entregable y formato, qué queda fuera, qué se reutiliza) y espera confirmación.
- Lo que tiene un valor por defecto convencional lo decides y lo dices en una línea; pregunta solo lo
  que es del dueño (texto visible, precios, trade-offs) o lo irreversible. Preguntas en una ronda,
  con opciones y recomendación.
- No crees archivos que no se pidieron.
- Antes de proponer, busca si ya se hizo o decidió (`docs/planes/`, `docs/adr/`, `git log --grep`).
- Lectura dirigida: Grep/Glob y luego el rango que importa; nunca carpetas enteras.
- Cada decisión va al plan de la rama en el momento. Tras compactar, relee el plan y los archivos.
- Al entregar, separa lo verificado (con el comando que lo prueba) de lo no verificado.

## Convenciones

- Español en textos, documentación y commits.
- HTML con sangría de 4 espacios en `index.html` y 2 en `Menu.html` (se respeta la de cada archivo).
- Comentarios solo para el porqué no obvio.
- Texto que viene de datos se inserta escapado (`textContent`), no con `innerHTML`, en código nuevo.
