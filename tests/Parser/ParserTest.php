<?php

namespace Protolyze\Tests\Parser;

use PHPUnit\Framework\TestCase;
use Protolyze\Exception\LexerException;
use Protolyze\Parser\Parser;
use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;
use Protolyze\Exception\ParserException;
use Protolyze\SIP\SipResponseCode;

class ParserTest extends TestCase
{
    /**
     * Teste le parsing d'une requête SIP sans erreur
     */
    public function testParseSipRequest()
    {
        $input = "INVITE sip:user@example.com SIP/2.0\r\n" .
                 "Via: SIP/2.0/UDP proxy.server.com\r\n" .
                 "From: <sip:caller@example.com>\r\n" .
                 "To: <sip:user@example.com>\r\n" .
                 "Call-ID: abc123@example.com\r\n" .
                 "CSeq: 1 INVITE\r\n" .
                 "\r\n" .
                 "Contenu du corps.";

        $parser = new Parser();
        $messageNode = $parser->parse($input);

        // Vérification de l'AST retourné
        $this->assertInstanceOf(SipMessageNode::class, $messageNode);
        $this->assertInstanceOf(RequestLineNode::class, $messageNode->startLine);

        // Vérification de la ligne de requête
        /**
 * @var RequestLineNode $requestLine 
*/
        $requestLine = $messageNode->startLine;
        $this->assertEquals('INVITE', $requestLine->method);
        $this->assertEquals('sip:user@example.com', $requestLine->uri);
        $this->assertEquals('SIP/2.0', $requestLine->version);

        // Vérification des en-têtes
        $this->assertCount(5, $messageNode->headers);

        /**
 * @var HeaderNode $header 
*/
        $header = $messageNode->headers[0];
        $this->assertEquals('Via', $header->name);
        $this->assertEquals('SIP/2.0/UDP proxy.server.com', $header->value);

        // Vérification du corps
        $this->assertInstanceOf(BodyNode::class, $messageNode->body);
        $this->assertEquals('Contenu du corps.', $messageNode->body->content);
    }

    /**
     * Teste le parsing d'une réponse SIP
     */
    public function testParseSipResponse()
    {
        $input = "SIP/2.0 200 OK\r\n" .
                 "Via: SIP/2.0/UDP proxy.server.com\r\n" .
                 "From: <sip:caller@example.com>;tag=1234\r\n" .
                 "To: <sip:user@example.com>;tag=5678\r\n" .
                 "Call-ID: abc123@example.com\r\n" .
                 "CSeq: 1 INVITE\r\n" .
                 "Content-Length: 0\r\n" .
                 "\r\n";

        $parser = new Parser();
        $messageNode = $parser->parse($input);

        // Vérification de l'AST retourné
        $this->assertInstanceOf(SipMessageNode::class, $messageNode);
        $this->assertInstanceOf(StatusLineNode::class, $messageNode->startLine);

        // Vérification de la ligne de statut
        /**
 * @var StatusLineNode $statusLine 
*/
        $statusLine = $messageNode->startLine;
        $this->assertEquals('SIP/2.0', $statusLine->version);
        $this->assertEquals(SipResponseCode::OK, $statusLine->statusCode);
        $this->assertEquals('OK', $statusLine->reasonPhrase);

        // Vérification des en-têtes
        $this->assertCount(6, $messageNode->headers);

        /**
 * @var HeaderNode $header 
*/
        $header = $messageNode->headers[0];
        $this->assertEquals('Via', $header->name);
        $this->assertEquals('SIP/2.0/UDP proxy.server.com', $header->value);

        // Vérification du corps (vide)
        $this->assertNull($messageNode->body);
    }

    /**
     * Teste qu'un message vide lève une exception
     */
    public function testEmptyMessageThrowsException()
    {
        $this->expectException(ParserException::class);

        $parser = new Parser();
        $parser->parse('');
    }

    /**
     * Teste un en-tête mal formé
     */
    public function testMalformedHeaderThrowsException()
    {
        $input = "INVITE sip:user@example.com SIP/2.0\r\n" .
                 "Via invalidheader\r\n" .
                 "\r\n";

        $this->expectException(ParserException::class);

        $parser = new Parser();
        $parser->parse($input);
    }

    /**
     * Teste une requête sans corps (cas limite)
     */
    public function testParseRequestWithoutBody()
    {
        $input = "OPTIONS sip:user@example.com SIP/2.0\r\n" .
                 "Via: SIP/2.0/UDP proxy.server.com\r\n" .
                 "From: <sip:caller@example.com>\r\n" .
                 "To: <sip:user@example.com>\r\n" .
                 "Call-ID: abc123@example.com\r\n" .
                 "CSeq: 1 OPTIONS\r\n" .
                 "\r\n";

        $parser = new Parser();
        $messageNode = $parser->parse($input);

        // Vérification de l'AST retournée
        $this->assertInstanceOf(SipMessageNode::class, $messageNode);
        $this->assertInstanceOf(RequestLineNode::class, $messageNode->startLine);

        // Vérification que le corps est nul
        $this->assertNull($messageNode->body);
    }

    public function testInvalidStatusCode()
    {
        $this->expectException(LexerException::class);

        $parser = new Parser();
        $input = "SIP/2.0 9999 Unknown\r\n";
        $parser->parse($input); // 9999 n'est pas un code valide
    }



}