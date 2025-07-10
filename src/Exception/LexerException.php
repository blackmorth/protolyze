<?php

/**
 * Lexer Exception file
 *
 * This file contains the LexerException class which is thrown when lexical errors occur
 * during the tokenization process.
 *
 * @category  Protolyze
 * @package   Protolyze\Exception
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */

namespace Protolyze\Exception;

/**
 * Exception thrown during lexical analysis
 *
 * @category  Protolyze
 * @package   Protolyze\Exception
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */
class LexerException extends \Exception
{
    /**
     * Constructor for LexerException
     *
     * @param string     $message  Error message
     * @param int        $line     Line number where the error occurred
     * @param int        $position Position in the line where the error occurred
     * @param string     $snippet  Optional code snippet for context
     * @param int        $code     Optional error code
     * @param ?\Throwable $previous Optional previous exception
     * @return void
     */
    public function __construct(
        string $message,
        int $line,
        int $position,
        string $snippet = '',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        $formattedMessage = sprintf(
            "%s at line %d, position %d%s",
            $message,
            $line,
            $position,
            $snippet ? sprintf(" near '%s'", $snippet) : '',
        );

        parent::__construct($formattedMessage, $code, $previous);
    }
}
