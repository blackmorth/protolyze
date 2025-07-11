<?php

namespace Protolyze\Parser\AST;

use Protolyze\Visitor\VisitorInterface;

/**
 * Représente une ligne de requête SIP (ex: INVITE sip:user@domain.com SIP/2.0)
 */
class RequestLineNode implements Node
{
    /**
     * @param string $method  Méthode SIP (INVITE, REGISTER,
     *                        etc.)
     * @param string $uri     URI de la
     *                        requête
     * @param string $version Version SIP (généralement "SIP/2.0")
     */
    public function __construct(
        public readonly string $method,
        public readonly string $uri,
        public readonly string $version,
    ) {
    }

    /**
     * Implémentation de la méthode accept du pattern Visitor
     */
    public function accept(mixed $visitor): mixed
    {
        if ($visitor instanceof VisitorInterface) {
            return $visitor->visitRequestLine($this);
        }
        return null;
    }
}
