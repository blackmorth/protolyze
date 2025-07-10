<?php

namespace Protolyze\Parser;

use Protolyze\Exception\ParserException;
use Protolyze\Lexer\Lexer;
use Protolyze\Lexer\LexerInterface;
use Protolyze\Lexer\Token;
use Protolyze\Lexer\TokenType;
use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;
use Protolyze\SIP\SipResponseCode;

class Parser implements ParserInterface
{
    /**
     *
     *
     * @var array<Token>
     */
    private array $tokens = [];
    private int $position = 0;
    private int $count = 0;

    /**
     * Parse un message SIP et retourne l'AST correspondant
     */
    public function parse(string $input): SipMessageNode
    {
        // Lexer le message SIP pour obtenir les tokens
        $lexer = $this->createLexer($input);
        $this->tokens = $lexer->tokenize();
        $this->count = count($this->tokens);
        $this->position = 0;

        if (!empty($this->tokens)) {
            // Déterminer si c'est une requête ou une réponse
            $startLine = $this->parseStartLine();

            // Analyser les en-têtes
            $headers = $this->parseHeaders();

            // Analyser le corps du message s'il existe
            $body = $this->parseBody();

            // Créer et retourner le nœud de message SIP
            return new SipMessageNode($startLine, $headers, $body);
        }

        throw new ParserException("Message SIP vide");

    }

    /**
     * Analyse la ligne de départ (requête ou réponse)
     */
    private function parseStartLine(): RequestLineNode|StatusLineNode
    {
        $this->skipWhitespaceAndComments();

        $token = $this->current();

        if ($token->type === TokenType::METHOD) {
            return $this->parseRequestLine();
        } elseif ($token->type === TokenType::SIP_VERSION) {
            return $this->parseStatusLine();
        } else {
            throw new ParserException(
                "Ligne de départ invalide, attendu METHOD ou SIP_VERSION",
                $token->line,
                $token->startPosition,
                $token->value,
            );
        }
    }

    /**
     * Analyse une ligne de requête (ex: INVITE sip:user@domain.com SIP/2.0)
     */
    private function parseRequestLine(): RequestLineNode
    {
        // Extraire la méthode
        $methodToken = $this->consume(TokenType::METHOD);
        $method = $methodToken->value;

        $this->skipWhitespace();

        // Extraire l'URI
        $uriToken = $this->consume(TokenType::REQUEST_URI);
        $uri = $uriToken->value;

        $this->skipWhitespace();

        // Extraire la version SIP
        $versionToken = $this->consume(TokenType::SIP_VERSION);
        $version = $versionToken->value;

        // Vérifier qu'il y a un retour à la ligne après
        $this->consume(TokenType::CRLF);

        return new RequestLineNode($method, $uri, $version);
    }

    /**
     * Analyse une ligne de statut (ex: SIP/2.0 200 OK)
     */
    private function parseStatusLine(): StatusLineNode
    {
        // Extraire la version SIP
        $versionToken = $this->consume(TokenType::SIP_VERSION);
        $version = $versionToken->value;

        $this->skipWhitespace();

        // Extraire le code de statut
        $statusCodeToken = $this->consume(TokenType::STATUS_CODE);
        $statusCode = (int) $statusCodeToken->value;

        if (!is_numeric($statusCode) || !SipResponseCode::isValid((int) $statusCode)) {
            throw new \InvalidArgumentException('Code de statut SIP invalide : ' . $statusCode);
        }

        $this->skipWhitespace();

        // Extraire la phrase de raison
        $reasonPhraseToken = $this->consume(TokenType::REASON_PHRASE);
        $reasonPhrase = $reasonPhraseToken->value;

        // Vérifier qu'il y a un retour à la ligne après
        $this->consume(TokenType::CRLF);

        return new StatusLineNode(
            $version,
            SipResponseCode::from((int) $statusCode),
            $reasonPhrase,
        );
    }

    /**
     * Analyse les en-têtes SIP
     *
     * @return array<HeaderNode>
     */
    private function parseHeaders(): array
    {
        $headers = [];
        while ($this->position < $this->count) {
            $this->skipWhitespaceAndComments();

            if ($this->position >= $this->count) {
                break;
            }

            // Si on trouve une ligne vide, c'est la fin des en-têtes
            if ($this->check(TokenType::CRLF)) {
                $this->advance(); // Consommer le CRLF de la ligne vide
                break;
            }

            // Sinon, analyser l'en-tête
            $headers[] = $this->parseHeader();
        }

        return $headers;
    }

    /**
     * Analyse un en-tête SIP individuel
     */
    private function parseHeader(): HeaderNode
    {
        // Extraire le nom de l'en-tête
        $nameToken = $this->consume(TokenType::HEADER_NAME);
        $name = $nameToken->value;

        // Consommer le séparateur ':'
        $this->consume(TokenType::COLON);

        $this->skipWhitespace();

        // Extraire la valeur de l'en-tête
        $valueToken = $this->consume(TokenType::HEADER_VALUE);
        $value = $valueToken->value;

        // Vérifier qu'il y a un retour à la ligne après
        $this->consume(TokenType::CRLF);

        return new HeaderNode($name, $value);
    }

    /**
     * Analyse le corps du message SIP s'il existe
     */
    private function parseBody(): ?BodyNode
    {
        if ($this->position >= $this->count) {
            return null; // Plus de tokens, pas de corps
        }

        // Si le prochain token n'est pas un BODY, il n'y a pas de corps
        if (!$this->check(TokenType::BODY)) {
            return null;
        }

        $bodyToken = $this->consume(TokenType::BODY);
        $content = $bodyToken->value;

        // Déterminer le type de contenu à partir des en-têtes (simpliste pour l'exemple)
        $contentType = "application/sdp"; // Par défaut

        return new BodyNode($content, $contentType);
    }

    /**
     * Vérifie si le token actuel est du type spécifié sans avancer la position
     */
    private function check(TokenType $type): bool
    {
        if ($this->isAtEnd()) {
            return false;
        }
        return $this->current()->type === $type;
    }

    /**
     * Consomme un token du type spécifié et avance la position
     *
     * @throws ParserException si le token n'est pas du type attendu
     */
    private function consume(TokenType $type): Token
    {
        if ($this->check($type)) {
            return $this->advance();
        }

        $token = $this->current();
        throw new ParserException(
            "Token inattendu, attendu " . $type->name,
            $token->line,
            $token->startPosition,
            $token->value,
        );
    }

    /**
     * Retourne le token actuel sans avancer la position
     */
    private function current(): Token
    {
        if ($this->isAtEnd()) {
            return $this->tokens[$this->count - 1]; // Dernier token (probablement EOF)
        }
        return $this->tokens[$this->position];
    }

    /**
     * Avance la position et retourne le token précédent
     */
    private function advance(): Token
    {
        if (!$this->isAtEnd()) {
            $this->position++;
        }
        return $this->tokens[$this->position - 1];
    }

    /**
     * Vérifie si tous les tokens ont été consommés
     */
    private function isAtEnd(): bool
    {
        return $this->position >= $this->count ||
               $this->tokens[$this->position]->type === TokenType::EOF;
    }

    /**
     * Ignore les espaces blancs
     */
    private function skipWhitespace(): void
    {
        while ($this->check(TokenType::WHITESPACE)) {
            $this->advance();
        }
    }

    /**
     * Ignore les espaces blancs et les commentaires
     */
    private function skipWhitespaceAndComments(): void
    {
        $this->skipWhitespace();
        // Si vous implémentez des commentaires SIP, vous pouvez les ignorer ici
    }

    /**
     * Crée une instance de Lexer
     *
     * @param  string $input Le message SIP à analyser
     * @return LexerInterface Une nouvelle instance de Lexer
     */
    protected function createLexer(string $input): LexerInterface
    {
        return new Lexer($input);
    }
}
