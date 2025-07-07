<?php

namespace Protolyze\Visitor;

use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;

/**
 * Visiteur qui convertit un message SIP en représentation JSON
 */
class JsonVisitor implements VisitorInterface
{
    private array $data = [];
    
    /**
     * Visite un nœud de message SIP et construit la représentation JSON
     */
    public function visitSipMessage(SipMessageNode $node): array
    {
        $this->data = [
            'type' => $node->isRequest() ? 'request' : 'response'
        ];
        
        // Visiter la ligne de départ
        $startLineData = $node->startLine->accept($this);
        $this->data['start_line'] = $startLineData;
        
        // Collecter les en-têtes
        $headers = [];
        foreach ($node->headers as $header) {
            $headerData = $header->accept($this);
            $headers[] = $headerData;
        }
        $this->data['headers'] = $headers;
        
        // Collecter le corps s'il existe
        if ($node->body !== null) {
            $bodyData = $node->body->accept($this);
            $this->data['body'] = $bodyData;
        } else {
            $this->data['body'] = null;
        }
        
        return $this->data;
    }
    
    /**
     * Visite un nœud de ligne de requête
     */
    public function visitRequestLine(RequestLineNode $node): array
    {
        return [
            'method' => $node->method,
            'uri' => $node->uri,
            'version' => $node->version
        ];
    }
    
    /**
     * Visite un nœud de ligne de statut
     */
    public function visitStatusLine(StatusLineNode $node): array
    {
        return [
            'version' => $node->version,
            'status_code' => $node->statusCode->value,
            'reason_phrase' => $node->reasonPhrase
        ];
    }
    
    /**
     * Visite un nœud d'en-tête
     */
    public function visitHeader(HeaderNode $node): array
    {
        return [
            'name' => $node->name,
            'value' => $node->value
        ];
    }
    
    /**
     * Visite un nœud de corps
     */
    public function visitBody(BodyNode $node): array
    {
        return [
            'content' => $node->content,
            'content_type' => $node->contentType
        ];
    }
    
    /**
     * Retourne la représentation JSON du message SIP
     */
    public function toJson(int $options = 0): string
    {
        return json_encode($this->data, $options);
    }
    
    /**
     * Retourne les données brutes
     */
    public function getData(): array
    {
        return $this->data;
    }
} 
