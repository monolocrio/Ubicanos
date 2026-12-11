<?php

declare(strict_types=1);

/**
 * Tests de guardia-comandos, sin dependencias: php tests/Hooks/guardia-comandos-test.php
 * Sale con 1 si algún caso falla. Se ejecutan en local (Windows) y en el CI (Linux).
 */

require __DIR__ . '/../../.claude/hooks/reglas-comandos.php';

// [comando, rama actual, plataforma, decisión esperada (null = no opina)]
$casos = [
    // Push a la rama compartida y push forzado
    ['git push', 'main', 'Linux', 'deny'],
    ['git push origin', 'main', 'Linux', 'deny'],
    ['git push origin HEAD', 'main', 'Linux', 'deny'],
    ['git push origin main', 'mi-rama', 'Linux', 'deny'],
    ['git push origin HEAD:main', 'mi-rama', 'Linux', 'deny'],
    ['git push origin mi-rama:refs/heads/main', 'mi-rama', 'Linux', 'deny'],
    ['git push origin --delete main', 'mi-rama', 'Linux', 'deny'],
    ['git push origin :main', 'mi-rama', 'Linux', 'deny'],
    ['git push --force origin mi-rama', 'mi-rama', 'Linux', 'deny'],
    ['git push -f', 'mi-rama', 'Linux', 'deny'],
    ['git push -uf origin mi-rama', 'mi-rama', 'Linux', 'deny'],
    ['git push --force-with-lease', 'mi-rama', 'Linux', 'deny'],
    ['git push origin +mi-rama', 'mi-rama', 'Linux', 'deny'],
    ['git push --all', 'mi-rama', 'Linux', 'deny'],
    ['git -C /c/repo push origin main', 'mi-rama', 'Linux', 'deny'],
    ['git add . && git commit -m "x" && git push', 'main', 'Linux', 'deny'],
    ['bash -c "git push origin main"', 'mi-rama', 'Linux', 'deny'],
    ['powershell -Command "git push origin main"', 'mi-rama', 'Windows', 'deny'],
    ['echo $(git push origin main)', 'mi-rama', 'Linux', 'deny'],
    ['git push -u origin mi-rama', 'mi-rama', 'Linux', null],
    ['git push', 'mi-rama', 'Linux', null],
    ['git push origin mi-rama --follow-tags', 'mi-rama', 'Linux', null],
    ['git commit -m "documentar push a main"', 'mi-rama', 'Linux', null],

    // Otros irreversibles de git
    ['git reset --hard HEAD~1', 'mi-rama', 'Linux', 'deny'],
    ['git reset --soft HEAD~1', 'mi-rama', 'Linux', null],
    ['git clean -fd', 'mi-rama', 'Linux', 'ask'],
    ['git clean -n', 'mi-rama', 'Linux', null],
    ['gh repo delete monolocrio/Ubicanos --yes', 'mi-rama', 'Linux', 'deny'],

    // Borrado recursivo
    ['rm -rf img', 'mi-rama', 'Linux', 'deny'],
    ['rm -rf ./img/', 'mi-rama', 'Linux', 'deny'],
    ['rm -rf .git', 'mi-rama', 'Linux', 'deny'],
    ['rm -r docs/planes', 'mi-rama', 'Linux', 'deny'],
    ['rm -rf .', 'mi-rama', 'Linux', 'deny'],
    ['rm -rf *', 'mi-rama', 'Linux', 'deny'],
    ['rm -rf /tmp/scratch', 'mi-rama', 'Linux', 'ask'],
    ['Remove-Item -Recurse -Force img', 'mi-rama', 'Windows', 'deny'],
    ['Remove-Item -Path C:\\temp\\x -Recurse', 'mi-rama', 'Windows', 'ask'],
    ['rmdir /s /q .claude', 'mi-rama', 'Windows', 'deny'],
    ['rm img/viejo.jpg', 'mi-rama', 'Linux', null],
    ['Remove-Item img/viejo.jpg', 'mi-rama', 'Windows', null],

    // Secretos por shell
    ['cat .env', 'mi-rama', 'Linux', 'deny'],
    ['Get-Content .env.local', 'mi-rama', 'Windows', 'deny'],
    ['cp config/.env.production /tmp/x', 'mi-rama', 'Linux', 'deny'],
    ['cat .env.example', 'mi-rama', 'Linux', null],
    ['cat .envrc', 'mi-rama', 'Linux', null],

    // Barrera degradada de Windows: búsqueda recursiva por shell
    ['grep -rn secreto .', 'mi-rama', 'Windows', 'ask'],
    ['grep --recursive x .', 'mi-rama', 'Windows', 'ask'],
    ['rg secreto', 'mi-rama', 'Windows', 'ask'],
    ['findstr /s /i clave *.*', 'mi-rama', 'Windows', 'ask'],
    ['Get-ChildItem -Recurse | Select-String clave', 'mi-rama', 'Windows', 'ask'],
    ['grep -rn secreto .', 'mi-rama', 'Linux', null],
    ['grep -n titulo index.html', 'mi-rama', 'Windows', null],
    ['Get-ChildItem -Recurse -File', 'mi-rama', 'Windows', null],

    // Comandos normales
    ['git status', 'main', 'Windows', null],
    ['npx --yes html-validate@11.28.0 index.html Menu.html', 'mi-rama', 'Windows', null],
    ['php -S localhost:8000', 'mi-rama', 'Windows', null],
];

$fallos = 0;
foreach ($casos as [$comando, $rama, $plataforma, $esperado]) {
    $obtenido = evaluarComando($comando, $rama, $plataforma)['decision'] ?? null;
    if ($obtenido !== $esperado) {
        $fallos++;
        printf("FALLA  %-55s rama=%-8s %-7s esperado=%s obtenido=%s\n", $comando, $rama, $plataforma, $esperado ?? 'null', $obtenido ?? 'null');
    }
}

// De punta a punta: el script real con un evento JSON, como lo llama Claude Code.
function ejecutarHook(array $evento): array
{
    $proceso = proc_open(
        [PHP_BINARY, __DIR__ . '/../../.claude/hooks/guardia-comandos.php'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $tubos,
        null,
        array_merge(getenv(), ['GUARDIA_SIN_AUDITORIA' => '1', 'GUARDIA_PLATAFORMA' => 'Windows'])
    );
    fwrite($tubos[0], json_encode($evento));
    fclose($tubos[0]);
    $salida = stream_get_contents($tubos[1]);
    $codigo = proc_close($proceso);

    return [$codigo, $salida === '' ? null : json_decode($salida, true)];
}

$e2e = [
    'push forzado → deny' => [['hook_event_name' => 'PreToolUse', 'tool_name' => 'Bash', 'tool_input' => ['command' => 'git push -f']], 'deny'],
    'Monitor también se revisa' => [['hook_event_name' => 'PreToolUse', 'tool_name' => 'Monitor', 'tool_input' => ['command' => 'git push --force', 'description' => 'x']], 'deny'],
    'ask en sesión principal' => [['hook_event_name' => 'PreToolUse', 'tool_name' => 'Bash', 'tool_input' => ['command' => 'rg clave']], 'ask'],
    'ask en subagente → deny' => [['hook_event_name' => 'PreToolUse', 'tool_name' => 'Bash', 'agent_id' => 'a1', 'tool_input' => ['command' => 'rg clave']], 'deny'],
    'comando normal → sin salida' => [['hook_event_name' => 'PreToolUse', 'tool_name' => 'Bash', 'tool_input' => ['command' => 'git status']], null],
];
foreach ($e2e as $nombre => [$evento, $esperado]) {
    [$codigo, $json] = ejecutarHook($evento);
    $obtenido = $json['hookSpecificOutput']['permissionDecision'] ?? null;
    if ($codigo !== 0 || $obtenido !== $esperado) {
        $fallos++;
        printf("FALLA  e2e: %s (código %d, esperado=%s, obtenido=%s)\n", $nombre, $codigo, $esperado ?? 'null', $obtenido ?? 'null');
    }
}

// Evento corrupto: se bloquea (no falla abierto).
$proceso = proc_open([PHP_BINARY, __DIR__ . '/../../.claude/hooks/guardia-comandos.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w']], $tubos, null, ['GUARDIA_SIN_AUDITORIA' => '1'] + getenv());
fwrite($tubos[0], 'no es json');
fclose($tubos[0]);
$json = json_decode((string) stream_get_contents($tubos[1]), true);
proc_close($proceso);
if (($json['hookSpecificOutput']['permissionDecision'] ?? null) !== 'deny') {
    $fallos++;
    echo "FALLA  e2e: evento corrupto debería denegarse\n";
}

$total = count($casos) + count($e2e) + 1;
printf("%d casos, %d fallos\n", $total, $fallos);
exit($fallos === 0 ? 0 : 1);
