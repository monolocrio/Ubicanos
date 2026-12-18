# Plan: diseño moderno sobre la identidad actual

Rama: menu-de-la-casa

(PR A en `diseno-moderno`, fusionado en el #20.)

Sale del análisis del 2026-12-18 (diseño frente a tendencias actuales). Se mantiene la paleta del local
(variables de `css/estilos.css`, ningún color nuevo) y la esencia de las fotos: el mural del mono tiene que
verse en la portada.

## Alcance

Dos PR:

- **A · visual (esta rama):** portada (1), composición (2), brillo neón (3), "Encuéntranos" compacto (5),
  microinteracciones (7), franja de la semana (8), logo mitigado (10) y CSS moderno (`text-wrap`,
  `@view-transition`, `backdrop-filter`).
- **B · menú (rama aparte, desde `main` tras fusionar A):** sección "De la casa" al principio (9).

Fuera: logo duplicado en móvil (4), estado activo y desvanecido de los chips (6), íconos fuera de la
cabecera (11), animaciones al desplazar.

## Decisiones

| Fecha | Decisión | Motivo | Quién |
|-------|----------|--------|-------|
| 2026-12-18 | Logo: no se redibuja; en la portada de escritorio se muestra más pequeño (360 px) para que no se note lo blando del JPG | No hay original vectorial; un calco saldría peor | Dueño |
| 2026-12-18 | "De la casa": los 10 cócteles de la casa pasan a esa sección (primera del menú) y salen de "Cócteles"; Levanta Muertos sigue en "Sin Alcohol" con su marca | Ningún producto repetido y se respeta la decisión del 2026-12-14 | Dueño |
| 2026-12-18 | Franja de la semana: "Lu Ma Mi Ju Vi Sá Do" / "Mon Tue Wed Thu Fri Sat Sun", Mi–Do encendidos; el texto "Miércoles a domingo" se queda. La franja es `aria-hidden` (repite el texto). El horario pasa a vivir en diez sitios (`.claude/CLAUDE.md` actualizado) | Elección del dueño | Dueño |
| 2026-12-18 | Se incluyen `text-wrap: balance/pretty`, `@view-transition` y cabecera con `backdrop-filter` | Aprobado | Dueño |
| 2026-12-18 | Orden del inicio: portada → Horario y Cómo llegar (tarjetas lado a lado desde 760 px) → Encuéntranos → Acerca de nosotros (texto + foto) → Galería | Para poner las dos tarjetas juntas, "Cómo llegar" sube; la información práctica queda arriba | Claude |
| 2026-12-18 | La foto de la barra pasa de la galería a "Acerca de nosotros"; la galería queda con 5 fotos | Repetir la misma foto en la misma página se ve descuidado | Claude (revisar en el PR) |
| 2026-12-18 | Acentos de las tarjetas: cian en Horario (ya es el color del dato grande) y magenta en Cómo llegar, como línea superior fina | Colores de los murales, solo en acentos | Claude |
| 2026-12-18 | Nombre en inglés de la sección: "House specials" (id `de-la-casa`) | Propuesta de Claude; el dueño respondió "listo". Confirmar en el PR | Dueño |
| 2026-12-18 | En una sección donde todo es de la casa, el generador no repite la marca "De la casa"; los productos conservan `"casa": true` en `datos/menu.json` | Sería redundante en cada línea; el dato sigue en la fuente | Claude |
| 2026-12-18 | Con 10 categorías, en escritorio (desde 960 px) los chips bajan a una segunda fila en lugar de desplazarse de lado; margen de salto de 124 px | A 1280 px el último chip quedaba oculto y el ancho cambia con el idioma | Claude |

## Estado

- PR A fusionado (#20), CI en verde.
- PR B (`menu-de-la-casa`): 10 cócteles de la casa en la sección "De la casa", la primera del menú; 43 productos, los mismos que antes (comprobado comparando con `HEAD`).
