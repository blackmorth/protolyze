<?php

namespace Protolyze\Tests\Lexer;

use PHPUnit\Framework\TestCase;
use Protolyze\Lexer\Lexer;
use Protolyze\Lexer\Token;
use Protolyze\Lexer\TokenType;
use Protolyze\Exception\LexerException;

class LexerTest extends TestCase
{
    /**
     * Teste que le lexer retourne un tableau vide pour une entrée vide
     */
    public function testEmptyInputReturnsEmptyArray(): void
    {
        $lexer = new Lexer('');
        $tokens = $lexer->tokenize();
        
        $this->assertIsArray($tokens);
        $this->assertEmpty($tokens);
    }
    
    /**
     * Teste la tokenization d'une requête SIP simple
     */
    public function testSimpleSipRequestTokenization(): void
    {
        $input = "INVITE sip:user@example.com SIP/2.0\r\n" .
                 "Via: SIP/2.0/UDP pc33.example.com\r\n" .
                 "To: sip:user@example.com\r\n" .
                 "From: sip:caller@example.org\r\n" .
                 "Call-ID: 123456789@pc33.example.com\r\n" .
                 "CSeq: 1 INVITE\r\n" .
                 "Contact: <sip:caller@pc33.example.com>\r\n\r\n" .
                 "Contenu du message";
                 
        $lexer = new Lexer($input);
        $tokens = $lexer->tokenize();
        
        // Vérification du nombre total de tokens (cette valeur peut varier selon l'implémentation exacte)
        $this->assertGreaterThan(10, count($tokens));
        
        // Vérification des tokens spécifiques
        $this->assertEquals(TokenType::METHOD, $tokens[0]->type);
        $this->assertEquals('INVITE', $tokens[0]->value);
        
        // Recherche du token du corps de message
        $bodyToken = null;
        foreach ($tokens as $token) {
            if ($token->type === TokenType::BODY) {
                $bodyToken = $token;
                break;
            }
        }
        
        $this->assertNotNull($bodyToken);
        $this->assertEquals('Contenu du message', $bodyToken->value);
    }
    
    /**
     * Teste la tokenization d'une réponse SIP
     */
    public function testSipResponseTokenization(): void
    {
        $input = "SIP/2.0 200 OK\r\n" .
                 "Via: SIP/2.0/UDP pc33.example.com\r\n" .
                 "To: sip:user@example.com;tag=87654321\r\n" .
                 "From: sip:caller@example.org;tag=12345\r\n" .
                 "Call-ID: 123456789@pc33.example.com\r\n" .
                 "CSeq: 1 INVITE\r\n\r\n";
                 
        $lexer = new Lexer($input);
        $tokens = $lexer->tokenize();
        
        // Vérification des premiers tokens
        $this->assertEquals(TokenType::SIP_VERSION, $tokens[0]->type);
        $this->assertEquals('SIP/2.0', $tokens[0]->value);
        
        // Position attendue du code de statut après la version et un espace
        $statusCodeIndex = 2; // 0:SIP_VERSION, 1:WHITESPACE, 2:STATUS_CODE
        $this->assertEquals(TokenType::STATUS_CODE, $tokens[$statusCodeIndex]->type);
        $this->assertEquals('200', $tokens[$statusCodeIndex]->value);
        
        // Position attendue de la phrase de raison
        $reasonPhraseIndex = 4; // après le code de statut et un espace
        $this->assertEquals(TokenType::REASON_PHRASE, $tokens[$reasonPhraseIndex]->type);
        $this->assertEquals('OK', $tokens[$reasonPhraseIndex]->value);
    }
    
    /**
     * Teste que le lexer détecte correctement les en-têtes
     */
    public function testHeaderDetection(): void
    {
        $input = "INVITE sip:user@example.com SIP/2.0\r\n" .
                 "Custom-Header: ValeurPersonnalisée\r\n\r\n";
        
        $lexer = new Lexer($input);
        $tokens = $lexer->tokenize();
        
        // Recherche des tokens d'en-tête
        $headerNameFound = false;
        $headerValueFound = false;
        
        foreach ($tokens as $token) {
            if ($token->type === TokenType::HEADER_NAME && $token->value === 'Custom-Header') {
                $headerNameFound = true;
            }
            if ($token->type === TokenType::HEADER_VALUE && $token->value === 'ValeurPersonnalisée') {
                $headerValueFound = true;
            }
        }
        
        $this->assertTrue($headerNameFound, "Le nom d'en-tête n'a pas été correctement tokenizé");
        $this->assertTrue($headerValueFound, "La valeur d'en-tête n'a pas été correctement tokenizée");
    }
    
    /**
     * Teste que le lexer lance une exception pour un message SIP malformé
     */
    public function testMalformedSipMessageThrowsException(): void
    {
        $input = "MALFORMED sip:user@example.com SIP/2.0\r\n"; // Méthode incorrecte
        
        $this->expectException(LexerException::class);
        
        $lexer = new Lexer($input);
        $tokens = $lexer->tokenize();
    }
    
    /**
     * Teste la tokenisation avec un corps de message multi-ligne
     */
    public function testMultilineBodyTokenization(): void
    {
        $input = "INVITE sip:user@example.com SIP/2.0\r\n" .
                 "Content-Type: text/plain\r\n" .
                 "Content-Length: 29\r\n\r\n" .
                 "Première ligne\r\n" .
                 "Deuxième ligne\r\n" .
                 "Troisième ligne";
                 
        $lexer = new Lexer($input);
        $tokens = $lexer->tokenize();
        
        // Recherche du token du corps de message
        $bodyToken = null;
        foreach ($tokens as $token) {
            if ($token->type === TokenType::BODY) {
                $bodyToken = $token;
                break;
            }
        }
        
        $this->assertNotNull($bodyToken);
        $this->assertEquals("Première ligne\r\nDeuxième ligne\r\nTroisième ligne", $bodyToken->value);
    }
    
    /**
     * Teste tous les types de méthodes SIP supportées
     */
    public function testAllSipMethods(): void
    {
        $methods = [
            'INVITE', 'ACK', 'BYE', 'CANCEL', 'OPTIONS', 'REGISTER',
            'PRACK', 'SUBSCRIBE', 'NOTIFY', 'PUBLISH', 'INFO', 'REFER',
            'MESSAGE', 'UPDATE'
        ];
        
        foreach ($methods as $method) {
            $input = "$method sip:user@example.com SIP/2.0\r\n\r\n";
            $lexer = new Lexer($input);
            $tokens = $lexer->tokenize();
            
            $this->assertEquals(TokenType::METHOD, $tokens[0]->type);
            $this->assertEquals($method, $tokens[0]->value);
        }
    }

    /**
     * Teste la tokenization d'un en-tête avec une valeur vide
     */


        /**
         * Teste que le lexer détecte correctement les numéros de ligne
         */
    public function testLineNumberTracking(): void
    {
        $input = "INVITE sip:user@example.com SIP/2.0\r\n" .
                 "Via: SIP/2.0/UDP pc33.example.com\r\n" .
                 "To: sip:user@example.com\r\n";
        
        $lexer = new Lexer($input);
        $tokens = $lexer->tokenize();
        
        // Le premier token devrait être à la ligne 1
        $this->assertEquals(1, $tokens[0]->line);
        
        // Recherche des tokens sur d'autres lignes
        $line2Token = null;
        $line3Token = null;
        
        foreach ($tokens as $token) {
            if ($token->type === TokenType::HEADER_NAME && $token->value === 'Via') {
                $line2Token = $token;
            }
            if ($token->type === TokenType::HEADER_NAME && $token->value === 'To') {
                $line3Token = $token;
            }
        }
        
        $this->assertEquals(2, $line2Token->line);
        $this->assertEquals(3, $line3Token->line);
    }
    
    /**
     * Teste un message SIP complet avec tous les types de tokens
     */
    public function testCompleteSipMessage(): void
    {
        $input = "INVITE sip:user@example.com SIP/2.0\r\n" .
                 "Via: SIP/2.0/UDP pc33.example.com;branch=z9hG4bK776asdhds\r\n" .
                 "Max-Forwards: 70\r\n" .
                 "To: \"User\" <sip:user@example.com>\r\n" .
                 "From: \"Caller\" <sip:caller@example.org>;tag=1928301774\r\n" .
                 "Call-ID: a84b4c76e66710@pc33.example.com\r\n" .
                 "CSeq: 314159 INVITE\r\n" .
                 "Contact: <sip:caller@pc33.example.com>\r\n" .
                 "Content-Type: application/sdp\r\n" .
                 "Content-Length: 142\r\n\r\n" .
                 "v=0\r\n" .
                 "o=UserA 2890844526 2890844526 IN IP4 pc33.example.com\r\n" .
                 "s=Session SDP\r\n" .
                 "c=IN IP4 pc33.example.com\r\n" .
                 "t=0 0\r\n" .
                 "m=audio 49172 RTP/AVP 0\r\n" .
                 "a=rtpmap:0 PCMU/8000";
        
        $lexer = new Lexer($input);
        $tokens = $lexer->tokenize();
        
        // Vérification que tous les types de tokens attendus sont présents
        $typesFound = [];
        foreach ($tokens as $token) {
            $typesFound[$token->type->name] = true;
        }
        
        $expectedTypes = [
            'METHOD', 'REQUEST_URI', 'SIP_VERSION', 'CRLF',
            'HEADER_NAME', 'COLON', 'WHITESPACE', 'HEADER_VALUE',
            'BODY'
        ];
        
        foreach ($expectedTypes as $type) {
            $this->assertArrayHasKey($type, $typesFound, "Le token de type $type est manquant");
        }
        
        // Vérifier que le dernier token non-EOF est le corps
        $lastNonEofToken = null;
        foreach (array_reverse($tokens) as $token) {
            if ($token->type !== TokenType::EOF) {
                $lastNonEofToken = $token;
                break;
            }
        }
        
        $this->assertEquals(TokenType::BODY, $lastNonEofToken->type);
    }
}