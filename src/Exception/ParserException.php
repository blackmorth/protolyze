<?php

namespace Protolyze\Exception;

class ParserException extends \Exception
{
    public function __construct(
        string $message,
        int $line = 0,
        int $position = 0,
        string $token = '',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        $formattedMessage = sprintf(
            "%s à la ligne %d, position %d%s",
            $message,
            $line,
            $position,
            $token ? sprintf(" près de '%s'", $token) : ''
        );
        
        parent::__construct($formattedMessage, $code, $previous);
    }
} 
