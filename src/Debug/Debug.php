<?php

/**
 * Debug utility class file
 *
 * This file contains the Debug class which provides utility methods for debugging
 * purposes, including token and AST visualization.
 *
 * @category  Protolyze
 * @package   Protolyze\Debug
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */

namespace Protolyze\Debug;

use Protolyze\Lexer\Token;
use Protolyze\Lexer\TokenType;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Visitor\DebugVisitor;

/**
 * Classe utilitaire pour le débogage
 *
 * @category  Protolyze
 * @package   Protolyze\Debug
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */
class Debug
{
    /**
     * Mode verbeux (niveau de détail)
     */
    private static bool $verbose = false;

    /**
     * Active le mode verbeux
     *
     * @param bool $enable Whether to enable verbose mode
     * @return void
     */
    public static function enableVerbose(bool $enable = true): void
    {
        self::$verbose = $enable;
    }

    /**
     * Renvoie si le mode verbeux est activé
     *
     * @return bool True if verbose mode is enabled, false otherwise
     */
    public static function isVerbose(): bool
    {
        return self::$verbose;
    }

    /**
     * Affiche une représentation formatée des tokens
     *
     * @param array<Token> $tokens   Liste des tokens à
     *                               afficher
     * @param bool         $colorize Utiliser des couleurs ANSI dans la sortie
     * @return string Formatted string representation of tokens
     */
    public static function dumpTokens(array $tokens, bool $colorize = true): string
    {
        $output = "Tokens:" . PHP_EOL;
        $output .= str_repeat('-', 80) . PHP_EOL;
        $format = "%-15s | %-20s | %-7s | %-30s";
        $output .= sprintf($format, "Type", "Position", "Ligne", "Valeur") . PHP_EOL;
        $output .= str_repeat('-', 80) . PHP_EOL;

        foreach ($tokens as $token) {
            $type = $token->type->name;
            $position = $token->startPosition;
            $line = $token->line;
            $value = self::formatTokenValue($token);

            if ($colorize) {
                $type = self::colorizeTokenType($token->type);
                $value = self::colorizeTokenValue($token);
            }

            $formatted = sprintf($format, $type, $position, $line, $value);
            $output .= $formatted . PHP_EOL;
        }

        return $output;
    }

    /**
     * Affiche une représentation détaillée de l'AST
     *
     * @param SipMessageNode $ast The AST to dump
     * @return string Detailed string representation of the AST
     */
    public static function dumpAST(SipMessageNode $ast): string
    {
        $visitor = new DebugVisitor();
        return $ast->accept($visitor);
    }

    /**
     * Affiche des informations de débogage si le mode verbeux est activé
     *
     * @param string $message Debug message to display
     * @param mixed $data Optional data to display with the message
     * @return void
     */
    public static function log(string $message, mixed $data = null): void
    {
        if (!self::$verbose) {
            return;
        }

        echo '[DEBUG] ' . $message;

        if ($data !== null) {
            if (is_string($data) || is_numeric($data)) {
                echo ': ' . $data;
            } else {
                echo ': ';
                var_export($data);
            }
        }

        echo PHP_EOL;
    }

    /**
     * Formate la valeur d'un token pour l'affichage
     *
     * @param Token $token The token whose value to format
     * @return string Formatted token value
     */
    private static function formatTokenValue(Token $token): string
    {
        $value = $token->value;

        // Échapper les caractères spéciaux
        $value = addcslashes($value, "\r\n\t");

        // Tronquer les valeurs trop longues
        if (strlen($value) > 30) {
            $value = substr($value, 0, 27) . '...';
        }

        return '"' . $value . '"';
    }

    /**
     * Colorise le type de token avec des codes ANSI
     *
     * @param TokenType $type The token type to colorize
     * @return string Colorized token type string
     */
    private static function colorizeTokenType(TokenType $type): string
    {
        $colors = [
            TokenType::METHOD->name => "\033[1;32m",        // Vert gras
            TokenType::REQUEST_URI->name => "\033[1;34m",   // Bleu gras
            TokenType::SIP_VERSION->name => "\033[1;35m",   // Magenta gras
            TokenType::STATUS_CODE->name => "\033[1;31m",   // Rouge gras
            TokenType::REASON_PHRASE->name => "\033[1;33m", // Jaune gras
            TokenType::HEADER_NAME->name => "\033[0;36m",   // Cyan
            TokenType::HEADER_VALUE->name => "\033[0;37m",  // Blanc
            TokenType::COLON->name => "\033[0;33m",         // Jaune
            TokenType::CRLF->name => "\033[0;30m",          // Gris
            TokenType::WHITESPACE->name => "\033[0;30m",    // Gris
            TokenType::BODY->name => "\033[0;32m",          // Vert
            TokenType::EOF->name => "\033[0;31m",           // Rouge
            TokenType::ERROR->name => "\033[41;1;37m",      // Rouge/blanc
        ];

        $reset = "\033[0m";

        return ($colors[$type->name] ?? '') . $type->name . $reset;
    }

    /**
     * Colorise la valeur d'un token avec des codes ANSI
     *
     * @param Token $token The token whose value to colorize
     * @return string Colorized token value string
     */
    private static function colorizeTokenValue(Token $token): string
    {
        $value = self::formatTokenValue($token);

        $colors = [
            TokenType::METHOD->name => "\033[0;32m",        // Vert
            TokenType::REQUEST_URI->name => "\033[0;34m",   // Bleu
            TokenType::SIP_VERSION->name => "\033[0;35m",   // Magenta
            TokenType::STATUS_CODE->name => "\033[0;31m",   // Rouge
            TokenType::REASON_PHRASE->name => "\033[0;33m", // Jaune
            TokenType::HEADER_NAME->name => "\033[0;36m",   // Cyan
            TokenType::HEADER_VALUE->name => "\033[0;37m",  // Blanc
            TokenType::BODY->name => "\033[0;32m",          // Vert
            TokenType::ERROR->name => "\033[41;1;37m",      // Rouge/blanc
        ];

        $reset = "\033[0m";

        $color = $colors[$token->type->name] ?? '';
        return $color . $value . $reset;
    }
}
