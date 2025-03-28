<?php

namespace Protolyze\Tests\Parser\AST;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Visitor\VisitorInterface;

class SipMessageNodeTest extends TestCase
{
    /**
     * Teste la création d'une instance de SipMessageNode
     */
    public function testConstructor()
    {
        $startLine = new RequestLineNode('INVITE', 'sip:user@domain.com', 'SIP/2.0');
        $headers = [
            new HeaderNode('From', 'sip:user@example.com'),
            new HeaderNode('To', 'sip:receiver@example.com')
        ];
        $body = new BodyNode('This is the body');

        $message = new SipMessageNode($startLine, $headers, $body);

        $this->assertSame($startLine, $message->startLine);
        $this->assertCount(2, $message->headers);
        $this->assertSame($body, $message->body);
    }

    /**
     * Teste la méthode getHeader pour trouver un en-tête par son nom
     */
    public function testGetHeader()
    {
        $headers = [
            new HeaderNode('From', 'sip:user@example.com'),
            new HeaderNode('To', 'sip:receiver@example.com')
        ];
        $startLine = new RequestLineNode('INVITE', 'sip:user@domain.com', 'SIP/2.0');
        $message = new SipMessageNode($startLine, $headers);

        $this->assertSame($headers[0], $message->getHeader('From'));
        $this->assertSame($headers[1], $message->getHeader('To'));
        $this->assertNull($message->getHeader('Non-Existent-Header'));
    }

    /**
     * Teste les méthodes isRequest et isResponse
     */
    public function testIsRequestAndIsResponse()
    {
        $requestLine = new RequestLineNode('INVITE', 'sip:user@domain.com', 'SIP/2.0');
        $message = new SipMessageNode($requestLine);

        $this->assertTrue($message->isRequest());
        $this->assertFalse($message->isResponse());
    }

    /**
     * Teste la méthode accept avec un visiteur
     */
    public function testAcceptVisitorCallsVisitSipMessage()
    {
        $startLine = new RequestLineNode('REGISTER', 'sip:example.com', 'SIP/2.0');
        $message = new SipMessageNode($startLine);

        $visitor = $this->createMock(VisitorInterface::class);
        $visitor->expects($this->once())
                ->method('visitSipMessage')
                ->with($message)
                ->willReturn('Visited');

        $result = $message->accept($visitor);

        $this->assertEquals('Visited', $result);
    }
}