<?php

namespace Protolyze\Lexer;

/**
 * Représentation d'un jeton (token) identifié pendant l'analyse lexicale.
 *
 * Un token contient des informations sur son type, sa valeur et sa position dans le texte.
 */
class Token
{
    /**
     * Format de représentation textuelle d'un token
     */
    private const string STRING_FORMAT = "Token(%s, '%s', pos=%d, line=%d)";

    /**
     * Crée une nouvelle instance de Token.
     *
     * @param TokenType $type          Le type de token
     * @param string    $value         La valeur brute du token
     * @param int       $startPosition La position de départ du token dans le texte
     *                                 source
     * @param int       $line          Le numéro de ligne où se trouve
     *                                 le token
     */
    public function __construct(
        public readonly TokenType $type,
        public readonly string    $value,
        public readonly int       $startPosition,
        public readonly int       $line
    ) {
    }

    /**
     * Convertit le token en une représentation lisible.
     *
     * @return string Représentation textuelle du token
     */
    public function __toString(): string
    {
        return sprintf(
            self::STRING_FORMAT,
            $this->type->name,
            $this->getEscapedValue(),
            $this->startPosition,
            $this->line
        );
    }

    /**
     * Retourne la valeur du token avec les caractères spéciaux échappés.
     *
     * @return string La valeur échappée
     */
    private function getEscapedValue(): string
    {
        return addcslashes($this->value, "\r\n\t");
    }

    /**
     * Vérifie si ce token est du type spécifié.
     *
     * @param  TokenType $type Le type à vérifier
     * @return bool
     */
    public function isType(TokenType $type): bool
    {
        return $this->type === $type;
    }
}
