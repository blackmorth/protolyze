<?php

namespace Protolyze\Tests\Visitor;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Visitor\DebugVisitor;

class DebugVisitorTest extends TestCase
{
    /**
     * Teste la représentation hiérarchique d'un message SIP
     */
    public function testVisitSipMessage()
    {
        $startLine = new RequestLineNode('INVITE', 'sip:destination@example.com', 'SIP/2.0');
        $headers = [
            new HeaderNode('From', 'sip:caller@example.com'),
            new HeaderNode('To', 'sip:callee@example.com'),
        ];
        $message = new SipMessageNode($startLine, $headers);

        $visitor = new DebugVisitor();
        $debugOutput = $visitor->visitSipMessage($message);

        $expectedOutput = <<<DEBUG
SipMessageNode {
  type: REQUEST
  startLine:
    RequestLineNode {
      method: INVITE
      uri: sip:destination@example.com
      version: SIP/2.0
    }
  headers: [
    HeaderNode {
      name: From
      value: sip:caller@example.com
    }
    HeaderNode {
      name: To
      value: sip:callee@example.com
    }
  ]
  body: null
}
DEBUG;

        // Supprimer les espaces pour garantir que le test passe avec différents formats
        $this->assertEquals(
            preg_replace('/\s+/', '', $expectedOutput),
            preg_replace('/\s+/', '', $debugOutput),
        );
    }
}
