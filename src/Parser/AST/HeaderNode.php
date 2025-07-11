<?php

namespace Protolyze\Parser\AST;

use Protolyze\Visitor\VisitorInterface;

/**
 * Représente un en-tête SIP (ex: From: sip:user@domain.com)
 */
class HeaderNode implements Node
{
    /**
     * @param string $name  Nom de
     *                      l'en-tête
     * @param string $value Valeur de l'en-tête
     */
    public function __construct(
        public readonly string $name,
        public readonly string $value,
    ) {
    }

    /**
     * Implémentation de la méthode accept du pattern Visitor
     */
    public function accept(mixed $visitor): mixed
    {
        if ($visitor instanceof VisitorInterface) {
            return $visitor->visitHeader($this);
        }
        return null;
    }
}
