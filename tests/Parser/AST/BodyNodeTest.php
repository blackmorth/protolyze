<?php

namespace Protolyze\Tests\Parser\AST;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\BodyNode;
use Protolyze\Visitor\VisitorInterface;

class BodyNodeTest extends TestCase
{
    /**
     * Teste la création d'une instance de BodyNode avec un contentType personnalisé
     */
    public function testConstructorWithCustomContentType()
    {
        $body = new BodyNode('Test content', 'text/plain');

        $this->assertEquals('Test content', $body->content);
        $this->assertEquals('text/plain', $body->contentType);
    }

    /**
     * Teste que le constructeur utilise le contentType par défaut
     */
    public function testConstructorUsesDefaultContentType()
    {
        $body = new BodyNode('Test content');

        $this->assertEquals('Test content', $body->content);
        $this->assertEquals('application/sdp', $body->contentType);
    }

    /**
     * Teste la méthode accept avec un visiteur
     */
    public function testAcceptVisitorCallsVisitBody()
    {
        $body = new BodyNode('Test content');
        
        $visitor = $this->createMock(VisitorInterface::class);
        $visitor->expects($this->once())
                ->method('visitBody')
                ->with($body)
                ->willReturn('Visited');

        $result = $body->accept($visitor);

        $this->assertEquals('Visited', $result);
    }

    /**
     * Teste le comportement de "accept" avec un visiteur non compatible
     */
    public function testAcceptNonVisitor(): void
    {
        $body = new BodyNode('Test content');
        $result = $body->accept('not_a_visitor');

        $this->assertNull($result);
    }
}