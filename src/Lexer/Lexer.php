<?php

namespace Protolyze\Lexer;

use Protolyze\Exception\LexerException;

class Lexer
{
    private string $input;
    private int $position = 0;
    private int $line = 1;
    private int $length;
    
    // États du lexer
    private const STATE_START = 0;           // État initial
    private const STATE_REQUEST_LINE = 1;    // Analyse de la ligne de requête
    private const STATE_STATUS_LINE = 2;     // Analyse de la ligne de statut
    private const STATE_HEADERS = 3;         // Analyse des en-têtes
    private const STATE_BODY = 4;            // Analyse du corps du message
    
    // Méthodes SIP standard
    private const SIP_METHODS = [
        'INVITE', 'ACK', 'BYE', 'CANCEL', 'OPTIONS', 'REGISTER',
        'PRACK', 'SUBSCRIBE', 'NOTIFY', 'PUBLISH', 'INFO', 'REFER',
        'MESSAGE', 'UPDATE'
    ];
    
    private LexerState $state = LexerState::START;
    private int $currentHeaderPart = 0; // 0 = nom, 1 = valeur
    private bool $emptyLineFound = false;
    
    public function __construct(string $input)
    {
        $this->input = $input;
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
        
        return $tokens;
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
        // Détection d'une ligne vide (transition vers le corps du message)
        if ($this->state === LexerState::HEADERS && $this->match("\r\n")) {
            $this->emptyLineFound = true;
            $this->state = LexerState::BODY;
            $this->position += 2; // Consommer le deuxième CRLF
            $this->line++;
        } else if ($this->state === LexerState::START) {
            // Si nous sommes encore dans l'état de départ après un CRLF, nous sommes dans les en-têtes
            $this->state = LexerState::HEADERS;
        } else if ($this->state === LexerState::REQUEST_LINE || $this->state === LexerState::STATUS_LINE) {
            // Après la ligne de début, on passe aux en-têtes
            $this->state = LexerState::HEADERS;
            $this->currentHeaderPart = 0;
        } else if ($this->state === LexerState::HEADERS) {
            // Nouveau header
            $this->currentHeaderPart = 0;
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
        if (in_array($value, self::SIP_METHODS)) {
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
        if ($this->position >= $this->length) {
            return '';
        }
        return $this->input[$this->position];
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
