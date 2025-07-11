<?php

namespace Protolyze\Parser\AST;

use Protolyze\Visitor\VisitorInterface;

/**
 * Représente le corps d'un message SIP
 */
class BodyNode implements Node
{
    /**
     * @param string $content     Contenu du corps
     * @param string $contentType Type de contenu (déduit des en-têtes)
     */
    public function __construct(
        public readonly string $content,
        public readonly string $contentType = "application/sdp",
    ) {
    }

    /**
     * Implémentation de la méthode accept du pattern Visitor
     */
    public function accept(mixed $visitor): mixed
    {
        if ($visitor instanceof VisitorInterface) {
            return $visitor->visitBody($this);
        }
        return null;
    }
}
