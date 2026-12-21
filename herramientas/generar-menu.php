<?php
// Escribe la lista de productos de Menu.html y en/Menu.html a partir de datos/menu.json (única fuente
// de precios: el español y el inglés no pueden tener precios distintos).
//
//   php herramientas/generar-menu.php              actualiza los dos menús
//   php herramientas/generar-menu.php --comprobar  sale con error si alguno no está al día (CI)
//
// Solo toca lo que hay entre los marcadores <!-- menu:...:inicio --> y <!-- menu:...:fin -->;
// el resto de cada página se edita a mano.

declare(strict_types=1);

const BASE_URL = 'https://monolocrio.github.io/Ubicanos/';

$raiz      = dirname(__DIR__);
$rutaDatos = "$raiz/datos/menu.json";
$comprobar = in_array('--comprobar', $argv, true);

// Sin "nombre_en" (o "descripcion_en") se usa el texto en español: los nombres propios no se traducen.
$idiomas = [
    'es' => [
        'archivo' => 'Menu.html', 'sufijo' => '', 'marca' => 'De la casa',
        'nav' => 'Categorías del menú', 'titulo' => 'Menú de Mono Loçrio',
    ],
    'en' => [
        'archivo' => 'en/Menu.html', 'sufijo' => '_en', 'marca' => 'House special',
        'nav' => 'Menu categories', 'titulo' => 'Mono Loçrio menu',
    ],
];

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
    if (!is_string($cat['nombre_en'] ?? null) || trim($cat['nombre_en']) === '') fallar("$donde: falta \"nombre_en\".");
    if (!is_array($cat['productos'] ?? null) || $cat['productos'] === []) fallar("$donde: no tiene productos.");
    $extra = array_diff(array_keys($cat), ['id', 'nombre', 'nombre_en', 'productos']);
    if ($extra) fallar("$donde: campo desconocido \"" . implode('", "', $extra) . '".');

    foreach ($cat['productos'] as $j => $p) {
        $donde = "{$cat['id']}, producto #" . ($j + 1);
        if (!is_string($p['nombre'] ?? null) || trim($p['nombre']) === '') fallar("$donde: falta \"nombre\".");
        if (!is_int($p['precio'] ?? null) || $p['precio'] <= 0) fallar("$donde ({$p['nombre']}): \"precio\" debe ser un entero mayor que 0.");
        if (isset($p['casa']) && !is_bool($p['casa'])) fallar("$donde ({$p['nombre']}): \"casa\" debe ser true o false.");
        foreach (['nombre_en', 'descripcion', 'descripcion_en'] as $campo) {
            if (isset($p[$campo]) && (!is_string($p[$campo]) || trim($p[$campo]) === '')) {
                fallar("$donde ({$p['nombre']}): \"$campo\" debe ser un texto no vacío.");
            }
        }
        // Una descripción solo en español dejaría el menú en inglés a medias sin que nadie lo note.
        if (isset($p['descripcion']) !== isset($p['descripcion_en'])) {
            fallar("$donde ({$p['nombre']}): \"descripcion\" y \"descripcion_en\" van juntas.");
        }
        $extra = array_diff(array_keys($p), ['nombre', 'nombre_en', 'precio', 'casa', 'descripcion', 'descripcion_en']);
        if ($extra) fallar("$donde ({$p['nombre']}): campo desconocido \"" . implode('", "', $extra) . '".');
    }
}

function texto(array $fila, string $campo, string $sufijo): ?string
{
    return $fila[$campo . $sufijo] ?? $fila[$campo] ?? null;
}

// Contenido visible (sangría de 2 espacios, la de Menu.html) y JSON-LD schema.org Menu de un idioma.
function bloques(array $categorias, string $lang, array $cfg): array
{
    $s = $cfg['sufijo'];
    $l = [];
    $l[] = '<nav class="categorias" aria-label="' . e($cfg['nav']) . '">';
    foreach ($categorias as $cat) {
        $l[] = '  <a href="#' . e($cat['id']) . '">' . e(texto($cat, 'nombre', $s)) . '</a>';
    }
    $l[] = '</nav>';
    $secciones = [];
    foreach ($categorias as $cat) {
        $id = e($cat['id']);
        $l[] = '';
        $l[] = "<section class=\"categoria\" id=\"$id\" aria-labelledby=\"t-$id\">";
        $l[] = "  <h2 id=\"t-$id\">" . e(texto($cat, 'nombre', $s)) . '</h2>';
        $l[] = '  <ul class="productos">';
        $items = [];
        // En una sección donde todo es de la casa ("De la casa") la marca se repetiría en cada línea.
        $todaCasa = !in_array(false, array_map(fn($p) => !empty($p['casa']), $cat['productos']), true);
        foreach ($cat['productos'] as $p) {
            $nombre      = texto($p, 'nombre', $s);
            $descripcion = texto($p, 'descripcion', $s);
            $casa  = !empty($p['casa']);
            $linea = '    <li class="producto' . ($casa ? ' casa' : '') . '">'
                . '<span class="nombre">' . e($nombre)
                . ($casa && !$todaCasa ? ' <span class="marca">' . e($cfg['marca']) . '</span>' : '') . '</span>'
                . '<span class="precio">Q' . $p['precio'] . '</span>';
            if ($descripcion !== null) $linea .= '<p class="descripcion">' . e($descripcion) . '</p>';
            $l[] = $linea . '</li>';

            $item = ['@type' => 'MenuItem', 'name' => $nombre];
            if ($descripcion !== null) $item['description'] = $descripcion;
            $item['offers'] = ['@type' => 'Offer', 'price' => (string) $p['precio'], 'priceCurrency' => 'GTQ'];
            $items[] = $item;
        }
        $l[] = '  </ul>';
        $l[] = '</section>';
        $secciones[] = ['@type' => 'MenuSection', 'name' => texto($cat, 'nombre', $s), 'hasMenuItem' => $items];
    }

    $jsonld = json_encode([
        '@context'       => 'https://schema.org',
        '@type'          => 'Menu',
        '@id'            => BASE_URL . $cfg['archivo'] . '#menu',
        'name'           => $cfg['titulo'],
        'url'            => BASE_URL . $cfg['archivo'],
        'inLanguage'     => $lang,
        'hasMenuSection' => $secciones,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return ['jsonld' => "<script type=\"application/ld+json\">\n$jsonld\n</script>", 'lista' => implode("\n", $l)];
}

// ---------- Sustituir entre marcadores ----------
$desfasados = [];
foreach ($idiomas as $lang => $cfg) {
    $ruta = "$raiz/{$cfg['archivo']}";
    if (!is_file($ruta)) fallar("no existe {$cfg['archivo']}.");
    // En Windows git entrega CRLF (core.autocrlf) y en el CI LF: se trabaja con LF y se conserva el del archivo.
    $html  = (string) file_get_contents($ruta);
    $eol   = str_contains($html, "\r\n") ? "\r\n" : "\n";
    $html  = str_replace("\r\n", "\n", $html);
    $nuevo = $html;
    foreach (bloques($datos['categorias'], $lang, $cfg) as $nombre => $contenido) {
        // El contenido toma la sangría del marcador de inicio; las líneas vacías quedan sin espacios.
        $patron = "/^([ \t]*)<!-- menu:$nombre:inicio -->\n.*?^[ \t]*<!-- menu:$nombre:fin -->/ms";
        if (preg_match_all($patron, $nuevo) !== 1) fallar("{$cfg['archivo']} debe tener una vez los marcadores menu:$nombre:inicio y menu:$nombre:fin.");
        $nuevo = preg_replace_callback($patron, function ($m) use ($nombre, $contenido) {
            $sangrado = preg_replace('/^(?=.)/m', $m[1], $contenido);
            return "{$m[1]}<!-- menu:$nombre:inicio -->\n$sangrado\n{$m[1]}<!-- menu:$nombre:fin -->";
        }, $nuevo);
    }

    if ($nuevo === $html) {
        echo "{$cfg['archivo']} ya estaba al día.\n";
    } elseif ($comprobar) {
        $desfasados[] = $cfg['archivo'];
    } else {
        file_put_contents($ruta, str_replace("\n", $eol, $nuevo));
        echo "{$cfg['archivo']} actualizado desde datos/menu.json.\n";
    }
}
if ($desfasados) {
    fallar(implode(' y ', $desfasados) . ' no coincide con datos/menu.json. Ejecuta: php herramientas/generar-menu.php');
}
