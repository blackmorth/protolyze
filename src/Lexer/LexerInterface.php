<?php

/**
 * Lexer Interface file
 *
 * This file contains the LexerInterface which defines the contract
 * for all lexer implementations in the system.
 *
 * @category  Protolyze
 * @package   Protolyze\Lexer
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */

namespace Protolyze\Lexer;

use Protolyze\Exception\LexerException;

/**
 * Interface pour les analyseurs lexicaux de messages SIP
 *
 * @category  Protolyze
 * @package   Protolyze\Lexer
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */
interface LexerInterface
{
    /**
     * Tokenize le message SIP entier
     *
     * @return array<Token> Liste des tokens extraits du message SIP
     * @throws LexerException Si une erreur survient durant l'analyse lexicale
     */
    public function tokenize(): array;
}
