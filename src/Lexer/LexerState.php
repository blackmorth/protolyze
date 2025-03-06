<?php

namespace Protolyze\Lexer;

/**
 * Enum représentant les états possibles du lexer durant l'analyse
 */
enum LexerState
{
    case START;           // État initial
    case REQUEST_LINE;    // Analyse de la ligne de requête
    case STATUS_LINE;     // Analyse de la ligne de statut
    case HEADERS;         // Analyse des en-têtes
    case BODY;            // Analyse du corps du message
} 