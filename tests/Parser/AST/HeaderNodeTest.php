<?php

namespace Protolyze\Tests\Parser\AST;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Visitor\VisitorInterface;

class HeaderNodeTest extends TestCase
{
    /**
     * Teste la création d'une instance de HeaderNode
     */
    public function testConstructor()
    {
        $header = new HeaderNode('Content-Type', 'application/sdp');

        $this->assertEquals('Content-Type', $header->name);
        $this->assertEquals('application/sdp', $header->value);
    }

    /**
     * Teste la méthode accept avec un visiteur
     */
    public function testAcceptVisitorCallsVisitHeader()
    {
        $header = new HeaderNode('Via', 'SIP/2.0/UDP proxy.server.com');
        
        $visitor = $this->createMock(VisitorInterface::class);
        $visitor->expects($this->once())
                ->method('visitHeader')
                ->with($header)
                ->willReturn('Visited');

        $result = $header->accept($visitor);

        $this->assertEquals('Visited', $result);
    }

    /**
     * Teste le comportement de accept avec un visiteur non valide
     */
    public function testAcceptNonVisitor()
    {
        $header = new HeaderNode('From', '<sip:user@example.com>');
        $result = $header->accept('invalid_visitor');

        $this->assertNull($result);
    }
}