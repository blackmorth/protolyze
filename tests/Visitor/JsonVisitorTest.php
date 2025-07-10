<?php

namespace Protolyze\Tests\Visitor;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Visitor\JsonVisitor;

class JsonVisitorTest extends TestCase
{
    /**
     * Teste la conversion d'un message SIP en JSON
     */
    public function testVisitSipMessage()
    {
        // Création d'un message SIP
        $startLine = new RequestLineNode('INVITE', 'sip:user@example.com', 'SIP/2.0');
        $headers = [
            new HeaderNode('From', 'sip:caller@example.com'),
            new HeaderNode('To', 'sip:callee@example.com'),
        ];
        $body = new BodyNode('Hello!');
        $message = new SipMessageNode($startLine, $headers, $body);

        $visitor = new JsonVisitor();
        $data = $visitor->visitSipMessage($message);
        $json = $visitor->toJson(JSON_PRETTY_PRINT);

        // Convertir directement pour vérifier
        $expectedData = [
            'type' => 'request',
            'start_line' => [
                'method' => 'INVITE',
                'uri' => 'sip:user@example.com',
                'version' => 'SIP/2.0',
            ],
            'headers' => [
                ['name' => 'From', 'value' => 'sip:caller@example.com'],
                ['name' => 'To', 'value' => 'sip:callee@example.com'],
            ],
            'body' => [
                'content' => 'Hello!',
                'content_type' => 'application/sdp',
            ],
        ];

        $this->assertEquals($expectedData, $data);
        $this->assertJsonStringEqualsJsonString(json_encode($expectedData, JSON_PRETTY_PRINT), $json);
    }

    /**
     * Teste un message SIP sans corps
     */
    public function testVisitSipMessageWithoutBody()
    {
        // Création d'un message SIP sans body
        $startLine = new RequestLineNode('OPTIONS', 'sip:domain.com', 'SIP/2.0');
        $message = new SipMessageNode($startLine);

        $visitor = new JsonVisitor();
        $result = $visitor->visitSipMessage($message);

        $this->assertArrayHasKey('body', $result);
        $this->assertNull($result['body']); // Body should be null in JSON
    }
}
