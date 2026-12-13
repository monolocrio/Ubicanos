<?php
// Escribe la lista de productos de Menu.html a partir de datos/menu.json (única fuente de precios).
//
//   php herramientas/generar-menu.php              actualiza Menu.html
//   php herramientas/generar-menu.php --comprobar  sale con error si Menu.html no está al día (CI)
//
// Solo toca lo que hay entre los marcadores <!-- menu:...:inicio --> y <!-- menu:...:fin -->;
// el resto de la página se edita a mano.

declare(strict_types=1);

const BASE_URL = 'https://monolocrio.github.io/Ubicanos/';

$raiz      = dirname(__DIR__);
$rutaDatos = "$raiz/datos/menu.json";
$rutaHtml  = "$raiz/Menu.html";
$comprobar = in_array('--comprobar', $argv, true);

function fallar(string $mensaje): never
{
    fwrite(STDERR, "generar-menu: $mensaje\n");
    exit(1);
}

function e(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ---------- Leer y validar los datos ----------
$datos = json_decode((string) file_get_contents($rutaDatos), true);
if (!is_array($datos) || !isset($datos['categorias']) || !is_array($datos['categorias'])) {
    fallar('datos/menu.json no es JSON válido o le falta "categorias".');
}

$ids = [];
foreach ($datos['categorias'] as $i => $cat) {
    $donde = "categoría #" . ($i + 1);
    if (!is_string($cat['id'] ?? null) || !preg_match('/^[a-z0-9-]+$/', $cat['id'])) {
        fallar("$donde: \"id\" debe ser minúsculas, números y guiones.");
    }
    if (isset($ids[$cat['id']])) fallar("$donde: id repetido \"{$cat['id']}\".");
    $ids[$cat['id']] = true;
    if (!is_string($cat['nombre'] ?? null) || trim($cat['nombre']) === '') fallar("$donde: falta \"nombre\".");
    if (!is_array($cat['productos'] ?? null) || $cat['productos'] === []) fallar("$donde: no tiene productos.");

    foreach ($cat['productos'] as $j => $p) {
        $donde = "{$cat['id']}, producto #" . ($j + 1);
        if (!is_string($p['nombre'] ?? null) || trim($p['nombre']) === '') fallar("$donde: falta \"nombre\".");
        if (!is_int($p['precio'] ?? null) || $p['precio'] <= 0) fallar("$donde ({$p['nombre']}): \"precio\" debe ser un entero mayor que 0.");
        if (isset($p['casa']) && !is_bool($p['casa'])) fallar("$donde ({$p['nombre']}): \"casa\" debe ser true o false.");
        if (isset($p['descripcion']) && (!is_string($p['descripcion']) || trim($p['descripcion']) === '')) {
            fallar("$donde ({$p['nombre']}): \"descripcion\" debe ser un texto no vacío.");
        }
        $extra = array_diff(array_keys($p), ['nombre', 'precio', 'casa', 'descripcion']);
        if ($extra) fallar("$donde ({$p['nombre']}): campo desconocido \"" . implode('", "', $extra) . '".');
    }
}

// ---------- Contenido visible (sangría de 2 espacios, la de Menu.html) ----------
$l = [];
$l[] = '<nav class="categorias" aria-label="Categorías del menú">';
foreach ($datos['categorias'] as $cat) {
    $l[] = '  <a href="#' . e($cat['id']) . '">' . e($cat['nombre']) . '</a>';
}
$l[] = '</nav>';
foreach ($datos['categorias'] as $cat) {
    $id = e($cat['id']);
    $l[] = '';
    $l[] = "<section class=\"categoria\" id=\"$id\" aria-labelledby=\"t-$id\">";
    $l[] = "  <h2 id=\"t-$id\">" . e($cat['nombre']) . '</h2>';
    $l[] = '  <ul class="productos">';
    foreach ($cat['productos'] as $p) {
        $casa  = !empty($p['casa']);
        $linea = '    <li class="producto' . ($casa ? ' casa' : '') . '">'
            . '<span class="nombre">' . e($p['nombre'])
            . ($casa ? ' <span class="marca">De la casa</span>' : '') . '</span>'
            . '<span class="precio">Q' . $p['precio'] . '</span>';
        if (isset($p['descripcion'])) $linea .= '<p class="descripcion">' . e($p['descripcion']) . '</p>';
        $l[] = $linea . '</li>';
    }
    $l[] = '  </ul>';
    $l[] = '</section>';
}
$lista = implode("\n", $l);

// ---------- Datos estructurados (schema.org Menu) ----------
$secciones = [];
foreach ($datos['categorias'] as $cat) {
    $items = [];
    foreach ($cat['productos'] as $p) {
        $item = ['@type' => 'MenuItem', 'name' => $p['nombre']];
        if (isset($p['descripcion'])) $item['description'] = $p['descripcion'];
        $item['offers'] = ['@type' => 'Offer', 'price' => (string) $p['precio'], 'priceCurrency' => 'GTQ'];
        $items[] = $item;
    }
    $secciones[] = ['@type' => 'MenuSection', 'name' => $cat['nombre'], 'hasMenuItem' => $items];
}
$jsonld = json_encode([
    '@context'       => 'https://schema.org',
    '@type'          => 'Menu',
    '@id'            => BASE_URL . 'Menu.html#menu',
    'name'           => 'Menú de Mono Loçrio',
    'url'            => BASE_URL . 'Menu.html',
    'inLanguage'     => 'es',
    'hasMenuSection' => $secciones,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$jsonld = "<script type=\"application/ld+json\">\n$jsonld\n</script>";

// ---------- Sustituir entre marcadores ----------
// En Windows git entrega CRLF (core.autocrlf) y en el CI LF: se trabaja con LF y se conserva el del archivo.
$html  = (string) file_get_contents($rutaHtml);
$eol   = str_contains($html, "\r\n") ? "\r\n" : "\n";
$html  = str_replace("\r\n", "\n", $html);
$nuevo = $html;
foreach (['jsonld' => $jsonld, 'lista' => $lista] as $nombre => $contenido) {
    // El contenido toma la sangría del marcador de inicio; las líneas vacías quedan sin espacios.
    $patron = "/^([ \t]*)<!-- menu:$nombre:inicio -->\n.*?^[ \t]*<!-- menu:$nombre:fin -->/ms";
    if (preg_match_all($patron, $nuevo) !== 1) fallar("Menu.html debe tener una vez los marcadores menu:$nombre:inicio y menu:$nombre:fin.");
    $nuevo = preg_replace_callback($patron, function ($m) use ($nombre, $contenido) {
        $sangrado = preg_replace('/^(?=.)/m', $m[1], $contenido);
        return "{$m[1]}<!-- menu:$nombre:inicio -->\n$sangrado\n{$m[1]}<!-- menu:$nombre:fin -->";
    }, $nuevo);
}

if ($comprobar) {
    if ($nuevo !== $html) fallar('Menu.html no coincide con datos/menu.json. Ejecuta: php herramientas/generar-menu.php');
    echo "Menu.html al día con datos/menu.json.\n";
    exit(0);
}
if ($nuevo === $html) {
    echo "Menu.html ya estaba al día.\n";
} else {
    file_put_contents($rutaHtml, str_replace("\n", $eol, $nuevo));
    echo "Menu.html actualizado desde datos/menu.json.\n";
}
