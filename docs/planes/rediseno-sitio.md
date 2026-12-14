# Plan: rediseño del sitio con el concepto del local

Rama: fase-5-fotos

## 1. Evaluación del sitio actual (2026-12-11)

### Lo que funciona

- Información útil arriba: el horario es lo primero en el inicio.
- Buenos metadatos en el inicio: canonical, Open Graph, JSON-LD de bar, sitemap.
- El menú tiene filtros por categoría y precios claros en quetzales.
- `index.html` no usa JavaScript y tiene una CSP estricta.
- Pesa poco: la portada ocupa 292 KB.

### Problemas

| # | Área | Problema | Impacto |
|---|------|----------|---------|
| P1 | Identidad | Las dos páginas parecen de negocios distintos: el inicio es negro con Arial y cajas grises; el menú es azul marino y dorado, con Permanent Marker y Nunito | No hay marca reconocible |
| P2 | Concepto | Nada del sitio transmite el local: murales fluorescentes bajo luz negra, techo y barra de caña, luces de colores, rock | El sitio no vende la experiencia |
| P3 | Marca | Aparecen "Mono Loçrio", "Mono Locrio" y "Mono Locrio Snack Bar"; no hay logo, solo un mono dibujado a mano en el menú | Confunde y resta confianza |
| P4 | Primera pantalla (móvil) | La portada es una franja de 150 px y no hay botones de acción a la vista ("Ver menú", "Cómo llegar") | Se pierde a quien solo mira el inicio |
| P5 | Menú | Los productos se dibujan con JavaScript: sin JS la página queda vacía y Google lo lee peor | SEO y robustez |
| P6 | Menú | Los nombres largos se cortan con "…" en móvil (p. ej. "Cubetazo de 6 Cervezas Monte Carlo") | No se lee qué es |
| P7 | Menú | Sin descripciones ni fotos: "Polvo de Bruja" o "Tóxica" no dicen qué llevan | No ayuda a pedir; desaprovecha los tragos de la casa |
| P8 | Fotos | Solo hay una foto del local (la portada; `20250122_203040.jpg` es su original de 3,8 MB) | No hay con qué construir una galería |
| P9 | Idioma | Solo español, en Panajachel, con mucho turismo extranjero | Se pierde a quien busca en inglés |
| P10 | Técnica | Google Fonts desde fuera, sin favicon, sin `robots.txt`, sin página 404, sin imágenes WebP/AVIF | Rendimiento, privacidad, acabado |
| P11 | Accesibilidad | Los filtros del menú no anuncian cuál está activo (`aria-pressed`) | Lectores de pantalla |
| P12 | Contenido | La agenda era inventada (se quitó en el PR #4) | Lección: el sitio no debe mostrar nada que no confirme el dueño |

## 2. Concepto propuesto: "Luz negra"

Sale del local, no de una plantilla:

- **Fondo:** casi negro con tinte violeta, como el local con las luces apagadas.
- **Acentos neón:** magenta, verde UV y cian, los colores de los murales bajo luz negra. El amarillo
  dorado del menú actual se mantiene como color de precios y botones, por continuidad.
- **Textura cálida:** un toque de caña o madera (borde o fondo sutil) que recuerda el techo y la barra.
- **Tipografía:** títulos con una fuente de cartel de rock, más una fuente de texto legible. Ambas se
  sirven desde el propio sitio (licencia OFL) para mantener la CSP y no depender de Google.
- **Efectos:** brillo neón sutil en títulos y botones, nada que parpadee; con
  `prefers-reduced-motion` no hay ninguna animación.
- **Tono:** cercano y rockero, en frases cortas. Sin promesas que el local no cumpla.

Antes de tocar el sitio se aprueba una **maqueta** (fase 1) para ver el concepto sin riesgo.

## 3. Decisiones del dueño

| # | Decisión | Opciones | Recomendación |
|---|----------|----------|---------------|
| D1 | Nombre oficial | "Mono Loçrio" / "Mono Locrio" | **Mono Loçrio** en todo lo visible; "Mono Locrio" solo en metadatos, para que Google lo encuentre de las dos formas |
| D2 | Eslogan y posicionamiento | a) "Bar de rock en Panajachel"; b) "Rock, tragos de la casa y noches en vivo"; c) otro | **a + una línea de apoyo**: "Rock todas las noches. Música en vivo algunas fechas: síguenos para enterarte." Es cierto y no compromete fechas |
| D3 | Eventos en vivo | a) fechas en el sitio; b) solo enlace a Instagram | **b**: una fecha publicada y no actualizada vuelve a ser información falsa (P12) |
| D4 | Idioma | Solo español / español + inglés | **Español + inglés**, si puedes revisar los textos en inglés |
| D5 | Fotos | Tomar 6–8 fotos nuevas / seguir con la única que hay | **Fotos nuevas**: barra, 2–3 cócteles de la casa, un plato, un mural de cerca, la entrada desde la calle y, si hay, una noche en vivo. Con el móvil basta, de noche y sin flash |
| D6 | Logo | Hay logo oficial / usar el letrero de la pared / solo tipografía | Si existe, usarlo vectorizado; si no, **logotipo solo tipográfico** por ahora |
| D7 | Descripciones del menú | Sí, para los tragos de la casa / no | **Sí**, solo para los propios (Mono Locrio, Tóxica, Polvo de Bruja, Cute Mango, Overol…): una línea por trago, escrita por ti |

## 4. Diseño de cada página

### Inicio (`index.html`), pensado primero para móvil

1. **Portada a pantalla completa:** foto del local con capa oscura, nombre, eslogan (D2) y dos botones:
   "Ver menú" y "Cómo llegar".
2. **Horario:** "Miércoles a domingo · 8 p. m. a 1 a. m." en grande, con lunes y martes cerrado.
3. **El lugar:** tres rasgos con ícono (rock todas las noches · tragos de la casa · música en vivo
   ocasional).
4. **Galería:** 4–6 fotos (depende de D5).
5. **Tragos de la casa:** 3–4 destacados con precio y un enlace al menú completo.
6. **Ubicación:** dirección, botón a Google Maps y mapa. El mapa se muestra con una imagen fija y solo
   carga Google al tocarlo, por rendimiento y privacidad.
7. **Redes:** Instagram y Facebook, con "Escríbenos por mensaje para reservar".

### Menú (`Menu.html`)

- Mismo sistema visual que el inicio: comparten un solo `css/estilos.css`.
- **Productos escritos en el HTML**, no generados con JS: funciona sin JS, Google lo lee y la CSP
  estricta del inicio vale también aquí. Los precios siguen en un único lugar: la lista del HTML.
- **Navegación por categorías con anclas** (chips que llevan a cada sección) en lugar de filtros con JS.
- Los nombres largos pasan a dos líneas en lugar de cortarse; el precio queda alineado a la derecha.
- Tragos de la casa con su descripción (D7) y una marca de "de la casa".
- JSON-LD de tipo `Menu` para que Google pueda mostrar el menú.

### Común

- Favicon y logo (D6), `robots.txt`, página 404 con el mismo estilo.
- Imágenes en AVIF/WebP con JPEG de respaldo y tamaños por pantalla (`<picture>`, `srcset`).
- Si hay inglés (D4): `/en/` con las mismas páginas, `hreflang` y un selector de idioma.

## 5. Fases (cada una es un PR; el sitio funciona en todo momento)

| Fase | Contenido | Depende de |
|------|-----------|------------|
| 0 | Limpieza: `20250122_203040.jpg` fuera de la publicación, favicon desde el logo, comentario viejo del menú, nombre unificado (D1). Sin `robots.txt`: ver Decisiones | D1 |
| 1 | **Maqueta del concepto** (una página aparte, no publicada) con colores, tipografías, portada y una sección del menú, para aprobar | D2 |
| 2 | Sistema visual: `css/estilos.css` con variables (colores, espacios, tipos), fuentes propias, CSP actualizada | Fase 1 aprobada |
| 3 | Nuevo inicio | Fase 2 |
| 4 | Nuevo menú en HTML estático, con anclas y descripciones | Fase 2, D7 |
| 5 | Fotos y galería | D5 |
| 6 | Versión en inglés | D4 |
| 7 | Pulido: 404, JSON-LD del menú, mapa con carga al tocar, revisión de Lighthouse | — |

Las fases 0 y 1 se pueden hacer ya. La 5 depende solo de que lleguen las fotos y puede ir en paralelo.

## 6. Criterios de aceptación

1. CI en verde en cada PR (HTML válido, sin enlaces rotos, tests de hooks).
2. Lighthouse en móvil ≥ 90 en Rendimiento, Accesibilidad, Buenas prácticas y SEO, en las dos páginas.
3. La primera carga del inicio pesa menos de 500 KB.
4. Legible y sin cortes a 360 px y a 1280 px; los nombres del menú no se truncan.
5. Contraste AA (4,5:1) en todo el texto, incluido el neón sobre fondo oscuro.
6. Sin JavaScript ni recursos de otros dominios, salvo el mapa al tocarlo; la CSP lo refleja.
7. Ningún dato visible que el dueño no haya confirmado (precios, horario, eventos, descripciones).
8. El horario sigue sincronizado en sus cuatro sitios (ver `.claude/CLAUDE.md`).

## 7. Riesgos

- **Información inventada** (ya pasó con la agenda): todo texto nuevo lo da o lo aprueba el dueño
  antes del PR.
- **El neón puede cansar o ilegibilizar:** se usa solo en acentos; el texto largo va en tonos claros
  neutros.
- **Inglés sin mantenimiento:** si un precio cambia en español y no en inglés, uno de los dos miente.
  Si se hace la fase 6, el menú en inglés tiene que salir de la misma lista de productos (por ejemplo,
  con un script que genere las dos páginas, revisado en el CI).
- **Fotos de baja calidad** estropean el diseño más que no tenerlas: si no llegan, se rediseña con la
  portada actual y las texturas.

## Estado

- Hecho: evaluación y plan; D1, D2 y D6 decididas; fase 0 completa (PR #5 y rama `fase-0-favicon`).
- Hecho: maqueta de la fase 1 en `docs/maqueta/` (rama `fase-1-maqueta`), revisada a 360 y 1280 px con
  capturas de Edge headless. Paleta con contraste AA comprobado (mínimo: magenta sobre panel, 6,0:1).
- Hecho: fases 2 y 3 juntas (rama `fase-2-3-inicio`): `css/estilos.css`, fuentes propias en `fonts/`, nuevo
  inicio sin estilos en línea y CSP con `style-src 'self'; font-src 'self'`. Se unen porque una hoja de estilos
  sin página que la use no se puede revisar. Fusionadas en `main` (PR #9 y #10).
- Fase 4 fusionada (PR #12 y #13).
- Fase 6 fusionada (PR #14): `en/index.html` y `en/Menu.html`; el generador escribe los dos menús.
- Fase 7 fusionada y publicada (PR #15). Comprobado en producción: `/no-existe` y `/en/a/b` devuelven
  la 404 con estilo; el mapa se despliega y se ve (dueño, en el navegador). Contenido: `404.html` bilingüe; mapa dentro de un
  `<details>`; enlace de idioma con `title` en vez de `aria-label` (Lighthouse avisaba de que el nombre
  accesible "English" no contiene el texto visible "EN"). Lighthouse móvil en local, antes → después:
  inicio 676 KB y 17 peticiones externas → 222 KB y 0; las cuatro páginas con 100 en las cuatro
  categorías. Avisos que quedan y no se tocan: compresión y caché (los pone GitHub Pages) y logo de la
  cabecera mayor de lo que se muestra (unos 15 KB).
- Fase 5 fusionada y publicada (PR #17): galería con las fotos del local, portada y `og:image` nuevas.
  Rediseño completo (fases 0–7).
- Antes, fase 4 (rama `fase-4-menu`, sale de `fase-2-3-inicio`): menú sin JavaScript generado desde
  `datos/menu.json`, chips con anclas, marca "De la casa", JSON-LD `Menu` y CSP como la del inicio.
  Las descripciones de los tragos de la casa se añaden en `datos/menu.json` cuando lleguen.

## Decisiones

| Fecha | Decisión | Motivo | Quién |
|-------|----------|--------|-------|
| 2026-12-11 | "Música en vivo" se mantiene: es cierta, aunque ocasional | Respuesta del dueño | Dueño |
| 2026-12-13 | D1: "Mono Loçrio" en todo lo visible (también el cóctel); "Mono Locrio" solo en metadatos | Aprobada la recomendación | Dueño |
| 2026-12-13 | D2: eslogan "Tu rincón de rock en Panajachel"; se aplica en la maqueta (fase 1) y el nuevo inicio, no antes. `title` y `description` siguen con "bar de rock en Panajachel" por SEO | Respuesta del dueño | Dueño |
| 2026-12-13 | `20250122_203040.jpg` se queda en el repo hasta que haya foto nueva, pero se excluye de la publicación en `_config.yml` | El dueño cambiará la foto más adelante | Dueño |
| 2026-12-13 | Acentos del menú corregidos: Tóxica, Jägerbomb, José Cuervo, Bacardí | Aprobado por el dueño | Dueño |
| 2026-12-13 | Sin `robots.txt` | Los buscadores solo lo leen en la raíz del dominio (`monolocrio.github.io/robots.txt`), no en `/Ubicanos/` | Claude |
| 2026-12-13 | D6: hay logo oficial (plátano pixel art con bocadillo musical, "MONO LOÇRIO" a brocha, "SNACK BAR", amarillo neón sobre negro). Solo existe en JPG de 1536×556 reescalado | El dueño lo envió | Dueño |
| 2026-12-13 | El concepto "Luz negra" se ajusta al logo: el amarillo neón pasa a color principal; magenta, verde UV y cian quedan como acentos secundarios. Permanent Marker es candidata para títulos (se parece al rótulo) | Coherencia con la marca existente | Dueño (aprobado) |
| 2026-12-13 | Favicon (32 px) e ícono de Apple (180 px) recortados del logo, sin el bocadillo; enlazados con `<link>` porque `/favicon.ico` de la raíz no es de este sitio | Sin original vectorial, la cuadrícula del pixel art no se pudo reconstruir limpia | Claude |
| 2026-12-13 | Letra de títulos: A · Permanent Marker (Apache 2.0, no OFL); texto en Nunito (OFL). Ambas servidas desde `fonts/` con su licencia | Elección del dueño en la maqueta | Dueño |
| 2026-12-13 | Fondo de todas las páginas negro o casi negro (`#0b0b0d`), sin el tinte violeta de la maqueta | Pedido del dueño | Dueño |
| 2026-12-13 | Logo: no hay original; se usa el JPG convertido a WebP (560 y 1120 px), fundido con `mix-blend-mode: screen` | El dueño no tiene otra versión | Dueño |
| 2026-12-13 | `img/portada.jpg` sustituida por `portada-800.webp` y `portada-1600.webp` | Peso de la primera carga | Claude |
| 2026-12-13 | Captación: redes subidas en el inicio (botón de Instagram en la portada, ícono en la cabecera, sección de redes justo tras el horario con texto visible) y bloque de redes en el menú. Va en `fase-2-3-inicio` para no resolver conflictos dos veces | Respuesta del dueño | Dueño |
| 2026-12-13 | El `h1` del inicio pasa de imagen a logo + eslogan en texto ("Tu rincón de rock en Panajachel"); logo al lado del texto desde 900 px, apilado en móvil | Pedido del dueño (SEO) | Dueño |
| 2026-12-13 | Sin dominio propio por ahora (presupuesto cero) | Respuesta del dueño | Dueño |
| 2026-12-13 | D3: las fechas de música en vivo se anuncian solo en Instagram. Botón de portada "Música en vivo: síguenos en Instagram"; subtítulo "Tragos de la casa, buena comida y música en vivo" | Documento de contexto del dueño | Dueño |
| 2026-12-13 | Redes en orden fijo, con texto visible: Instagram (principal, botón relleno), Facebook, Google Maps, TripAdvisor ("Opiniones en TripAdvisor"). Las cuatro en `sameAs` del JSON-LD | Documento de contexto del dueño | Dueño |
| 2026-12-13 | **Sustituye a las dos filas anteriores:** el cliente elige su canal, ninguna red es principal. Cabecera con 4 íconos iguales (Facebook, Instagram, Google Maps, TripAdvisor); portada solo con "Ver menú" y "Cómo llegar"; sección "Encuéntranos" con 4 botones iguales; "El lugar" dice "Algunas noches hay música en vivo. Síguenos en tu red favorita para enterarte."; en el menú, el mismo bloque con "Etiquétanos o déjanos tu opinión donde prefieras"; TripAdvisor también en inglés ("Reviews on TripAdvisor") | Pedido del dueño | Dueño |
| 2026-12-13 | JSON-LD con `geo` 14.7418022, -91.1583347 | Documento de contexto del dueño | Dueño |
| 2026-12-13 | Sección "El lugar" con texto de Claude a partir de los datos del documento del dueño (sin murales ni caña, no confirmados). Revisar en el PR antes de fusionar | Pedido del dueño | Claude (pendiente de visto bueno) |
| 2026-12-13 | EXIF quitado de `20250122_203040.jpg` (tenía GPS, fecha y modelo del móvil) sin recomprimir; el resto de imágenes no tenía metadatos. El historial de git conserva la versión con EXIF | Documento de contexto del dueño | Dueño |
| 2026-12-13 | Botón "Déjanos una reseña en Google" queda fuera hasta que el dueño saque el enlace desde su ficha | Solo el dueño tiene acceso a la ficha | Dueño |
| 2026-12-13 | D7 parcial: "la mayor parte son tragos de la casa, salvo tequila, cuba libre, etc.". Lista exacta pendiente de confirmar (ver Pendientes) | Respuesta del dueño | Dueño |
| 2026-12-13 | **D7:** tragos de la casa = Tóxica, Banana Gin Pink, Orgasmo, Purple Gin, Sky Blue Mary, Polvo de Bruja, Overol, Mono Loçrio, Cute Mango y Mojito Sex (versión de la casa del mojito). El resto de cócteles no son de la casa. Descripciones de una línea: siguen pendientes | Respuesta del dueño | Dueño |
| 2026-12-13 | **D4:** sí hay versión en inglés (fase 6), generada de la misma lista de productos (ver Riesgos) | Respuesta del dueño | Dueño |
| 2026-12-13 | **D5:** fotos pendientes; el dueño aún tiene que tomarlas | Respuesta del dueño | Dueño |
| 2026-12-13 | `priceRange` = "Q10 - Q175" (del producto más barato, Mineral, Coca Cola y 7 UP, al combo más caro, Cubetazo Monte Carlo), tomado de `PRODUCTS` de `Menu.html` | El dueño confirma que el menú está actualizado | Dueño (dato) / Claude (rango completo) |
| 2026-12-13 | Botón "Déjanos una reseña en Google" en "Cómo llegar", con `https://g.page/r/CZ60KGyq7GYmEBM/review`. El ID decodificado coincide con el CID de la ficha (2767159237768950942) | El dueño dio el enlace | Dueño |
| 2026-12-13 | Fase 4: productos y precios en una lista única, `datos/menu.json`; `herramientas/generar-menu.php` escribe la lista y el JSON-LD de `Menu.html` entre marcadores y el CI falla si no está regenerado. Sustituye a "productos escritos a mano en el HTML" (sección 4) porque con inglés (D4) habría dos listas de precios. No cambia la escala E1 del ADR: PHP sin dependencias y la salida se commitea | Dueño eligió "lista única" frente a "dos páginas a mano" | Dueño |
| 2026-12-13 | Menú: chips fijos bajo la cabecera con desplazamiento lateral en móvil; orden de categorías y productos sin cambios; título "Nuestro menú" (antes "Nuestro Menú") y enlace "Horario y ubicación" en lugar de repetir el horario | Hallazgos de la revisión del 2026-12-13 | Claude |
| 2026-12-13 | Kit de marca para redes fuera del repositorio, en `C:\Users\ADMIN\Documents\MonoLocrio-marca` (los PNG no son del sitio y engordarían el historial). Solo usa datos ya confirmados en el sitio | Pedido del dueño; carpeta según recomendación | Dueño |
| 2026-12-13 | Fase 6 después de fusionar la fase 4 (necesita su generador), en rama nueva desde `main` | La 5 espera fotos; evitar rebasar sobre una rama en revisión | Dueño |
| 2026-12-13 | Fase 6: inicio y menú en `/en/`, con `hreflang` y selector de idioma en las dos páginas. El horario pasa a vivir también en la versión inglesa (se actualizan las invariantes de `.claude/CLAUDE.md`) | Aprobada la recomendación | Dueño |
| 2026-12-13 | Fase 6: nombres propios de productos (cócteles, marcas) sin traducir; se traducen categorías y platos genéricos con un campo opcional `nombre_en` en `datos/menu.json`, y sin él se usa el nombre en español | Aprobada la recomendación | Dueño |
| 2026-12-13 | Fase 6: Claude traduce los textos ya aprobados en español, sin añadir datos; el dueño da el visto bueno en el PR antes de fusionar | Aprobada la recomendación | Dueño |
| 2026-12-13 | Fase 6, detalles: selector "EN"/"ES" como último enlace de la cabecera (cabe a 360 px; en inglés el enlace es "Directions" por ancho); `hreflang` es/en/x-default (x-default = español) en las cuatro páginas; `og:locale:alternate`; mismo `@id` del bar en el JSON-LD de las dos versiones; el mapa incrustado no cambia. `descripcion_en` es obligatoria si un producto tiene `descripcion`, para que el inglés no se quede atrás en silencio. Productos de nombre dudoso (Octavos Preparados, XL Preparado, Quetzalteca Preparada, Cimarrona, Levanta Muertos, Mollejitas) quedan en español hasta que el dueño diga | Valores por defecto; no inventar traducciones | Claude |
| 2026-12-13 | "Preparado" = el licor (octavo de Quetzalteca o XL) con una bebida que combina con su sabor → en inglés "Mixed Octavos", "Mixed Quetzalteca", "Mixed XL". "Levanta Muertos" es una expresión guatemalteca: nombre propio, sin traducir. Cimarrona y Mollejitas siguen en español | Explicación del dueño | Dueño (significado) / Claude (traducción) |
| 2026-12-13 | **Sustituye a la fila de "El lugar":** la sección pasa a "Acerca de nosotros" ("About us") con el texto del dueño (origen del proyecto, rock, escenario abierto a nuevas bandas). La versión inglesa la traduce Claude y se revisa en el PR #14 | Texto del dueño | Dueño |
| 2026-12-13 | Textos en inglés de la fase 6 aprobados (PR #14) | Visto bueno del dueño | Dueño |
| 2026-12-14 | Fase 5: 7 fotos del dueño (13-12-2026). Galería tras "Acerca de nosotros" con 6 (barra, gato y botella, pasillo, mural del mono, mesas con gorila, gorila de cerca); fuera la otra de la barra, casi igual. Portada y `og:image` pasan al mural del mono. Sin crédito al muralista por ahora (la firma no se pudo confirmar) | Aprobada la recomendación | Dueño |
| 2026-12-14 | Fotos convertidas a WebP con GD (sin EXIF: las originales llevaban GPS); los originales no entran al repo. Se borra `20250122_203040.jpg` porque la portada ya no sale de ella | Aprobada la recomendación | Dueño |
| 2026-12-14 | Levanta Muertos también es de la casa (marca "De la casa" / "House special"; sigue en "Sin Alcohol", sin cambiar de categoría) | Pedido del dueño | Dueño |
| 2026-12-13 | Fase 7, mapa: el iframe va dentro de un `<details>` cerrado ("Ver mapa" / "Show map"); sin JavaScript, el navegador no lo descarga hasta abrirlo. CSP sin cambios | Aprobada la recomendación | Dueño |
| 2026-12-13 | Fase 7, 404: una sola `404.html` bilingüe (GitHub Pages solo usa la de la raíz del proyecto), con URLs absolutas porque se sirve en cualquier ruta. Texto: "Esta página no existe" / "This page doesn't exist"; "Puede que el enlace esté mal escrito o que la página ya no esté." / "The link may be mistyped or the page may have moved."; botones "Ir al inicio", "Ver menú" / "Home", "Menu". `noindex` y fuera de `sitemap.xml` | Aprobada la propuesta | Dueño |
| 2026-12-13 | Protección de `main`: la configura el dueño en la web (exigir PR y los tres checks, sin aprobaciones) | Sin `gh` en el equipo | Dueño |
| 2026-12-13 | Ramas ya fusionadas borradas en local y en GitHub (comprobado antes que su contenido estaba en `main`) | Aprobada la recomendación | Dueño |
| 2026-12-14 | Galería sin carrusel (cuadrícula estática); no se vuelve a proponer | Solo fue una propuesta; el dueño la descartó | Dueño |
| 2026-12-13 | Facebook pasa a `https://www.facebook.com/monolocrio/` (nombre de usuario nuevo) en las cuatro páginas: cabecera, botón de redes y `sameAs` del JSON-LD. `docs/maqueta/` no se toca (histórica, no se publica) | Pedido del dueño | Dueño |

## Hallazgos de la revisión del 2026-12-13

- El menú solo enlaza al inicio desde el pie y no muestra horario ni dirección → cabecera común con
  "Menú" y "Cómo llegar" en la fase 2/3; en el menú, enlace al horario en lugar de repetirlo (el horario
  ya vive en cuatro sitios).
- `Menu.html` no tiene CSP y los filtros fijan `top:70px` aunque la cabecera cambie de alto → se
  resuelve con el menú estático (fase 4).
- "Snack Bar" en la cabecera del menú, a 0,68 rem: ilegible en móvil.

## Pendientes

En espera del dueño (no se vuelven a preguntar; él avisa):

- D7: descripciones de una línea de los 11 tragos de la casa.

Cerrados:

- Facebook: el dueño creó el nombre de usuario; el sitio usa `https://www.facebook.com/monolocrio/`
  (antes `profile.php?id=100089814626063`).
- Archivo original del logo: no hay vectorial ni versión con fondo transparente. Lo más grande es
  `recursos/logo.jpg` (1536×556) del kit de marca, de donde ya salen `img/logo-*.webp`. Se queda así.
- Enlace de TripAdvisor (`https://www.tripadvisor.com/Attraction_Review-g292008-d34871437`): comprobado
  por el dueño en el navegador. TripAdvisor responde 403 a los clientes automáticos.
- Protección de `main` (2026-12-14): ruleset con PR obligatorio sin aprobaciones, los checks "Validar
  HTML", "Enlaces rotos" y "Tests de hooks", sin force push y sin borrado. Comprobado con la API pública
  (`/repos/monolocrio/Ubicanos/rules/branches/main`).
