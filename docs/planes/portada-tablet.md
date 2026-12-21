# Plan: portada en tablet vertical y móvil bajito

Rama: portada-tablet

Sale del análisis de la portada del 2026-12-20, con capturas a 360×640, 375×667, 390×844, 430×932, 768×1024,
820×1180, 1024×1366, 1024×768, 1280×800 y 1920×1080. Solo CSS (`css/estilos.css`); ningún texto ni dato visible.

## Problemas

- **Tablet vertical de 801 px o más (820×1180, 1024×1366):** recibía el diseño de escritorio. La foto a toda
  altura y pegada a la derecha solo enseñaba el letrero "Locrio"; el mono quedaba bajo el texto y el degradado.
- **Móvil bajito (360×640, 375×667):** con la foto al 75 % de la portada, el logo tapaba la cara del mono.

## Decisiones

| Fecha | Decisión | Motivo | Quién |
|-------|----------|--------|-------|
| 2026-12-20 | El diseño de escritorio de la portada exige `min-aspect-ratio: 1/1` además de `min-width: 801px`; las tablets verticales usan el de móvil | El de móvil ya se veía bien a 768×1024 | Dueño |
| 2026-12-20 | Con `max-width: 800px` y `max-height: 700px`: foto al 55 % de alto, degradado opaco desde el 55 % y logo a `min(240px, 70vw)` | La cara queda por encima del logo | Dueño |

## Estado

- [x] Cambios en `css/estilos.css`, revisados con capturas en las diez resoluciones (español e inglés).
- [x] html-validate sin errores; tests del hook en verde.
- [x] PR #22 abierto; CI en verde (enlaces, HTML, tests de hooks).
