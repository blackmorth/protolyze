<?php

namespace Protolyze\Visitor;

use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;

/**
 * Visiteur qui génère une représentation textuelle détaillée de l'AST pour le débogage
 */
class DebugVisitor implements VisitorInterface
{
    private string $output = '';
    private int $indentLevel = 0;
    private string $indentStr = '  '; // 2 espaces par niveau d'indentation
    
    /**
     * Visite un nœud de message SIP et construit une représentation hiérarchique
     */
    public function visitSipMessage(SipMessageNode $node): string
    {
        $this->output = '';
        $this->indentLevel = 0;
        
        $this->writeLine('SipMessageNode {');
        $this->indentLevel++;
        
        $this->writeLine('type: ' . ($node->isRequest() ? 'REQUEST' : 'RESPONSE'));
        
        // Visiter la ligne de départ
        $this->writeLine('startLine:');
        $this->indentLevel++;
        $node->startLine->accept($this);
        $this->indentLevel--;
        
        // Visiter les en-têtes
        $this->writeLine('headers: [');
        $this->indentLevel++;
        foreach ($node->headers as $header) {
            $header->accept($this);
        }
        $this->indentLevel--;
        $this->writeLine(']');
        
        // Visiter le corps s'il existe
        if ($node->body !== null) {
            $this->writeLine('body:');
            $this->indentLevel++;
            $node->body->accept($this);
            $this->indentLevel--;
        } else {
            $this->writeLine('body: null');
        }
        
        $this->indentLevel--;
        $this->writeLine('}');
        
        return $this->output;
    }
    
    /**
     * Visite un nœud de ligne de requête
     */
    public function visitRequestLine(RequestLineNode $node): string
    {
        $this->writeLine('RequestLineNode {');
        $this->indentLevel++;
        
        $this->writeLine('method: ' . $node->method);
        $this->writeLine('uri: ' . $node->uri);
        $this->writeLine('version: ' . $node->version);
        
        $this->indentLevel--;
        $this->writeLine('}');
        
        return $this->output;
    }
    
    /**
     * Visite un nœud de ligne de statut
     */
    public function visitStatusLine(StatusLineNode $node): string
    {
        $this->writeLine('StatusLineNode {');
        $this->indentLevel++;
        
        $this->writeLine('version: ' . $node->version);
        $this->writeLine('statusCode: ' . $node->statusCode);
        $this->writeLine('reasonPhrase: ' . $node->reasonPhrase);
        
        $this->indentLevel--;
        $this->writeLine('}');
        
        return $this->output;
    }
    
    /**
     * Visite un nœud d'en-tête
     */
    public function visitHeader(HeaderNode $node): string
    {
        $this->writeLine('HeaderNode {');
        $this->indentLevel++;
        
        $this->writeLine('name: ' . $node->name);
        $this->writeLine('value: ' . $node->value);
        
        $this->indentLevel--;
        $this->writeLine('}');
        
        return $this->output;
    }
    
    /**
     * Visite un nœud de corps
     */
    public function visitBody(BodyNode $node): string
    {
        $this->writeLine('BodyNode {');
        $this->indentLevel++;
        
        $this->writeLine('contentType: ' . $node->contentType);
        
        // Limiter l'affichage du contenu pour éviter de saturer la sortie
        $content = $node->content;
        if (strlen($content) > 100) {
            $content = substr($content, 0, 97) . '...';
        }
        // Échapper les caractères spéciaux
        $content = addcslashes($content, "\r\n\t");
        $this->writeLine('content: "' . $content . '"');
        
        $this->indentLevel--;
        $this->writeLine('}');
        
        return $this->output;
    }
    
    /**
     * Écrit une ligne indentée dans la sortie
     */
    private function writeLine(string $text): void
    {
        $indent = str_repeat($this->indentStr, $this->indentLevel);
        $this->output .= $indent . $text . PHP_EOL;
    }
    
    /**
     * Retourne la représentation textuelle de l'AST
     */
    public function getOutput(): string
    {
        return $this->output;
    }
} 
