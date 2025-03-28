<?php

namespace Protolyze\Tests\Parser\AST;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Visitor\VisitorInterface;

class RequestLineNodeTest extends TestCase
{
    /**
     * Teste la création d'une instance de RequestLineNode
     */
    public function testConstructor()
    {
        $node = new RequestLineNode('INVITE', 'sip:user@domain.com', 'SIP/2.0');

        $this->assertEquals('INVITE', $node->method);
        $this->assertEquals('sip:user@domain.com', $node->uri);
        $this->assertEquals('SIP/2.0', $node->version);
    }

    /**
     * Teste la méthode accept avec un visiteur
     */
    public function testAcceptVisitorCallsVisitRequestLine()
    {
        $node = new RequestLineNode('INVITE', 'sip:user@domain.com', 'SIP/2.0');
        
        $visitor = $this->createMock(VisitorInterface::class);
        $visitor->expects($this->once())
                ->method('visitRequestLine')
                ->with($node)
                ->willReturn('Visited');

        $result = $node->accept($visitor);

        $this->assertEquals('Visited', $result);
    }

    /**
     * Teste le comportement de accept avec un visiteur non valide
     */
    public function testAcceptNonVisitor()
    {
        $node = new RequestLineNode('REGISTER', 'sip:example.com', 'SIP/2.0');
        $result = $node->accept('invalid_visitor');

        $this->assertNull($result);
    }
}