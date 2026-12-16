<?php

declare(strict_types=1);

namespace Protolyze\Sip;

/**
 * Découpage des champs SIP dont Protolyze a besoin (RFC 3261 §25.1) : listes séparées par des virgules,
 * paramètres ";nom=valeur", adresses "Nom" <uri>;tag=…. Les guillemets et les chevrons protègent leur contenu.
 *
 * @internal
 */
final class HeaderFields
{
    /**
     * Valeurs d'un champ à valeurs multiples ("Via: a, b" donne ["a", "b"]).
     *
     * @return list<string>
     */
    public static function splitList(string $value): array
    {
        return array_values(array_filter(
            array_map(trim(...), self::splitOutside($value, ',')),
            static fn (string $item): bool => $item !== ''
        ));
    }

    /**
     * Paramètres qui suivent la partie principale d'une valeur, noms en minuscules.
     *
     * @return array<string, string> un paramètre sans valeur ("lr") vaut ""
     */
    public static function parameters(string $value): array
    {
        $parameters = [];
        foreach (\array_slice(self::splitOutside($value, ';'), 1) as $parameter) {
            [$name, $parameterValue] = array_map(trim(...), explode('=', $parameter, 2)) + [1 => ''];
            if ($name !== '') {
                $parameters[strtolower($name)] = trim($parameterValue, '"');
            }
        }

        return $parameters;
    }

    /**
     * Partie principale d'une valeur, avant ses paramètres.
     */
    public static function main(string $value): string
    {
        return trim(self::splitOutside($value, ';')[0]);
    }

    /**
     * Coupe sur le séparateur, sauf entre guillemets ou entre chevrons (l'URI d'un name-addr a ses propres ";").
     *
     * @param ','|';' $separator
     *
     * @return non-empty-list<string>
     */
    private static function splitOutside(string $value, string $separator): array
    {
        if (!str_contains($value, '"') && !str_contains($value, '<')) {
            return explode($separator, $value);
        }
        // Une chaîne entre guillemets ou entre chevrons est sautée en bloc ((*SKIP)(*F)) : seuls restent les séparateurs du dehors.
        $pieces = preg_split('/(?:"(?:[^"\\\\]|\\\\.)*+"?|<[^>]*+>?)(*SKIP)(*F)|' . preg_quote($separator, '/') . '/s', $value);

        return $pieces === false ? [$value] : $pieces;
    }
}
