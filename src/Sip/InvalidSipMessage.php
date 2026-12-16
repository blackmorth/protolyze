<?php

declare(strict_types=1);

namespace Protolyze\Sip;

/**
 * Le message n'est pas du SIP, ou il lui manque un champ sans lequel on ne peut pas le rattacher (§8.1.1).
 */
final class InvalidSipMessage extends \InvalidArgumentException
{
}
