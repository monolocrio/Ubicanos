<?php

declare(strict_types=1);

/**
 * Reglas de guardia-comandos: funciones puras, sin E/S, para poder probarlas.
 *
 * evaluarComando() devuelve null (no opina: decide el sistema de permisos) o
 * ['decision' => 'deny'|'ask', 'motivo' => string]. Entre varias, gana deny.
 */

const RAMAS_COMPARTIDAS = ['main'];

/** Rutas cuyo borrado recursivo se deniega siempre (el resto pide confirmación). */
const PATRON_RUTA_PROTEGIDA = '#(^|[\\\\/])(\.git|img|\.claude|docs|\.github)([\\\\/]|$)#i';

function evaluarComando(string $comando, string $rama, string $plataforma, int $profundidad = 0): ?array
{
    $resultados = [];
    foreach (partirSegmentos($comando) as $segmento) {
        $tokens = tokenizar($segmento);
        if ($tokens === []) {
            continue;
        }
        $interno = comandoEnvuelto($tokens);
        if ($interno !== null && $profundidad < 3) {
            $resultados[] = evaluarComando($interno, $rama, $plataforma, $profundidad + 1);
            continue;
        }
        $resultados[] = evaluarSegmento($tokens, $rama);
    }
    $resultados[] = evaluarBusquedaRecursiva($comando, $plataforma);

    return combinar($resultados);
}

/** Parte por ;, &&, ||, |, saltos de línea y sustituciones $( ) y ` `, respetando comillas. */
function partirSegmentos(string $comando): array
{
    $segmentos = [];
    $actual = '';
    $comilla = null;
    $largo = strlen($comando);
    for ($i = 0; $i < $largo; $i++) {
        $c = $comando[$i];
        if ($comilla !== null) {
            $actual .= $c;
            if ($c === $comilla) {
                $comilla = null;
            }
            continue;
        }
        if ($c === '"' || $c === "'") {
            $comilla = $c;
            $actual .= $c;
            continue;
        }
        $dos = substr($comando, $i, 2);
        if ($dos === '&&' || $dos === '||' || $dos === '$(') {
            $segmentos[] = $actual;
            $actual = '';
            $i++;
            continue;
        }
        if (in_array($c, [';', '|', "\n", "\r", '`', '(', ')', '{', '}'], true)) {
            $segmentos[] = $actual;
            $actual = '';
            continue;
        }
        $actual .= $c;
    }
    $segmentos[] = $actual;

    return array_values(array_filter(array_map('trim', $segmentos), fn ($s) => $s !== ''));
}

/** Tokens separados por espacios; las comillas agrupan y se quitan. */
function tokenizar(string $segmento): array
{
    preg_match_all('/"([^"]*)"|\'([^\']*)\'|(\S+)/', $segmento, $m, PREG_SET_ORDER);
    $tokens = [];
    foreach ($m as $t) {
        // PREG_SET_ORDER omite los grupos finales sin coincidencia: el último presente es el bueno.
        $tokens[] = $t[3] ?? $t[2] ?? $t[1];
    }
    // Quita asignaciones de entorno iniciales (VAR=valor cmd) y envoltorios sin efecto.
    while ($tokens !== [] && (preg_match('/^[A-Za-z_][A-Za-z0-9_]*=/', $tokens[0]) || in_array(strtolower($tokens[0]), ['sudo', 'env', 'command', 'exec', 'nohup', 'time'], true))) {
        array_shift($tokens);
    }

    return $tokens;
}

/** Si el segmento es `bash -c "..."`, `powershell -Command "..."` o `cmd /c ...`, devuelve el comando interno. */
function comandoEnvuelto(array $tokens): ?string
{
    $programa = strtolower(basename(str_replace('\\', '/', $tokens[0])));
    $programa = preg_replace('/\.exe$/', '', $programa);
    $banderas = [
        'bash' => ['-c', '-lc'], 'sh' => ['-c'], 'zsh' => ['-c'],
        'powershell' => ['-command', '-c'], 'pwsh' => ['-command', '-c'], 'cmd' => ['/c', '/k'],
    ];
    if (!isset($banderas[$programa])) {
        return null;
    }
    foreach ($tokens as $i => $t) {
        if (in_array(strtolower($t), $banderas[$programa], true)) {
            return implode(' ', array_slice($tokens, $i + 1));
        }
    }

    return null;
}

function evaluarSegmento(array $tokens, string $rama): ?array
{
    $programa = strtolower(preg_replace('/\.exe$/i', '', basename(str_replace('\\', '/', $tokens[0]))));

    $secreto = leeSecreto($tokens);
    if ($secreto !== null) {
        return $secreto;
    }
    if ($programa === 'git') {
        return evaluarGit(array_slice($tokens, 1), $rama);
    }
    if ($programa === 'gh' && strtolower($tokens[1] ?? '') === 'repo' && strtolower($tokens[2] ?? '') === 'delete') {
        return denegar('Borrar el repositorio en GitHub es irreversible. Si de verdad hace falta, lo hace el dueño desde la web.');
    }

    return evaluarBorrado($programa, array_slice($tokens, 1));
}

function leeSecreto(array $tokens): ?array
{
    foreach ($tokens as $t) {
        $nombre = basename(str_replace('\\', '/', $t));
        if (preg_match('/^\.env(\.[\w.-]+)?$/i', $nombre) && strtolower($nombre) !== '.env.example') {
            return denegar("El comando toca un archivo de secretos ($nombre). Usa .env.example; los valores reales no se leen ni se copian.");
        }
    }

    return null;
}

function evaluarGit(array $args, string $rama): ?array
{
    // Opciones globales antes del subcomando: -C <ruta>, -c <k=v>, --no-pager, etc.
    while ($args !== [] && str_starts_with($args[0], '-')) {
        $opcion = array_shift($args);
        if (in_array($opcion, ['-C', '-c', '--git-dir', '--work-tree', '--namespace'], true)) {
            array_shift($args);
        }
    }
    $sub = strtolower(array_shift($args) ?? '');

    if ($sub === 'push') {
        return evaluarPush($args, $rama);
    }
    if ($sub === 'reset' && in_array('--hard', $args, true)) {
        return denegar('git reset --hard descarta cambios sin vuelta atrás. Usa git stash o git restore <archivo> sobre lo concreto.');
    }
    if ($sub === 'clean' && tieneBandera($args, 'f') && (tieneBandera($args, 'd') || tieneBandera($args, 'x'))) {
        return preguntar('git clean con -d o -x borra archivos sin seguimiento sin vuelta atrás. Revisa antes con git clean -n.');
    }

    return null;
}

function evaluarPush(array $args, string $rama): ?array
{
    $posicionales = [];
    $borrar = false;
    for ($i = 0; $i < count($args); $i++) {
        $a = $args[$i];
        if ($a === '--force' || $a === '-f' || str_starts_with($a, '--force-with-lease') || $a === '--force-if-includes'
            || (preg_match('/^-[a-zA-Z]+$/', $a) && str_contains($a, 'f'))) {
            return denegar('Push forzado: reescribe la historia publicada. Haz un commit nuevo que corrija el anterior.');
        }
        if ($a === '--mirror' || $a === '--all') {
            return denegar("git push $a puede sobrescribir ramas compartidas. Empuja solo tu rama: git push -u origin <rama>.");
        }
        if ($a === '-d' || $a === '--delete') {
            $borrar = true;
            continue;
        }
        if (in_array($a, ['-o', '--push-option', '--repo', '--receive-pack', '--exec'], true)) {
            $i++;
            continue;
        }
        if (str_starts_with($a, '-')) {
            continue;
        }
        $posicionales[] = $a;
    }

    $refspecs = array_slice($posicionales, 1);
    foreach ($refspecs as $ref) {
        if (str_starts_with($ref, '+')) {
            return denegar("Refspec con + ($ref): es un push forzado. Haz un commit nuevo que corrija el anterior.");
        }
        $destino = str_contains($ref, ':') ? substr($ref, strrpos($ref, ':') + 1) : $ref;
        $destino = preg_replace('#^refs/heads/#', '', $destino);
        if ($destino === 'HEAD') {
            $destino = $rama;
        }
        if (in_array($destino, RAMAS_COMPARTIDAS, true)) {
            $accion = $borrar ? 'Borrar' : 'Empujar a';
            return denegar("$accion `$destino` publica o rompe el sitio en producción. Empuja tu rama (git push -u origin <rama>) y abre un PR.");
        }
    }
    if ($refspecs === [] && in_array($rama, RAMAS_COMPARTIDAS, true)) {
        return denegar("Estás en `$rama` y git push la publicaría en producción. Crea una rama (git switch -c <rama>), empújala y abre un PR.");
    }

    return null;
}

function evaluarBorrado(string $programa, array $args): ?array
{
    $estiloRm = $programa === 'rm';  // rm de bash; en PowerShell es alias de Remove-Item y -Recurse también casa
    $estiloPs = in_array($programa, ['remove-item', 'ri', 'del', 'erase', 'rd', 'rmdir'], true);
    if (!$estiloRm && !$estiloPs) {
        return null;
    }
    $recursivo = false;
    $objetivos = [];
    foreach ($args as $a) {
        $min = strtolower($a);
        if ($estiloRm && (preg_match('/^-[a-zA-Z]*[rR][a-zA-Z]*$/', $a) || $min === '--recursive')) {
            $recursivo = true;
        } elseif ($estiloPs && ((strlen($min) >= 2 && str_starts_with('-recurse', $min)) || $min === '/s')) {
            $recursivo = true;
        } elseif (str_starts_with($a, '-') || preg_match('#^/[a-zA-Z]$#', $a)) {
            continue;  // otra bandera (-Force, /q…)
        } else {
            $objetivos[] = $a;
        }
    }
    if (!$recursivo) {
        return null;
    }
    foreach ($objetivos as $o) {
        $limpio = rtrim($o, '/\\');
        if (preg_match(PATRON_RUTA_PROTEGIDA, $o) || in_array($limpio, ['', '.', '..', '*', '~', '/'], true) || preg_match('/^[A-Za-z]:$/', $limpio)) {
            return denegar("Borrado recursivo de una ruta protegida ($o). Borra archivos concretos, o pide al dueño que lo haga.");
        }
    }

    return preguntar('Borrado recursivo: no se puede deshacer. Confirma la ruta antes de seguir.');
}

/** Barrera degradada de Windows nativo: búsquedas recursivas de contenido por shell → ask. */
function evaluarBusquedaRecursiva(string $comando, string $plataforma): ?array
{
    if ($plataforma !== 'Windows') {
        return null;
    }
    $c = ' ' . $comando . ' ';
    $patrones = [
        '/(^|[\s;&|(])grep\s+(?:[^|;&]*\s)?(-[a-zA-Z]*[rR][a-zA-Z]*|--recursive)\b/',
        '/(^|[\s;&|(])(rg|ripgrep)(\.exe)?\s/i',
        '/(^|[\s;&|(])findstr(\.exe)?\s+(?:[^|;&]*\s)?\/s\b/i',
        '/(Get-ChildItem|gci|dir|ls)\b[^|]*-r(ecurse)?\b.*\|\s*(Select-String|sls|Get-Content|gc|cat|type)\b/i',
        '/Select-String\b.*-Path\s+\S*\*\*/i',
    ];
    foreach ($patrones as $p) {
        if (preg_match($p, $c)) {
            return preguntar('Búsqueda recursiva de contenido por shell: en Windows nativo no hay sandbox y podría leer secretos. Usa la herramienta Grep, que respeta los deny de lectura.');
        }
    }

    return null;
}

function tieneBandera(array $args, string $letra): bool
{
    foreach ($args as $a) {
        if (preg_match('/^-[a-zA-Z]+$/', $a) && str_contains($a, $letra)) {
            return true;
        }
    }

    return false;
}

function combinar(array $resultados): ?array
{
    $elegido = null;
    foreach ($resultados as $r) {
        if ($r === null) {
            continue;
        }
        if ($r['decision'] === 'deny') {
            return $r;
        }
        $elegido ??= $r;
    }

    return $elegido;
}

function denegar(string $motivo): array
{
    return ['decision' => 'deny', 'motivo' => $motivo];
}

function preguntar(string $motivo): array
{
    return ['decision' => 'ask', 'motivo' => $motivo];
}
