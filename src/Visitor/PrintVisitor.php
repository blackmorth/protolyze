<?php

namespace Protolyze\Visitor;

use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;

/**
 * Visiteur qui permet de reconstruire un message SIP à partir de son AST
 */
class PrintVisitor implements VisitorInterface
{
    private string $output = '';
    private bool $formatOutput;
    
    /**
     * @param bool $formatOutput Si true, ajoute des retours à la ligne supplémentaires pour une meilleure lisibilité
     */
    public function __construct(bool $formatOutput = false)
    {
        $this->formatOutput = $formatOutput;
    }
    
    /**
     * Visite un nœud de message SIP et construit la représentation complète
     */
    public function visitSipMessage(SipMessageNode $node): string
    {
        $this->output = '';
        
        // Visiter la ligne de départ
        $node->startLine->accept($this);
        
        // Visiter les en-têtes
        foreach ($node->headers as $header) {
            $header->accept($this);
        }
        
        // Ligne vide pour marquer la fin des en-têtes
        $this->output .= "\r\n";
        
        // Visiter le corps s'il existe
        if ($node->body !== null) {
            $node->body->accept($this);
        }
        
        return $this->output;
    }
    
    /**
     * Visite un nœud de ligne de requête
     */
    public function visitRequestLine(RequestLineNode $node): string
    {
        $line = sprintf("%s %s %s\r\n", $node->method, $node->uri, $node->version);
        $this->output .= $line;
        
        if ($this->formatOutput) {
            $this->output .= "\r\n";
        }
        
        return $line;
    }
    
    /**
     * Visite un nœud de ligne de statut
     */
    public function visitStatusLine(StatusLineNode $node): string
    {
        $line = sprintf("%s %d %s\r\n", $node->version, $node->statusCode, $node->reasonPhrase);
        $this->output .= $line;
        
        if ($this->formatOutput) {
            $this->output .= "\r\n";
        }
        
        return $line;
    }
    
    /**
     * Visite un nœud d'en-tête
     */
    public function visitHeader(HeaderNode $node): string
    {
        $header = sprintf("%s: %s\r\n", $node->name, $node->value);
        $this->output .= $header;
        return $header;
    }
    
    /**
     * Visite un nœud de corps
     */
    public function visitBody(BodyNode $node): string
    {
        $this->output .= $node->content;
        // Ajouter un retour à la ligne final si nécessaire
        if ($this->formatOutput && !str_ends_with($node->content, "\n")) {
            $this->output .= "\r\n";
        }
        return $node->content;
    }
    
    /**
     * Retourne le message SIP complet
     */
    public function getOutput(): string
    {
        return $this->output;
    }
} 