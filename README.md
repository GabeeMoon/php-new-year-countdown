# Virada do ano por fuso horário em PHP

A virada do ano em vários fusos a partir de um instante dado: horário
local, o mesmo instante em UTC e quanto falta (ou há quanto tempo já
virou). PHP 8, sem biblioteca externa.

## Como funciona

- Instante se guarda e se compara em UTC; fuso é só exibição.
  "01/01 às 00:00" sem fuso não é um instante — é um horário de parede
  que acontece em momentos diferentes pelo mundo.
- Fuso sempre com nome IANA (`America/Sao_Paulo`), nunca offset fixo:
  o nome carrega as regras do lugar, incluindo horário de verão quando
  ele existe. Auckland vira em UTC+13; Londres é UTC+0 em janeiro e
  UTC+1 em julho.
- `DateTimeImmutable` evita que um cálculo altere o instante de outro
  por efeito colateral.
- `nextNewYear()` devolve a próxima virada de um fuso a partir de um
  instante; `describe()` formata a contagem com sinal.

```php
$now = new DateTimeImmutable('2026-12-31 21:00:00', new DateTimeZone('America/Sao_Paulo'));
$report = (new NewYearCountdown())->report(2027, $now, [
    'Pacific/Auckland', 'Europe/London', 'America/Sao_Paulo',
]);
```

## Rodando

```bash
composer install
php demo.php
vendor/bin/phpunit
```

Requer PHP >= 8.2.
