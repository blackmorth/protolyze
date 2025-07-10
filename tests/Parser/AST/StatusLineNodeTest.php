<?php

namespace Protolyze\Tests\Parser\AST;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\StatusLineNode;
use Protolyze\SIP\SipResponseCode;
use Protolyze\Visitor\VisitorInterface;

class StatusLineNodeTest extends TestCase
{
    /**
     * Teste la création d'une instance de StatusLineNode
     */
    public function testConstructor()
    {
        $node = new StatusLineNode('SIP/2.0', SipResponseCode::OK, 'OK');

        $this->assertEquals('SIP/2.0', $node->version);
        $this->assertEquals(SipResponseCode::OK, $node->statusCode);
        $this->assertEquals('OK', $node->reasonPhrase);
    }

    /**
     * Teste la méthode accept avec un visiteur
     */
    public function testAcceptVisitorCallsVisitStatusLine()
    {
        $node = new StatusLineNode('SIP/2.0', SipResponseCode::NOT_FOUND, 'Not Found');

        $visitor = $this->createMock(VisitorInterface::class);
        $visitor->expects($this->once())
            ->method('visitStatusLine')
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
        $node = new StatusLineNode('SIP/2.0', SipResponseCode::INTERNAL_SERVER_ERROR, 'Internal Server Error');
        $result = $node->accept('invalid_visitor');

        $this->assertNull($result);
    }
}
