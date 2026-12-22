<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use NewYearCountdown\NewYearCountdown;

// Instante de referência fixo para a saída ser reproduzível:
// 31/12/2026 às 21h em São Paulo, que é meia-noite em UTC.
$now = new DateTimeImmutable('2026-12-31 21:00:00', new DateTimeZone('America/Sao_Paulo'));
$countdown = new NewYearCountdown();
$report = $countdown->report(2027, $now, [
    'Pacific/Auckland',
    'Asia/Tokyo',
    'Europe/London',
    'America/Sao_Paulo',
    'America/New_York',
    'America/Los_Angeles',
]);

printf("referência: %s America/Sao_Paulo (= %s UTC)\n\n",
    $now->format('d/m/Y H:i'),
    $now->setTimezone(new DateTimeZone('UTC'))->format('d/m/Y H:i'));

foreach ($report as $entry) {
    printf(
        "%-22s vira %s local (%s) = %s UTC  ->  %s\n",
        $entry['timezone'],
        $entry['local']->format('d/m/Y H:i'),
        $entry['local']->format('P'),
        $entry['utc']->format('d/m/Y H:i'),
        $countdown->describe($entry['secondsRemaining'])
    );
}
