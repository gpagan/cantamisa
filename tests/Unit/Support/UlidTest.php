<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Support;

use CantaMisa\Support\Ulid;
use PHPUnit\Framework\TestCase;

final class UlidTest extends TestCase
{
    public function test_genera_un_ulid_de_26_caracteres_validos(): void
    {
        $ulid = Ulid::generar();

        self::assertSame(26, strlen($ulid));
        self::assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $ulid);
    }

    public function test_genera_valores_distintos_en_llamadas_sucesivas(): void
    {
        $primero = Ulid::generar();
        $segundo = Ulid::generar();

        self::assertNotSame($primero, $segundo);
    }
}
