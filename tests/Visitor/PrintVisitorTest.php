<?php

namespace Protolyze\Tests\Visitor;

use PHPUnit\Framework\TestCase;
use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Visitor\PrintVisitor;

class PrintVisitorTest extends TestCase
{
    /**
     * Teste la méthode visitSipMessage pour générer un message SIP complet
     */
    public function testVisitSipMessage()
    {
        // Création d'un AST
        $startLine = new RequestLineNode('INVITE', 'sip:user@example.com', 'SIP/2.0');
        $headers = [
            new HeaderNode('From', 'sip:caller@example.com'),
            new HeaderNode('To', 'sip:callee@example.com'),
        ];
        $body = new BodyNode('Message body here');
        $message = new SipMessageNode($startLine, $headers, $body);

        // Création du visiteur
        $visitor = new PrintVisitor();

        // Visiter le message SIP
        $result = $visitor->visitSipMessage($message);

        // Vérifications
        $expectedOutput =
            "INVITE sip:user@example.com SIP/2.0\r\n" .
            "From: sip:caller@example.com\r\n" .
            "To: sip:callee@example.com\r\n" .
            "\r\n" .
            "Message body here";


        $this->assertEquals($expectedOutput, $result);
        $this->assertEquals($result, $visitor->getOutput());
    }

    /**
     * Teste le formatage optionnel avec des retours supplémentaires
     */
    public function testVisitSipMessageWithFormatting()
    {
        $startLine = new RequestLineNode('REGISTER', 'sip:user@example.com', 'SIP/2.0');
        $headers = [new HeaderNode('Contact', 'sip:user@example.com')];
        $body = new BodyNode('Hello World');
        $message = new SipMessageNode($startLine, $headers, $body);

        $visitor = new PrintVisitor(true); // Activer le formatage
        $result = $visitor->visitSipMessage($message);

        $expectedOutput =
            "REGISTER sip:user@example.com SIP/2.0\r\n\r\n" .
            "Contact: sip:user@example.com\r\n\r\n" .
            "Hello World\r\n";

        $this->assertEquals(
            $expectedOutput,
            $result,
            "Le résultat généré par PrintVisitor ne correspond pas à la sortie attendue. Résultat : \n$result",
        );

    }
}
