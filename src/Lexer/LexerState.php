<?php

namespace Protolyze\Lexer;

/**
 * Enum représentant les états possibles du lexer durant l'analyse d'un message HTTP
 */
enum LexerState
{
    /**
     * État initial du lexer avant de commencer l'analyse
     */
    case START;

    /**
     * État pendant l'analyse de la ligne de requête HTTP (méthode, URI, version)
     */
    case REQUEST_LINE;

    /**
     * État pendant l'analyse de la ligne de statut HTTP (version, code, message)
     */
    case STATUS_LINE;

    /**
     * État pendant l'analyse des en-têtes HTTP
     */
    case HEADERS;

    /**
     * État pendant l'analyse du corps du message HTTP
     */
    case BODY;
} 
