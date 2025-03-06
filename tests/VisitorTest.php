<?php

namespace Protolyze\Tests;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;
use Protolyze\Visitor\DebugVisitor;
use Protolyze\Visitor\JsonVisitor;
use Protolyze\Visitor\PrintVisitor;

class VisitorTest extends TestCase
{
    /**
     * Crée un AST de requête pour les tests
     */
    private function createRequestAST(): SipMessageNode
    {
        $startLine = new RequestLineNode('INVITE', 'sip:alice@atlanta.com', 'SIP/2.0');
        
        $headers = [
            new HeaderNode('Via', 'SIP/2.0/UDP pc33.atlanta.com;branch=z9hG4bK776asdhds'),
            new HeaderNode('To', 'Alice <sip:alice@atlanta.com>'),
            new HeaderNode('From', 'Bob <sip:bob@biloxi.com>;tag=1928301774'),
            new HeaderNode('Call-ID', 'a84b4c76e66710@pc33.atlanta.com'),
            new HeaderNode('CSeq', '314159 INVITE'),
            new HeaderNode('Content-Type', 'application/sdp'),
            new HeaderNode('Content-Length', '142'),
        ];
        
        $body = new BodyNode(
            "v=0\r\no=bob 53655765 2353687637 IN IP4 pc33.atlanta.com\r\ns=Session SDP\r\nt=0 0",
            'application/sdp'
        );
        
        return new SipMessageNode($startLine, $headers, $body);
    }
    
    /**
     * Crée un AST de réponse pour les tests
     */
    private function createResponseAST(): SipMessageNode
    {
        $startLine = new StatusLineNode('SIP/2.0', 200, 'OK');
        
        $headers = [
            new HeaderNode('Via', 'SIP/2.0/UDP pc33.atlanta.com;branch=z9hG4bK776asdhds'),
            new HeaderNode('To', 'Alice <sip:alice@atlanta.com>;tag=1928301774'),
            new HeaderNode('From', 'Bob <sip:bob@biloxi.com>;tag=a73kszlfl'),
            new HeaderNode('Call-ID', 'a84b4c76e66710@pc33.atlanta.com'),
            new HeaderNode('CSeq', '314159 INVITE'),
            new HeaderNode('Content-Type', 'application/sdp'),
            new HeaderNode('Content-Length', '131'),
        ];
        
        $body = new BodyNode(
            "v=0\r\no=alice 2890844527 2890844527 IN IP4 atlanta.com\r\ns=Session SDP\r\nc=IN IP4 192.0.2.4",
            'application/sdp'
        );
        
        return new SipMessageNode($startLine, $headers, $body);
    }
    
    /**
     * Test du PrintVisitor avec un AST de requête
     */
    public function testPrintVisitorWithRequest(): void
    {
        $ast = $this->createRequestAST();
        $visitor = new PrintVisitor(false);
        
        $output = $ast->accept($visitor);
        
        // Vérifier la sortie
        $this->assertStringContainsString('INVITE sip:alice@atlanta.com SIP/2.0', $output);
        $this->assertStringContainsString('Via: SIP/2.0/UDP pc33.atlanta.com;branch=z9hG4bK776asdhds', $output);
        $this->assertStringContainsString('v=0', $output);
    }
    
    /**
     * Test du PrintVisitor avec un AST de réponse
     */
    public function testPrintVisitorWithResponse(): void
    {
        $ast = $this->createResponseAST();
        $visitor = new PrintVisitor(false);
        
        $output = $ast->accept($visitor);
        
        // Vérifier la sortie
        $this->assertStringContainsString('SIP/2.0 200 OK', $output);
        $this->assertStringContainsString('To: Alice <sip:alice@atlanta.com>;tag=1928301774', $output);
        $this->assertStringContainsString('v=0', $output);
    }
    
    /**
     * Test du JsonVisitor
     */
    public function testJsonVisitor(): void
    {
        $ast = $this->createRequestAST();
        $visitor = new JsonVisitor();
        
        $data = $ast->accept($visitor);
        $json = $visitor->toJson();
        
        // Vérifier le résultat
        $this->assertIsArray($data);
        $this->assertEquals('request', $data['type']);
        
        $decodedJson = json_decode($json, true);
        $this->assertIsArray($decodedJson);
        $this->assertEquals('request', $decodedJson['type']);
        $this->assertEquals('INVITE', $decodedJson['start_line']['method']);
    }
    
    /**
     * Test du DebugVisitor
     */
    public function testDebugVisitor(): void
    {
        $ast = $this->createRequestAST();
        $visitor = new DebugVisitor();
        
        $output = $ast->accept($visitor);
        
        // Vérifier la sortie
        $this->assertStringContainsString('SipMessageNode', $output);
        $this->assertStringContainsString('type: REQUEST', $output);
        $this->assertStringContainsString('RequestLineNode', $output);
        $this->assertStringContainsString('method: INVITE', $output);
    }
} 