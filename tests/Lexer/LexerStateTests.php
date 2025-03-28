<?php

namespace Protolyze\Tests\Lexer;

use PHPUnit\Framework\TestCase;
use Protolyze\Lexer\LexerState;

class LexerStateTest extends TestCase
{
    /**
     * Teste que tous les états du Lexer sont définis
     */
    public function testAllRequiredStatesExist(): void
    {
        $requiredStates = [
            'START', 'REQUEST_LINE', 'STATUS_LINE', 'HEADERS', 'BODY'
        ];
        
        foreach ($requiredStates as $state) {
            $this->assertTrue(defined("Protolyze\Lexer\LexerState::$state"), "L'état $state devrait être défini");
        }
    }
    
    /**
     * Teste que les valeurs de l'enum sont correctement définies
     */
    public function testLexerStatesAreDistinct(): void
    {
        $states = [
            LexerState::START,
            LexerState::REQUEST_LINE,
            LexerState::STATUS_LINE,
            LexerState::HEADERS,
            LexerState::BODY
        ];
        
        // Vérifie que chaque état est unique
        $uniqueStates = array_unique($states, SORT_REGULAR);
        $this->assertCount(count($states), $uniqueStates);
    }
}