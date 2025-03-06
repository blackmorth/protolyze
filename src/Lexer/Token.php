<?php

namespace Protolyze\Lexer;

class Token
{
    public function __construct(
        public readonly TokenType $type,
        public readonly string $value,
        public readonly int $position,
        public readonly int $line
    ) {
    }
    
    public function __toString(): string
    {
        return sprintf(
            "Token(%s, '%s', pos=%d, line=%d)",
            $this->type->name,
            addcslashes($this->value, "\r\n\t"),
            $this->position,
            $this->line
        );
    }
}
