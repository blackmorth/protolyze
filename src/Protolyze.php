<?php

namespace Protolyze;

use Protolyze\Debug\Debug;
use Protolyze\Lexer\Lexer;
use Protolyze\Lexer\Token;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\Parser;
use Protolyze\Visitor\JsonVisitor;
use Protolyze\Visitor\PrintVisitor;
use Protolyze\Visitor\VisitorInterface;

class Protolyze
{
    private const DOT_GRAPH_NOT_IMPLEMENTED = "La génération de graphes DOT n'est pas encore implémentée.";

    /**
     * Active ou désactive le mode de débogage verbeux
     *
     * @param  bool $verbose Active (true) ou désactive (false) le mode verbeux
     * @return self Pour permettre le chaînage des méthodes
     */
    public function setVerbose(bool $verbose = true): self
    {
        if (class_exists(Debug::class)) {
            Debug::enableVerbose($verbose);
        }
        return $this;
    }

    /**
     * Parse un message SIP et retourne l'AST correspondant
     *
     * @param  string $sipMessage Le message SIP à analyser
     * @return SipMessageNode L'arbre syntaxique abstrait résultant
     */
    public function parse(string $sipMessage): SipMessageNode
    {
        return $this->createParser()->parse($sipMessage);
    }

    /**
     * Tokenize un message SIP et retourne les tokens
     *
     * @param  string $sipMessage Le message SIP à tokenizer
     * @return array<Token> Les tokens générés
     */
    public function tokenize(string $sipMessage): array
    {
        return $this->createLexer($sipMessage)->tokenize();
    }

    /**
     * Visite un message SIP avec le visiteur fourni
     *
     * @param  SipMessageNode   $message Le message à
     *                                   visiter
     * @param  VisitorInterface $visitor Le visiteur à utiliser
     * @return mixed Le résultat de la visite
     */
    public function visit(SipMessageNode $message, VisitorInterface $visitor): mixed
    {
        return $message->accept($visitor);
    }

    /**
     * Convertit un message SIP en chaîne de caractères
     *
     * @param  SipMessageNode $message Le message à convertir
     * @param  bool           $format  Définit si le résultat doit
     *                                 être formaté
     * @return string Le message au format texte
     */
    public function toString(SipMessageNode $message, bool $format = false): string
    {
        $visitor = $this->createPrintVisitor($format);
        return $this->visit($message, $visitor);
    }

    /**
     * Convertit un message SIP en JSON
     *
     * @param  SipMessageNode $message     Le message à
     *                                     convertir
     * @param  bool           $prettyPrint Définit si le JSON doit être
     *                                     formaté
     * @return string Le message au format JSON
     */
    public function toJson(SipMessageNode $message, bool $prettyPrint = false): string
    {
        $visitor = $this->createJsonVisitor();
        $this->visit($message, $visitor);
        $options = $prettyPrint ? JSON_PRETTY_PRINT : 0;
        return $visitor->toJson($options);
    }

    /**
     * Parse un message SIP et le reconvertit en chaîne (utile pour normaliser)
     *
     * @param  string $sipMessage Le message SIP à normaliser
     * @param  bool   $format     Définit si le résultat doit
     *                            être formaté
     * @return string Le message normalisé
     */
    public function normalize(string $sipMessage, bool $format = false): string
    {
        $ast = $this->parse($sipMessage);
        return $this->toString($ast, $format);
    }

    /**
     * Affiche une représentation détaillée des tokens d'un message SIP
     *
     * @param  string $sipMessage Le message SIP à analyser
     * @return string Les informations de débogage
     * @throws \RuntimeException Si la classe Debug n'existe pas
     */
    public function debug(string $sipMessage): string
    {
        if (!class_exists(Debug::class)) {
            throw new \RuntimeException('Debug functionality is not available');
        }

        // Tokenize
        $tokens = $this->tokenize($sipMessage);
        $tokenOutput = Debug::dumpTokens($tokens);

        // Parse
        $ast = $this->parse($sipMessage);
        $astOutput = Debug::dumpAST($ast);

        return $tokenOutput . "\n\n" . $astOutput;
    }

    /**
     * Génère une représentation graphique de l'AST au format DOT (Graphviz)
     *
     * @param  SipMessageNode $ast L'AST à visualiser
     * @return string Le graphe au format DOT ou un message d'erreur
     */
    public function generateDotGraph(SipMessageNode $ast): string
    {
        // Cette méthode pourrait être implémentée pour générer une visualisation
        // graphique de l'AST. Ce serait utile pour des messages SIP complexes.
        return self::DOT_GRAPH_NOT_IMPLEMENTED;
    }

    /**
     * Crée une instance de Parser
     *
     * @return Parser Une nouvelle instance de Parser
     */
    protected function createParser(): Parser
    {
        return new Parser();
    }

    /**
     * Crée une instance de Lexer
     *
     * @param  string $sipMessage Le message SIP à analyser
     * @return Lexer Une nouvelle instance de Lexer
     */
    protected function createLexer(string $sipMessage): Lexer
    {
        return new Lexer($sipMessage);
    }

    /**
     * Crée une instance de PrintVisitor
     *
     * @param  bool $format Définit si le résultat doit être formaté
     * @return PrintVisitor Une nouvelle instance de PrintVisitor
     */
    protected function createPrintVisitor(bool $format): PrintVisitor
    {
        return new PrintVisitor($format);
    }

    /**
     * Crée une instance de JsonVisitor
     *
     * @return JsonVisitor Une nouvelle instance de JsonVisitor
     */
    protected function createJsonVisitor(): JsonVisitor
    {
        return new JsonVisitor();
    }
}
