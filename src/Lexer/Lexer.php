<?php

namespace Protolyze\Lexer;

use Protolyze\Exception\LexerException;
use Protolyze\SIP\SipMethod;

class Lexer
{
    private int $position = 0;
    private int $line = 1;
    private int $length;

    private LexerState $state = LexerState::START;
    private int $currentHeaderPart = 0; // 0 = nom, 1 = valeur
    private bool $emptyLineFound = false;
    
    public function __construct(private readonly string $input)
    {
        $this->length = strlen($input);
    }
    
    /**
     * Tokenize le message SIP entier
     * 
     * @return array<Token> Liste des tokens extraits du message SIP
     * @throws LexerException Si une erreur survient durant l'analyse lexicale
     */
    public function tokenize(): array
    {
        $tokens = [];

        if ($this->length === 0) {
            return $tokens;
        }

        try {
            while ($this->position < $this->length) {
                $token = $this->nextToken();
                $tokens[] = $token;
                
                if ($token->type === TokenType::EOF) {
                    break;
                }
            }
        } catch (\Exception $e) {
            if (!($e instanceof LexerException)) {
                throw new LexerException(
                    $e->getMessage(), 
                    $this->line, 
                    $this->position, 
                    $this->getContextSnippet()
                );
            }
            throw $e;
        }

        return !empty($tokens) ? $tokens : [];
    }
    
    /**
     * Récupère le prochain token du flux d'entrée
     */
    private function nextToken(): Token
    {
        // Fin du texte
        if ($this->position >= $this->length) {
            return new Token(TokenType::EOF, '', $this->position, $this->line);
        }
        
        // Traitement des retours à la ligne
        if ($this->match("\r\n")) {
            $token = new Token(TokenType::CRLF, "\r\n", $this->position, $this->line);
            $this->position += 2;
            $this->line++;
            
            $this->handleStateTransition();
            return $token;
        }
        
        // Traitement des espaces blancs
        if (preg_match('/^[ \t]+/', substr($this->input, $this->position), $matches)) {
            $value = $matches[0];
            $token = new Token(TokenType::WHITESPACE, $value, $this->position, $this->line);
            $this->position += strlen($value);
            return $token;
        }
        
        // Traitement des deux-points pour les en-têtes
        if ($this->current() === ':' && $this->state === LexerState::HEADERS) {
            $token = new Token(TokenType::COLON, ':', $this->position, $this->line);
            $this->position++;
            $this->currentHeaderPart = 1; // On passe à la valeur de l'en-tête
            return $token;
        }
        
        // Si nous sommes dans le corps du message, tout est considéré comme BODY
        if ($this->state === LexerState::BODY) {
            return $this->extractBodyToken();
        }
        
        // Traitement des autres jetons en fonction de l'état
        return match($this->state) {
            LexerState::START => $this->processStartToken(),
            LexerState::REQUEST_LINE => $this->processRequestLineToken(),
            LexerState::STATUS_LINE => $this->processStatusLineToken(),
            LexerState::HEADERS => $this->processHeaderToken(),
            default => throw new LexerException(
                "État du lexer non géré", 
                $this->line, 
                $this->position, 
                $this->getContextSnippet()
            )
        };
    }
    
    /**
     * Gère les transitions d'état après la détection d'un retour à la ligne
     */
    private function handleStateTransition(): void
    {
        // Si nous sommes dans l'état START, nous passons à l'analyse de la première ligne
        if ($this->state === LexerState::START) {
            // Déterminer s'il s'agit d'une requête ou d'une réponse
            $firstChar = $this->position < $this->length ? $this->current() : null;

            if ($firstChar === 'S') {
                $this->state = LexerState::STATUS_LINE;
            } else {
                $this->state = LexerState::REQUEST_LINE;
            }
            return;
        }

        // Si nous sommes en train d'analyser une ligne de requête/statut et rencontrons un CRLF,
        // nous passons à l'analyse des en-têtes
        if ($this->state === LexerState::REQUEST_LINE || $this->state === LexerState::STATUS_LINE) {
            $this->state = LexerState::HEADERS;
            $this->currentHeaderPart = 0;  // On commence par un nom d'en-tête
            return;
        }

        // Si nous sommes dans les en-têtes
        if ($this->state === LexerState::HEADERS) {
            // Si nous venons de traiter une valeur d'en-tête, nous revenons au nom pour le prochain en-tête
            if ($this->currentHeaderPart === 1) {
                $this->currentHeaderPart = 0;
            }

            // Si nous trouvons une ligne vide (CRLF juste après un autre CRLF),
            // nous passons au corps du message
            if ($this->match("\r\n", $this->position - 2)) {  // Vérifier si les 2 caractères précédant le CRLF actuel étaient aussi un CRLF
                $this->state = LexerState::BODY;
                $this->emptyLineFound = true;
            }
        }
    }
    
    /**
     * Traite un token dans l'état initial
     */
    private function processStartToken(): Token
    {
        $start = $this->position;
        
        // Lire un mot jusqu'au prochain espace
        $this->readUntilWhitespace();
        $value = substr($this->input, $start, $this->position - $start);
        
        // Déterminer si c'est une méthode SIP ou une version SIP
        if (SipMethod::isValid($value)) {
                $this->state = LexerState::REQUEST_LINE;
            return new Token(TokenType::METHOD, $value, $start, $this->line);
        } else if (strtoupper(substr($value, 0, 3)) === 'SIP') {
            $this->state = LexerState::STATUS_LINE;
            return new Token(TokenType::SIP_VERSION, $value, $start, $this->line);
        } else {
            throw new LexerException(
                "Impossible de reconnaître la ligne de départ", 
                $this->line, 
                $start, 
                $value
            );
        }
    }
    
    /**
     * Traite un token dans l'état de ligne de requête
     */
    private function processRequestLineToken(): Token
    {
        static $requestLinePart = 0;
        $start = $this->position;
        
        if ($requestLinePart === 0) {
            // Nous attendons l'URI après la méthode
            $this->readUntilWhitespace();
            $value = substr($this->input, $start, $this->position - $start);
            $requestLinePart = 1;
            return new Token(TokenType::REQUEST_URI, $value, $start, $this->line);
        } else {
            // Nous attendons la version SIP
            $this->readUntilDelimiter();
            $value = substr($this->input, $start, $this->position - $start);
            $requestLinePart = 0; // Réinitialiser pour la prochaine requête
            return new Token(TokenType::SIP_VERSION, $value, $start, $this->line);
        }
    }
    
    /**
     * Traite un token dans l'état de ligne de statut
     */
    private function processStatusLineToken(): Token
    {
        static $statusLinePart = 0;
        $start = $this->position;
        
        if ($statusLinePart === 0) {
            // Nous attendons le code de statut après la version SIP
            $this->readUntilWhitespace();
            $value = substr($this->input, $start, $this->position - $start);
            
            // Vérifier que le code d'état est un nombre
            if (!preg_match('/^\d{3}$/', $value)) {
                throw new LexerException(
                    "Code d'état SIP invalide", 
                    $this->line, 
                    $start, 
                    $value
                );
            }
            
            $statusLinePart = 1;
            return new Token(TokenType::STATUS_CODE, $value, $start, $this->line);
        } else {
            // Nous attendons la phrase de raison
            $this->readUntilDelimiter();
            $value = substr($this->input, $start, $this->position - $start);
            $statusLinePart = 0; // Réinitialiser pour la prochaine réponse
            return new Token(TokenType::REASON_PHRASE, $value, $start, $this->line);
        }
    }
    
    /**
     * Traite un token dans l'état d'en-tête
     */
    private function processHeaderToken(): Token
    {
        $start = $this->position;

        if ($this->currentHeaderPart === 0) {
            // Nom de l'en-tête
            while (
                $this->position < $this->length &&
                $this->current() !== ':' &&
                !($this->current() === "\r" && $this->peek() === "\n")
            ) {
                $this->position++;
            }

            $value = substr($this->input, $start, $this->position - $start);

            // Vérifier que le nom de l'en-tête n'est pas vide
            if (trim($value) === '') {
                throw new LexerException(
                    "Nom d'en-tête vide",
                    $this->line,
                    $start,
                    "près de \"" . $this->getContextSnippet() . "\""
                );
            }

            return new Token(TokenType::HEADER_NAME, $value, $start, $this->line);
        } else {
            // Valeur de l'en-tête
            $this->readUntilDelimiter();
            $value = substr($this->input, $start, $this->position - $start);
            // Supprimer les espaces en début et fin
            $value = trim($value);
            return new Token(TokenType::HEADER_VALUE, $value, $start, $this->line);
        }
    }
    
    /**
     * Extrait le token du corps du message
     */
    private function extractBodyToken(): Token
    {
        $start = $this->position;
        $this->position = $this->length; // On consomme tout le reste du message
        $value = substr($this->input, $start);

        return new Token(TokenType::BODY, $value, $start, $this->line);
    }

    /**
     * Lit les caractères jusqu'à ce qu'un espace blanc ou un délimiteur soit trouvé
     */
    private function readUntilWhitespace(): void
    {
        while (
            $this->position < $this->length && 
            !($this->current() === ' ' || $this->current() === "\t") && 
            !($this->current() === "\r" && $this->peek() === "\n")
        ) {
            $this->position++;
        }
    }
    
    /**
     * Lit les caractères jusqu'à ce qu'un délimiteur de ligne soit trouvé
     */
    private function readUntilDelimiter(): void
    {
        while (
            $this->position < $this->length && 
            !($this->current() === "\r" && $this->peek() === "\n")
        ) {
            $this->position++;
        }
    }
    
    /**
     * Récupère le caractère à la position actuelle
     */
    private function current(): string
    {
        return $this->position < $this->length ? $this->input[$this->position] : '';
    }


    /**
     * Récupère le caractère à une position relative à la position actuelle
     */
    private function peek(int $offset = 1): string
    {
        if ($this->position + $offset >= $this->length) {
            return '';
        }
        return $this->input[$this->position + $offset];
    }
    
    /**
     * Vérifie si le pattern correspond au texte à la position actuelle
     */
    private function match(string $pattern): bool
    {
        $len = strlen($pattern);
        if ($this->position + $len > $this->length) {
            return false;
        }

        return substr($this->input, $this->position, $len) === $pattern;
    }

    /**
     * Récupère un extrait du contexte autour de la position actuelle pour les messages d'erreur
     */
    private function getContextSnippet(int $contextLength = 20): string
    {
        $start = max(0, $this->position - $contextLength);
        $end = min($this->length, $this->position + $contextLength);
        
        return substr($this->input, $start, $end - $start);
    }
}
