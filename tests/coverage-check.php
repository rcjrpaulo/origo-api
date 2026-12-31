<?php

declare(strict_types=1);

/*
 * Mostra o relatório de cobertura em texto gerado pelo PHPUnit e falha quando
 * Classes, Methods ou Lines ficam abaixo do mínimo.
 *
 * Uso: php tests/coverage-check.php <relatorio.txt> <minimo>
 */

[$report, $minimum] = [$argv[1] ?? '', (float) ($argv[2] ?? 99)];

if (! is_file($report)) {
    fwrite(STDERR, "Relatório de cobertura não encontrado: {$report}\nInstale a extensão pcov ou xdebug para medir a cobertura.\n");
    exit(1);
}

$text = file_get_contents($report);
echo $text;

// O relatório pode vir com códigos de cor do terminal; tira antes de ler os números.
$text = preg_replace('/\e\[[\d;]*m/', '', $text);

$failed = false;

foreach (['Classes', 'Methods', 'Lines'] as $metric) {
    if (! preg_match("/^\s*{$metric}:\s+([\d.]+)%/m", $text, $match)) {
        fwrite(STDERR, "Não achei a métrica {$metric} no relatório.\n");
        exit(1);
    }

    if ((float) $match[1] < $minimum) {
        fwrite(STDERR, "Cobertura de {$metric} em {$match[1]}%, abaixo do mínimo de {$minimum}%.\n");
        $failed = true;
    }
}

if ($failed) {
    exit(1);
}

echo "\nCobertura OK: Classes, Methods e Lines em {$minimum}% ou mais.\n";
