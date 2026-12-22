<?php

declare(strict_types=1);

namespace NewYearCountdown;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use InvalidArgumentException;

/**
 * Virada do ano por fuso horário.
 *
 * A regra que sustenta tudo: instante é um ponto único no tempo e se
 * guarda/compara em UTC; fuso horário é só a forma de exibir esse ponto
 * em cada lugar. "01/01 às 00:00" sem fuso não é um instante — é um
 * horário de parede que acontece em momentos diferentes pelo mundo.
 *
 * Por isso cada virada é construída com DateTimeZone de nome
 * (America/Sao_Paulo), nunca com offset fixo (-03:00): o nome carrega
 * as regras históricas e futuras daquele lugar, incluindo horário de
 * verão quando ele existe. Offset fixo congela a regra de hoje.
 */
final class NewYearCountdown
{
    /**
     * Para um ano-alvo e um instante de referência, calcula a virada
     * em cada fuso: o horário local, o mesmo instante em UTC e quanto
     * falta (negativo quando aquele fuso já virou).
     *
     * @param list<string> $timezones nomes IANA, ex.: America/Sao_Paulo
     *
     * @return list<array{
     *     timezone: string,
     *     local: DateTimeImmutable,
     *     utc: DateTimeImmutable,
     *     secondsRemaining: int,
     *     alreadyTurned: bool
     * }>
     */
    public function report(int $year, DateTimeImmutable $now, array $timezones): array
    {
        if ($timezones === []) {
            throw new InvalidArgumentException('Informe pelo menos um fuso horário.');
        }

        $utc = new DateTimeZone('UTC');
        $entries = [];

        foreach ($timezones as $name) {
            $zone = $this->zone($name);

            $local = new DateTimeImmutable(
                sprintf('%04d-01-01 00:00:00', $year),
                $zone
            );
            $inUtc = $local->setTimezone($utc);

            // Comparação entre instantes: o fuso do $now não importa,
            // porque DateTimeImmutable compara o ponto no tempo.
            $secondsRemaining = $inUtc->getTimestamp() - $now->getTimestamp();

            $entries[] = [
                'timezone' => $name,
                'local' => $local,
                'utc' => $inUtc,
                'secondsRemaining' => $secondsRemaining,
                'alreadyTurned' => $secondsRemaining <= 0,
            ];
        }

        // Quem vira primeiro aparece primeiro: ordena pelo instante UTC.
        usort(
            $entries,
            static fn (array $a, array $b): int =>
                $a['utc']->getTimestamp() <=> $b['utc']->getTimestamp()
        );

        return $entries;
    }

    /**
     * Próxima virada a partir de um instante, num fuso: se o instante
     * já passou do Ano Novo daquele lugar, é a do ano seguinte.
     */
    public function nextNewYear(DateTimeImmutable $now, string $timezone): DateTimeImmutable
    {
        $zone = $this->zone($timezone);
        $localNow = $now->setTimezone($zone);
        $year = (int) $localNow->format('Y');

        $candidate = new DateTimeImmutable(
            sprintf('%04d-01-01 00:00:00', $year),
            $zone
        );

        if ($candidate->getTimestamp() <= $now->getTimestamp()) {
            $candidate = new DateTimeImmutable(
                sprintf('%04d-01-01 00:00:00', $year + 1),
                $zone
            );
        }

        return $candidate;
    }

    /**
     * Duração legível a partir dos segundos, com sinal: positivo é
     * contagem regressiva, negativo é "já virou há tanto tempo".
     */
    public function describe(int $secondsRemaining): string
    {
        $absolute = abs($secondsRemaining);
        $hours = intdiv($absolute, 3600);
        $minutes = intdiv($absolute % 3600, 60);
        $seconds = $absolute % 60;

        $duration = sprintf('%dh %02dmin %02ds', $hours, $minutes, $seconds);

        return match (true) {
            $secondsRemaining > 0 => 'faltam ' . $duration,
            $secondsRemaining < 0 => 'já virou há ' . $duration,
            default => 'virando agora',
        };
    }

    private function zone(string $name): DateTimeZone
    {
        try {
            return new DateTimeZone($name);
        } catch (Exception) {
            throw new InvalidArgumentException(
                sprintf('Fuso horário desconhecido: %s. Use nome IANA, ex.: America/Sao_Paulo.', $name)
            );
        }
    }
}
