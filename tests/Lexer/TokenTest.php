<?php

namespace Protolyze\Tests\Lexer;

use PHPUnit\Framework\TestCase;
use Protolyze\Lexer\Token;
use Protolyze\Lexer\TokenType;

class TokenTest extends TestCase
{
    /**
     * Teste la création d'un token
     */
    public function testTokenCreation(): void
    {
        $token = new Token(TokenType::METHOD, 'INVITE', 0, 1);
        
        $this->assertSame(TokenType::METHOD, $token->type);
        $this->assertSame('INVITE', $token->value);
        $this->assertSame(0, $token->startPosition);
        $this->assertSame(1, $token->line);
    }
    
    /**
     * Teste la méthode __toString
     */
    public function testTokenToString(): void
    {
        $token = new Token(TokenType::METHOD, 'INVITE', 0, 1);
        $expected = "Token(METHOD, 'INVITE', pos=0, line=1)";
        
        $this->assertSame($expected, (string)$token);
    }
    
    /**
     * Teste la méthode __toString avec des caractères spéciaux
     */
    public function testTokenToStringWithSpecialChars(): void
    {
        $token = new Token(TokenType::BODY, "Line1\nLine2\rLine3\tLine4", 10, 5);
        $expected = "Token(BODY, 'Line1\\nLine2\\rLine3\\tLine4', pos=10, line=5)";
        
        $this->assertSame($expected, (string)$token);
    }
    
    /**
     * Teste la méthode isType
     */
    public function testIsType(): void
    {
        $token = new Token(TokenType::METHOD, 'INVITE', 0, 1);
        
        $this->assertTrue($token->isType(TokenType::METHOD));
        $this->assertFalse($token->isType(TokenType::HEADER_NAME));
    }
    
    /**
     * Teste l'immutabilité des propriétés du Token
     */
    public function testTokenPropertiesAreReadonly(): void
    {
        $token = new Token(TokenType::METHOD, 'INVITE', 0, 1);
        
        $this->assertTrue((new \ReflectionProperty(Token::class, 'type'))->isReadOnly());
        $this->assertTrue((new \ReflectionProperty(Token::class, 'value'))->isReadOnly());
        $this->assertTrue((new \ReflectionProperty(Token::class, 'startPosition'))->isReadOnly());
        $this->assertTrue((new \ReflectionProperty(Token::class, 'line'))->isReadOnly());
    }
}