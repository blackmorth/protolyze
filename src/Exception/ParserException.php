<?php

/**
 * Parser Exception file
 *
 * This file contains the ParserException class which is thrown when parsing errors occur
 * during the syntax analysis process.
 *
 * @category  Protolyze
 * @package   Protolyze\Exception
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */

namespace Protolyze\Exception;

/**
 * Exception thrown during syntax analysis
 *
 * @category  Protolyze
 * @package   Protolyze\Exception
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */
class ParserException extends \Exception
{
    /**
     * Constructor for ParserException
     *
     * @param string     $message  Error message
     * @param int        $line     Line number where the error occurred
     * @param int        $position Position in the line where the error occurred
     * @param string     $token    Optional token for context
     * @param int        $code     Optional error code
     * @param ?\Throwable $previous Optional previous exception
     * @return void
     */
    public function __construct(
        string $message,
        int $line = 0,
        int $position = 0,
        string $token = '',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        $formattedMessage = sprintf(
            "%s à la ligne %d, position %d%s",
            $message,
            $line,
            $position,
            $token ? sprintf(" près de '%s'", $token) : '',
        );

        parent::__construct($formattedMessage, $code, $previous);
    }
}
