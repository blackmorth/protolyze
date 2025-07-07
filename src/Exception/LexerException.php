<?php

namespace Protolyze\Exception;

class LexerException extends \Exception
{
    public function __construct(
        string $message,
        int $line,
        int $position,
        string $snippet = '',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        $formattedMessage = sprintf(
            "%s at line %d, position %d%s",
            $message,
            $line,
            $position,
            $snippet ? sprintf(" near '%s'", $snippet) : ''
        );
        
        parent::__construct($formattedMessage, $code, $previous);
    }
} 
