<?php

declare(strict_types=1);

namespace NewYearCountdown\Tests;

use DateTimeImmutable;
use DateTimeZone;
use NewYearCountdown\NewYearCountdown;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class NewYearCountdownTest extends TestCase
{
    public function testViradaEmSaoPauloEhTresHorasDepoisDoUtc(): void
    {
        $now = new DateTimeImmutable('2026-12-31 21:00:00', new DateTimeZone('America/Sao_Paulo'));
        $report = (new NewYearCountdown())->report(2027, $now, ['America/Sao_Paulo']);

        self::assertCount(1, $report);
        self::assertSame('2027-01-01 00:00:00', $report[0]['local']->format('Y-m-d H:i:s'));
        self::assertSame('-03:00', $report[0]['local']->format('P'));
        self::assertSame('2027-01-01 03:00:00', $report[0]['utc']->format('Y-m-d H:i:s'));
        self::assertSame(3 * 3600, $report[0]['secondsRemaining']);
        self::assertFalse($report[0]['alreadyTurned']);
    }

    public function testQuemViraPrimeiroAparecePrimeiroEJaVirouEhMarcado(): void
    {
        // 21h em São Paulo = meia-noite UTC: Londres está virando,
        // Auckland (UTC+13 no verão de lá) já está em 2027.
        $now = new DateTimeImmutable('2026-12-31 21:00:00', new DateTimeZone('America/Sao_Paulo'));
        $report = (new NewYearCountdown())->report(2027, $now, [
            'America/Sao_Paulo',
            'Europe/London',
            'Pacific/Auckland',
        ]);

        self::assertSame(
            ['Pacific/Auckland', 'Europe/London', 'America/Sao_Paulo'],
            array_column($report, 'timezone')
        );
        self::assertTrue($report[0]['alreadyTurned']);
        self::assertSame('2026-12-31 11:00:00', $report[0]['utc']->format('Y-m-d H:i:s'));
        self::assertSame(0, $report[1]['secondsRemaining']);
    }

    public function testFusoComNomeCarregaHorarioDeVeraoOffsetFixoNao(): void
    {
        // Londres em janeiro é UTC+0; em julho, UTC+1. O nome do fuso
        // sabe disso; um offset fixo congelaria uma das duas regras.
        $winter = new DateTimeImmutable('2027-01-01 00:00:00', new DateTimeZone('Europe/London'));
        $summer = new DateTimeImmutable('2027-07-01 00:00:00', new DateTimeZone('Europe/London'));

        self::assertSame('+00:00', $winter->format('P'));
        self::assertSame('+01:00', $summer->format('P'));
    }

    public function testProximaViradaDepoisQueJaPassou(): void
    {
        $countdown = new NewYearCountdown();
        $now = new DateTimeImmutable('2027-01-01 10:00:00', new DateTimeZone('America/Sao_Paulo'));

        $next = $countdown->nextNewYear($now, 'America/Sao_Paulo');

        self::assertSame('2028-01-01 00:00:00', $next->format('Y-m-d H:i:s'));
    }

    public function testFusoDesconhecidoEhRejeitado(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new NewYearCountdown())->nextNewYear(new DateTimeImmutable(), 'Marte/Olympus');
    }

    public function testDescricaoDaContagem(): void
    {
        $countdown = new NewYearCountdown();

        self::assertSame('faltam 3h 00min 00s', $countdown->describe(3 * 3600));
        self::assertSame('já virou há 1h 30min 00s', $countdown->describe(-5400));
    }
}
