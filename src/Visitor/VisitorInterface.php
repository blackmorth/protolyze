<?php

namespace Protolyze\Visitor;

use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;

/**
 * Interface pour le pattern Visitor qui permet de parcourir l'AST
 */
interface VisitorInterface
{
    /**
     * Visite un nœud de message SIP
     */
    public function visitSipMessage(SipMessageNode $node): mixed;
    
    /**
     * Visite un nœud de ligne de requête
     */
    public function visitRequestLine(RequestLineNode $node): mixed;
    
    /**
     * Visite un nœud de ligne de statut
     */
    public function visitStatusLine(StatusLineNode $node): mixed;
    
    /**
     * Visite un nœud d'en-tête
     */
    public function visitHeader(HeaderNode $node): mixed;
    
    /**
     * Visite un nœud de corps
     */
    public function visitBody(BodyNode $node): mixed;
} 
