<?php

namespace Protolyze\Tests;

use PHPUnit\Framework\TestCase;
use Protolyze\Exception\ParserException;
use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;
use Protolyze\Parser\Parser;

class ParserTest extends TestCase
{
    private string $requestMessage = <<<SIP
INVITE sip:bob@biloxi.com SIP/2.0
Via: SIP/2.0/UDP pc33.atlanta.com;branch=z9hG4bK776asdhds
Max-Forwards: 70
To: Bob <sip:bob@biloxi.com>
From: Alice <sip:alice@atlanta.com>;tag=1928301774
Call-ID: a84b4c76e66710@pc33.atlanta.com
CSeq: 314159 INVITE
Contact: <sip:alice@pc33.atlanta.com>
Content-Type: application/sdp
Content-Length: 142

v=0
o=alice 53655765 2353687637 IN IP4 pc33.atlanta.com
s=Session SDP
t=0 0
c=IN IP4 pc33.atlanta.com
m=audio 49172 RTP/AVP 0
a=rtpmap:0 PCMU/8000
SIP;

    private string $responseMessage = <<<SIP
SIP/2.0 200 OK
Via: SIP/2.0/UDP server10.biloxi.com;branch=z9hG4bKnashds8
Via: SIP/2.0/UDP bigbox3.site3.atlanta.com;branch=z9hG4bK77ef4c2312983.1
Via: SIP/2.0/UDP pc33.atlanta.com;branch=z9hG4bK776asdhds
To: Bob <sip:bob@biloxi.com>;tag=a6c85cf
From: Alice <sip:alice@atlanta.com>;tag=1928301774
Call-ID: a84b4c76e66710@pc33.atlanta.com
CSeq: 314159 INVITE
Contact: <sip:bob@192.0.2.4>
Content-Type: application/sdp
Content-Length: 131

v=0
o=bob 2890844527 2890844527 IN IP4 biloxi.com
s=Session SDP
c=IN IP4 192.0.2.4
t=0 0
m=audio 3456 RTP/AVP 0
a=rtpmap:0 PCMU/8000
SIP;

    /**
     * Test du parsing d'une requête SIP
     */
    public function testParseRequest(): void
    {
        $parser = new Parser();
        $ast = $parser->parse($this->requestMessage);
        
        // Vérifier que c'est bien une requête
        $this->assertTrue($ast->isRequest());
        $this->assertFalse($ast->isResponse());
        
        // Vérifier la ligne de requête
        $this->assertInstanceOf(RequestLineNode::class, $ast->startLine);
        $this->assertEquals('INVITE', $ast->startLine->method);
        $this->assertEquals('sip:bob@biloxi.com', $ast->startLine->uri);
        $this->assertEquals('SIP/2.0', $ast->startLine->version);
        
        // Vérifier les en-têtes
        $this->assertNotEmpty($ast->headers);
        
        // Vérifier un en-tête spécifique
        $fromHeader = $ast->getHeader('From');
        $this->assertNotNull($fromHeader);
        $this->assertEquals('From', $fromHeader->name);
        $this->assertEquals('Alice <sip:alice@atlanta.com>;tag=1928301774', $fromHeader->value);
        
        // Vérifier le corps du message
        $this->assertInstanceOf(BodyNode::class, $ast->body);
        $this->assertStringContainsString('v=0', $ast->body->content);
        $this->assertEquals('application/sdp', $ast->body->contentType);
    }
    
    /**
     * Test du parsing d'une réponse SIP
     */
    public function testParseResponse(): void
    {
        $parser = new Parser();
        $ast = $parser->parse($this->responseMessage);
        
        // Vérifier que c'est bien une réponse
        $this->assertTrue($ast->isResponse());
        $this->assertFalse($ast->isRequest());
        
        // Vérifier la ligne de statut
        $this->assertInstanceOf(StatusLineNode::class, $ast->startLine);
        $this->assertEquals('SIP/2.0', $ast->startLine->version);
        $this->assertEquals(200, $ast->startLine->statusCode);
        $this->assertEquals('OK', $ast->startLine->reasonPhrase);
        
        // Vérifier les en-têtes
        $this->assertNotEmpty($ast->headers);
        
        // Vérifier un en-tête spécifique
        $callIdHeader = $ast->getHeader('Call-ID');
        $this->assertNotNull($callIdHeader);
        $this->assertEquals('Call-ID', $callIdHeader->name);
        $this->assertEquals('a84b4c76e66710@pc33.atlanta.com', $callIdHeader->value);
        
        // Vérifier le corps du message
        $this->assertInstanceOf(BodyNode::class, $ast->body);
        $this->assertStringContainsString('v=0', $ast->body->content);
        $this->assertEquals('application/sdp', $ast->body->contentType);
    }
    
    /**
     * Test du parsing d'un message SIP invalide
     */
    public function testParseInvalidMessage(): void
    {
        $parser = new Parser();
        $invalidMessage = "Ceci n'est pas un message SIP valide";
        
        $this->expectException(ParserException::class);
        $parser->parse($invalidMessage);
    }
    
    /**
     * Test du parsing d'un message SIP sans corps
     */
    public function testParseMessageWithoutBody(): void
    {
        $parser = new Parser();
        $messageWithoutBody = <<<SIP
REGISTER sip:registrar.biloxi.com SIP/2.0
Via: SIP/2.0/UDP pc33.atlanta.com;branch=z9hG4bK776asdhds
Max-Forwards: 70
To: Bob <sip:bob@biloxi.com>
From: Bob <sip:bob@biloxi.com>;tag=a73kszlfl
Call-ID: 1j9FpLxk3uxtm8tn@biloxi.com
CSeq: 1 REGISTER
Contact: <sip:bob@192.0.2.4>
Expires: 3600
Content-Length: 0

SIP;
        
        $ast = $parser->parse($messageWithoutBody);
        
        // Vérifier que c'est bien une requête
        $this->assertTrue($ast->isRequest());
        
        // Vérifier la ligne de requête
        $this->assertInstanceOf(RequestLineNode::class, $ast->startLine);
        $this->assertEquals('REGISTER', $ast->startLine->method);
        
        // Vérifier les en-têtes
        $this->assertNotEmpty($ast->headers);
        
        // Vérifier que le corps est vide
        $this->assertNull($ast->body);
    }
}
