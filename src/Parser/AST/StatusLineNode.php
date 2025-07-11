<?php

namespace Protolyze\Parser\AST;

use Protolyze\Visitor\VisitorInterface;
use Protolyze\SIP\SipResponseCode;

/**
 * Représente une ligne de statut SIP (ex: SIP/2.0 200 OK)
 */
class StatusLineNode implements Node
{
    /**
     * @param string          $version      Version SIP
     *                                      (généralement
     *                                      "SIP/2.0")
     * @param SipResponseCode $statusCode   Code de statut (200, 404, etc.)
     * @param string          $reasonPhrase Phrase de raison (OK, Not Found, etc.)
     */
    public function __construct(
        public readonly string $version,
        public readonly SipResponseCode $statusCode,
        public readonly string $reasonPhrase,
    ) {
    }

    /**
     * Implémentation de la méthode accept du pattern Visitor
     */
    public function accept(mixed $visitor): mixed
    {
        if ($visitor instanceof VisitorInterface) {
            return $visitor->visitStatusLine($this);
        }

        return null;
    }
}
