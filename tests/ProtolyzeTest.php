<?php

namespace Protolyze\Tests;

use PHPUnit\Framework\TestCase;
use Protolyze\Debug\Debug;
use Protolyze\Exception\LexerException;
use Protolyze\Exception\ParserException;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Protolyze;
use Protolyze\Visitor\PrintVisitor;

/**
 * Test cases for the Protolyze class.
 *
 * - `setVerbose`: Responsible for enabling or disabling verbose mode in the Debug class.
 * - `parse`: Responsible for parsing a SIP message into its Abstract Syntax Tree (AST).
 */
class ProtolyzeTest extends TestCase
{
    private Protolyze $protolyze;

    protected function setUp(): void
    {
        parent::setUp();
        Debug::enableVerbose(false);
        $this->protolyze = new Protolyze();
    }

    public function testSetVerboseEnablesVerboseMode(): void
    {
        $this->protolyze->setVerbose(true);
        self::assertTrue(Debug::isVerbose());
    }

    public function testSetVerboseDisablesVerboseMode(): void
    {
        Debug::enableVerbose(true);
        $this->protolyze->setVerbose(false);
        self::assertFalse(Debug::isVerbose());
    }

    public function testSetVerboseReturnsSelf(): void
    {
        $result = $this->protolyze->setVerbose(true);
        self::assertInstanceOf(Protolyze::class, $result);
    }

    public function testParseReturnsExpectedAst(): void
    {
        $sipMessage = "REGISTER sip:example.com SIP/2.0\r\nVia: SIP/2.0/TCP host.example.com\r\n\r\n";
        $ast = $this->protolyze->parse($sipMessage);
        self::assertInstanceOf(SipMessageNode::class, $ast);
        self::assertTrue($ast->isRequest());
        self::assertNotEmpty($ast->headers);
    }

    public function testParseThrowsExceptionOnInvalidInput(): void
    {
        $invalidSipMessage = "INVALID MESSAGE";
        $this->expectException(LexerException::class);
        $this->protolyze->parse($invalidSipMessage);
    }

    public function testParseHandlesEmptyInput(): void
    {
        $this->expectException(ParserException::class);
        $this->protolyze->parse("");
    }

    /**
     * Test complet du processus de Protolyze : de la tokenisation à la génération d'un chaîne SIP
     */
    public function testFullProcess()
    {
        // Message SIP d'entrée
        $sipMessage =
            "REGISTER sip:user@example.com SIP/2.0\r\n" .
            "Contact: sip:user@example.com\r\n" .
            "\r\n" .
            "Hello World";

        // Chaîne SIP attendue
        $expectedOutput =
            "REGISTER sip:user@example.com SIP/2.0\r\n\r\n" .
            "Contact: sip:user@example.com\r\n" .
            "\r\n" .
            "Hello World\r\n";

        // Étape 1 : Parse (génération du modèle AST à partir du message)
        $ast = $this->protolyze->parse($sipMessage);

        // Vérifications basiques sur l'AST
        $this->assertNotNull($ast, 'L\'AST généré ne doit pas être nul.');
        $this->assertTrue($ast->isRequest(), 'Le message SIP est attendu comme une requête.');
        $this->assertCount(1, $ast->headers, 'Le message SIP doit contenir un seul en-tête.');

        $header = $ast->getHeader('Contact');
        $this->assertNotNull($header, 'L\'en-tête Contact doit être trouvé.');
        $this->assertEquals('sip:user@example.com', $header->value, 'La valeur de l\'en-tête Contact est incorrecte.');

        $this->assertNotNull($ast->body, 'Le corps du message SIP ne doit pas être nul.');
        $this->assertEquals('Hello World', $ast->body->content, 'Le contenu du corps du message est incorrect.');

        // Étape 2 : Utiliser le PrintVisitor pour générer la chaîne SIP
        $printVisitor = new PrintVisitor(true); // Active le formatage pour correspondre au retour attendu
        $printedMessage = $ast->accept($printVisitor);

        // Comparaison du message généré avec le message attendu
        $this->assertEquals($expectedOutput, $printedMessage);
    }
}
