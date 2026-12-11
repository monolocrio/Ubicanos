<?php

declare(strict_types=1);

/**
 * PreToolUse (Bash|PowerShell|Monitor): frena lo irreversible.
 * Las reglas están en reglas-comandos.php; aquí solo se lee el evento y se responde.
 * Sin opinión → sale con 0 sin salida y decide el sistema de permisos.
 */

require __DIR__ . '/reglas-comandos.php';

$entrada = json_decode((string) stream_get_contents(STDIN), true);
if (!is_array($entrada)) {
    responder('PreToolUse', ['decision' => 'deny', 'motivo' => 'guardia-comandos: el evento no es JSON válido; se bloquea por seguridad.']);
}

$evento = (string) ($entrada['hook_event_name'] ?? 'PreToolUse');
$comando = (string) ($entrada['tool_input']['command'] ?? '');
if ($comando === '') {
    exit(0);
}

$cwd = (string) ($entrada['cwd'] ?? getcwd());
$plataforma = getenv('GUARDIA_PLATAFORMA') ?: PHP_OS_FAMILY;
$resultado = evaluarComando($comando, ramaActual($cwd), $plataforma);
if ($resultado === null) {
    exit(0);
}

// En un subagente nadie contesta la pregunta: lo que sería ask se deniega.
if ($resultado['decision'] === 'ask' && !empty($entrada['agent_id'])) {
    $resultado['decision'] = 'deny';
    $resultado['motivo'] .= ' (subagente: se deniega; pídeselo a la sesión principal)';
}

auditar($resultado, $comando, $cwd);
responder($evento, $resultado);

function ramaActual(string $cwd): string
{
    $salida = @shell_exec('git -C ' . escapeshellarg($cwd) . ' rev-parse --abbrev-ref HEAD 2>' . (PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'));

    return trim((string) $salida);
}

/** Una línea por decisión, fuera del espacio de trabajo. Si falla, no bloquea. */
function auditar(array $resultado, string $comando, string $cwd): void
{
    if (getenv('GUARDIA_SIN_AUDITORIA')) {
        return;
    }
    $base = getenv('LOCALAPPDATA') ?: (getenv('XDG_STATE_HOME') ?: ((getenv('HOME') ?: sys_get_temp_dir()) . '/.local/state'));
    $dir = $base . DIRECTORY_SEPARATOR . 'claude-auditoria' . DIRECTORY_SEPARATOR . 'Ubicanos';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
        return;
    }
    $linea = json_encode([
        'fecha' => date('c'),
        'decision' => $resultado['decision'],
        'comando' => substr($comando, 0, 500),
        'cwd' => $cwd,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @file_put_contents($dir . DIRECTORY_SEPARATOR . 'guardia-comandos.jsonl', $linea . PHP_EOL, FILE_APPEND);
}

function responder(string $evento, array $resultado): never
{
    echo json_encode([
        'hookSpecificOutput' => [
            'hookEventName' => $evento,
            'permissionDecision' => $resultado['decision'],
            'permissionDecisionReason' => $resultado['motivo'],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit(0);
}
