<?php

namespace Protolyze\Tests;

use PHPUnit\Framework\TestCase;
use Protolyze\Protolyze;

class ProtolyzeTest extends TestCase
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

    /**
     * Test de la tokenization via l'API principale
     */
    public function testTokenize(): void
    {
        $protolyze = new Protolyze();
        $tokens = $protolyze->tokenize($this->requestMessage);
        
        $this->assertNotEmpty($tokens);
    }
    
    /**
     * Test du parsing via l'API principale
     */
    public function testParse(): void
    {
        $protolyze = new Protolyze();
        $ast = $protolyze->parse($this->requestMessage);
        
        $this->assertTrue($ast->isRequest());
        $this->assertEquals('INVITE', $ast->startLine->method);
    }
    
    /**
     * Test de la conversion en chaîne (toString)
     */
    public function testToString(): void
    {
        $protolyze = new Protolyze();
        $ast = $protolyze->parse($this->requestMessage);
        $string = $protolyze->toString($ast);
        
        $this->assertStringContainsString('INVITE sip:bob@biloxi.com SIP/2.0', $string);
        $this->assertStringContainsString('From: Alice <sip:alice@atlanta.com>;tag=1928301774', $string);
    }
    
    /**
     * Test de la conversion en JSON
     */
    public function testToJson(): void
    {
        $protolyze = new Protolyze();
        $ast = $protolyze->parse($this->requestMessage);
        $json = $protolyze->toJson($ast);
        
        $data = json_decode($json, true);
        $this->assertIsArray($data);
        $this->assertEquals('request', $data['type']);
        $this->assertEquals('INVITE', $data['start_line']['method']);
    }
    
    /**
     * Test de la normalisation de message
     */
    public function testNormalize(): void
    {
        $protolyze = new Protolyze();
        $normalized = $protolyze->normalize($this->requestMessage);
        
        $this->assertStringContainsString('INVITE sip:bob@biloxi.com SIP/2.0', $normalized);
        
        // Parse à nouveau le résultat normalisé pour vérifier sa validité
        $ast = $protolyze->parse($normalized);
        $this->assertTrue($ast->isRequest());
        $this->assertEquals('INVITE', $ast->startLine->method);
    }
    
    /**
     * Test du mode debug
     */
    public function testDebug(): void
    {
        $protolyze = new Protolyze();
        $protolyze->setVerbose(true);
        $debugOutput = $protolyze->debug($this->requestMessage);
        
        $this->assertStringContainsString('Tokens:', $debugOutput);
        $this->assertStringContainsString('SipMessageNode', $debugOutput);
    }
} 