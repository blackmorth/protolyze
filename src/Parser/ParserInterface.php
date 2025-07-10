<?php

namespace Protolyze\Parser;

use Protolyze\Exception\ParserException;
use Protolyze\Parser\AST\SipMessageNode;

/**
 * Interface pour les analyseurs syntaxiques de messages SIP
 */
interface ParserInterface
{
    /**
     * Parse un message SIP et retourne l'AST correspondant
     *
     * @param  string $input Le message SIP à analyser
     * @return SipMessageNode L'arbre syntaxique abstrait résultant
     * @throws ParserException Si une erreur survient durant l'analyse syntaxique
     */
    public function parse(string $input): SipMessageNode;
}
