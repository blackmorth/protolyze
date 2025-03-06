<?php

namespace Protolyze\Parser\AST;

use Protolyze\Visitor\VisitorInterface;

/**
 * Représente un message SIP complet avec une ligne de départ (requête ou statut),
 * des en-têtes et un corps.
 */
class SipMessageNode implements Node
{
    /**
     * @param RequestLineNode|StatusLineNode $startLine Ligne de départ (requête ou statut)
     * @param HeaderNode[] $headers Liste des en-têtes
     * @param BodyNode|null $body Corps du message (optionnel)
     */
    public function __construct(
        public readonly RequestLineNode|StatusLineNode $startLine,
        public readonly array $headers = [],
        public readonly ?BodyNode $body = null
    ) {
        // Validation des headers pour s'assurer que ce sont tous des HeaderNode
        foreach ($headers as $header) {
            if (!$header instanceof HeaderNode) {
                throw new \InvalidArgumentException(
                    'Tous les en-têtes doivent être des instances de HeaderNode'
                );
            }
        }
    }

    /**
     * Indique si ce message est une requête
     */
    public function isRequest(): bool
    {
        return $this->startLine instanceof RequestLineNode;
    }

    /**
     * Indique si ce message est une réponse
     */
    public function isResponse(): bool
    {
        return $this->startLine instanceof StatusLineNode;
    }

    /**
     * Trouve un en-tête par son nom (insensible à la casse)
     */
    public function getHeader(string $name): ?HeaderNode
    {
        $lowerName = strtolower($name);
        foreach ($this->headers as $header) {
            if (strtolower($header->name) === $lowerName) {
                return $header;
            }
        }
        return null;
    }

    /**
     * Implémentation de la méthode accept du pattern Visitor
     */
    public function accept(mixed $visitor): mixed
    {
        if ($visitor instanceof VisitorInterface) {
            return $visitor->visitSipMessage($this);
        }
        return null;
    }
}
