<?php

declare(strict_types=1);

namespace Protolyze\Sip;

/**
 * Une seule copie par valeur : les messages d'un même appel répètent Call-ID, From, To et Via, et une
 * capture de plusieurs centaines de milliers de messages doit tenir en mémoire.
 * Le pool vit le temps d'une analyse.
 *
 * @internal Analyzer
 */
final class FieldPool
{
    /** @var array<string, string> */
    private array $strings = [];
    /** @var array<string, NameAddress> */
    private array $addresses = [];
    /** @var array<string, ?Via> */
    private array $vias = [];

    public function string(string $value): string
    {
        return $this->strings[$value] ??= $value;
    }

    public function address(string $value): NameAddress
    {
        return $this->addresses[$value] ??= NameAddress::parse($value);
    }

    public function via(string $value): ?Via
    {
        if (!\array_key_exists($value, $this->vias)) {
            $this->vias[$value] = Via::parse($value);
        }

        return $this->vias[$value];
    }
}
