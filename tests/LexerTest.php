<?php

namespace Protolyze\Tests;

use PHPUnit\Framework\TestCase;
use Protolyze\Debug\Debug;
use Protolyze\Exception\LexerException;
use Protolyze\Lexer\Lexer;
use Protolyze\Lexer\TokenType;
use Protolyze\Protolyze;

class LexerTest extends TestCase
{
    private string $inviteRequest = <<<SIP
INVITE sip:bob@biloxi.com SIP/2.0
Via: SIP/2.0/UDP pc33.atlanta.com;branch=z9hG4bK776asdhds
Max-Forwards: 70
To: Bob <sip:bob@biloxi.com>
From: Alice <sip:alice@atlanta.com>;tag=1928301774
Call-ID: a84b4c76e66710@pc33.atlanta.com
CSeq: 314159 INVITE
Contact: <sip:alice@pc33.atlanta.com>
Content-Type: application/sdp
Content-Length: 142

v=0
o=alice 53655765 2353687637 IN IP4 pc33.atlanta.com
s=Session SDP
t=0 0
c=IN IP4 pc33.atlanta.com
m=audio 49172 RTP/AVP 0
a=rtpmap:0 PCMU/8000
SIP;

    private string $statusResponse = <<<SIP
SIP/2.0 200 OK
Via: SIP/2.0/UDP server10.biloxi.com;branch=z9hG4bKnashds8
Via: SIP/2.0/UDP bigbox3.site3.atlanta.com;branch=z9hG4bK77ef4c2312983.1
Via: SIP/2.0/UDP pc33.atlanta.com;branch=z9hG4bK776asdhds
To: Bob <sip:bob@biloxi.com>;tag=a6c85cf
From: Alice <sip:alice@atlanta.com>;tag=1928301774
Call-ID: a84b4c76e66710@pc33.atlanta.com
CSeq: 314159 INVITE
Contact: <sip:bob@192.0.2.4>
Content-Type: application/sdp
Content-Length: 131

v=0
o=bob 2890844527 2890844527 IN IP4 biloxi.com
s=Session SDP
c=IN IP4 192.0.2.4
t=0 0
m=audio 3456 RTP/AVP 0
a=rtpmap:0 PCMU/8000
SIP;

    /**
     * Test que le lexer génère correctement les tokens pour une requête INVITE
     */
    public function testTokenizeInviteRequest(): void
    {
        $lexer = new Lexer($this->inviteRequest);
        $tokens = $lexer->tokenize();
        
        // Pour le debug, afficher les tokens
        if (Debug::isVerbose()) {
            echo Debug::dumpTokens($tokens);
        }
        
        // Vérifier que les tokens sont générés correctement
        
        // 1. Le premier token devrait être une méthode INVITE
        $this->assertEquals(TokenType::METHOD, $tokens[0]->type);
        $this->assertEquals('INVITE', $tokens[0]->value);
        
        // 2. Vérifier qu'il y a bien un token URI après la méthode
        $uriIndex = $this->findTokenIndex($tokens, TokenType::REQUEST_URI);
        $this->assertNotEquals(-1, $uriIndex, "Le token REQUEST_URI n'a pas été trouvé");
        $this->assertEquals('sip:bob@biloxi.com', $tokens[$uriIndex]->value);
        
        // 3. Vérifier la version SIP
        $versionIndex = $this->findTokenIndex($tokens, TokenType::SIP_VERSION);
        $this->assertNotEquals(-1, $versionIndex, "Le token SIP_VERSION n'a pas été trouvé");
        $this->assertEquals('SIP/2.0', $tokens[$versionIndex]->value);
        
        // 4. Vérifier qu'on trouve bien des en-têtes
        $headerNameIndex = $this->findTokenIndex($tokens, TokenType::HEADER_NAME);
        $this->assertNotEquals(-1, $headerNameIndex, "Aucun token HEADER_NAME n'a été trouvé");
        
        // 5. Vérifier qu'on trouve le corps du message
        $bodyIndex = $this->findTokenIndex($tokens, TokenType::BODY);
        $this->assertNotEquals(-1, $bodyIndex, "Le token BODY n'a pas été trouvé");
        $this->assertStringContainsString('v=0', $tokens[$bodyIndex]->value);
    }
    
    /**
     * Test que le lexer génère correctement les tokens pour une réponse de statut
     */
    public function testTokenizeStatusResponse(): void
    {
        $lexer = new Lexer($this->statusResponse);
        $tokens = $lexer->tokenize();
        
        // Vérifier le token SIP_VERSION au début de la réponse
        $this->assertEquals(TokenType::SIP_VERSION, $tokens[0]->type);
        $this->assertEquals('SIP/2.0', $tokens[0]->value);
        
        // Vérifier le token STATUS_CODE
        $statusCodeIndex = $this->findTokenIndex($tokens, TokenType::STATUS_CODE);
        $this->assertNotEquals(-1, $statusCodeIndex, "Le token STATUS_CODE n'a pas été trouvé");
        $this->assertEquals('200', $tokens[$statusCodeIndex]->value);
        
        // Vérifier le token REASON_PHRASE
        $reasonPhraseIndex = $this->findTokenIndex($tokens, TokenType::REASON_PHRASE);
        $this->assertNotEquals(-1, $reasonPhraseIndex, "Le token REASON_PHRASE n'a pas été trouvé");
        $this->assertEquals('OK', $tokens[$reasonPhraseIndex]->value);
    }
    
    /**
     * Test que le lexer gère correctement les entrées invalides
     */
    public function testInvalidInput(): void
    {
        $invalidInput = "NOT A VALID SIP MESSAGE";
        $lexer = new Lexer($invalidInput);
        
        $this->expectException(LexerException::class);
        $lexer->tokenize();
    }
    
    /**
     * Utilitaire pour trouver l'index d'un token par type
     */
    private function findTokenIndex(array $tokens, TokenType $type): int
    {
        foreach ($tokens as $index => $token) {
            if ($token->type === $type) {
                return $index;
            }
        }
        return -1;
    }
}
