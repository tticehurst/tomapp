<?php
if (! isset($argv[1])) {
    fwrite(STDERR, "Usage: php tests/coverage-report.php <coverage.xml> [min%]\n");
    exit(1);
}
// usage: php tests/coverage-report.php storage/coverage.xml 80
[$file, $min] = [$argv[1], (float) ($argv[2] ?? 80)];

$c = fn (string $code, string $s) => "\e[{$code}m{$s}\e[0m";
// green only for 100%, red below 75%, yellow in between
$colour = fn (float $p) => $p >= 100 ? '32' : ($p < 75 ? '31' : '33');

$xml = simplexml_load_file($file);
$root = getcwd().'/';
$cols = (int) (getenv('COLUMNS') ?: @exec('tput cols 2>/dev/null')) ?: 120;

$rows = [];
$sumTotal = $sumCovered = 0;

foreach ($xml->xpath('//file') as $f) {
    $total = $covered = 0;
    $missing = [];

    foreach ($f->line as $l) {
        if ((string) $l['type'] !== 'stmt') {
            continue;
        }
        $total++;
        if ((int) $l['count'] > 0) {
            $covered++;
        } else {
            $missing[] = (int) $l['num'];
        }
    }

    if ($total === 0) {
        continue;
    }

    $sumTotal += $total;
    $sumCovered += $covered;
    $rows[] = [
        'name' => str_replace($root, '', (string) $f['name']),
        'pct' => $covered / $total * 100,
        'covered' => $covered,
        'total' => $total,
        'missing' => $missing,
    ];
}

// best at the top, worst at the bottom
usort($rows, fn ($a, $b) => [$b['pct'], $a['name']] <=> [$a['pct'], $b['name']]);

// hide files that are fully covered, only show files that need work
$hidden = count(array_filter($rows, fn ($r) => $r['covered'] === $r['total']));
$shown = array_values(array_filter($rows, fn ($r) => $r['covered'] < $r['total']));

$ranges = function (array $n): array {
    $out = [];
    for ($i = 0, $len = count($n); $i < $len; $i++) {
        $start = $n[$i];
        while ($i + 1 < $len && $n[$i + 1] === $n[$i] + 1) {
            $i++;
        }
        $out[] = $start === $n[$i] ? "$start" : "$start-{$n[$i]}";
    }

    return $out;
};

$nameW = max(strlen('File'), ...array_map(fn ($r) => strlen($r['name']), $shown ?: [['name' => '']]));
$covW = max(1, ...array_map(fn ($r) => strlen((string) $r['covered']), $shown ?: [['covered' => 0]]));
$totW = max(1, ...array_map(fn ($r) => strlen((string) $r['total']), $shown ?: [['total' => 0]]));
$linesW = max(strlen('Lines'), $covW + 3 + $totW);
$pctW = 7;
$prefixW = $pctW + 2 + $nameW + 2 + $linesW + 2;
$wrapW = max(30, $cols - $prefixW);
$ruleW = min($cols, $prefixW + $wrapW);

echo "\n".$c('1', 'Code coverage')."\n\n";

// header
echo $c('1', str_pad('Cover', $pctW, ' ', STR_PAD_LEFT)).'  '
    .$c('1', str_pad('File', $nameW)).'  '
    .$c('1', str_pad('Lines', $linesW, ' ', STR_PAD_LEFT)).'  '
    .$c('1', 'Missing lines')."\n";
echo $c('2', str_repeat('─', $ruleW))."\n";

foreach ($shown as $r) {
    $pct = $c($colour($r['pct']), str_pad(sprintf('%.2f%%', $r['pct']), $pctW, ' ', STR_PAD_LEFT));
    $lines = str_pad((string) $r['covered'], $covW, ' ', STR_PAD_LEFT)
        .' / '
        .str_pad((string) $r['total'], $totW, ' ', STR_PAD_LEFT);
    $lines = str_pad($lines, $linesW, ' ', STR_PAD_LEFT);

    // wrap the missing line ranges under their own column
    $chunks = [];
    $line = '';
    foreach ($ranges($r['missing']) as $range) {
        $piece = $line === '' ? $range : $line.', '.$range;
        if ($line !== '' && strlen($piece) > $wrapW) {
            $chunks[] = $line.',';
            $line = $range;
        } else {
            $line = $piece;
        }
    }
    if ($line !== '') {
        $chunks[] = $line;
    }

    echo $pct.'  '.str_pad($r['name'], $nameW).'  '.$c('2', $lines).'  '
        .($chunks ? $c($colour($r['pct']), array_shift($chunks)) : '')."\n";

    foreach ($chunks as $extra) {
        echo str_repeat(' ', $prefixW).$c($colour($r['pct']), $extra)."\n";
    }
}

$total = $sumTotal ? $sumCovered / $sumTotal * 100 : 0;
$ok = $total >= $min;

if ($hidden > 0) {
    echo $c('32', sprintf("\n✓ %d file%s at 100%% (hidden)", $hidden, $hidden === 1 ? '' : 's'))."\n";
}
if (! $shown) {
    echo $c('32', "\nEvery file is at 100%.")."\n";
}

echo $c('2', str_repeat('─', $ruleW))."\n";
printf(
    "%s  %s  %s  %s\n\n",
    $c('1;'.$colour($total), str_pad(sprintf('%.2f%%', $total), $pctW, ' ', STR_PAD_LEFT)),
    $c('1', str_pad('TOTAL', $nameW)),
    $c('2', str_pad(sprintf('%d / %d', $sumCovered, $sumTotal), $linesW, ' ', STR_PAD_LEFT)),
    $ok ? $c('32', "PASS (minimum {$min}%)") : $c('1;31', "FAIL (minimum {$min}%)")
);

exit($ok ? 0 : 1);
