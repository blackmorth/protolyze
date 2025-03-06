<?php

namespace Protolyze\Parser\AST;

/**
 * Interface de base pour tous les nœuds de l'AST
 */
interface Node
{
    /**
     * Accepte un visiteur pour parcourir l'AST
     */
    public function accept(mixed $visitor): mixed;
}
