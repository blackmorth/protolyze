<?php

namespace Protolyze\Tests\Lexer;

use PHPUnit\Framework\TestCase;
use Protolyze\Lexer\TokenType;

class TokenTypeTest extends TestCase
{
    /**
     * Teste que tous les types de tokens attendus sont définis
     */
    public function testAllRequiredTokenTypesExist(): void
    {
        $requiredTypes = [
            'METHOD', 'REQUEST_URI', 'SIP_VERSION', 'STATUS_CODE', 'REASON_PHRASE',
            'HEADER_NAME', 'HEADER_VALUE', 'COLON', 'CRLF', 'WHITESPACE',
            'BODY', 'EOF', 'ERROR'
        ];
        
        foreach ($requiredTypes as $type) {
            $this->assertTrue(defined("Protolyze\Lexer\TokenType::$type"), "Le type de token $type devrait être défini");
        }
    }
    
    /**
     * Teste que les valeurs de l'enum correspondent aux noms
     */
    public function testTokenTypeValues(): void
    {
        $this->assertSame('METHOD', TokenType::METHOD->value);
        $this->assertSame('REQUEST_URI', TokenType::REQUEST_URI->value);
        $this->assertSame('SIP_VERSION', TokenType::SIP_VERSION->value);
        $this->assertSame('STATUS_CODE', TokenType::STATUS_CODE->value);
        $this->assertSame('REASON_PHRASE', TokenType::REASON_PHRASE->value);
        $this->assertSame('HEADER_NAME', TokenType::HEADER_NAME->value);
        $this->assertSame('HEADER_VALUE', TokenType::HEADER_VALUE->value);
        $this->assertSame('COLON', TokenType::COLON->value);
        $this->assertSame('CRLF', TokenType::CRLF->value);
        $this->assertSame('WHITESPACE', TokenType::WHITESPACE->value);
        $this->assertSame('BODY', TokenType::BODY->value);
        $this->assertSame('EOF', TokenType::EOF->value);
        $this->assertSame('ERROR', TokenType::ERROR->value);
    }
}