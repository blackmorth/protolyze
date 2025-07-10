<?php

/**
 * Lexer State enum file
 *
 * This file contains the LexerState enum which defines all possible states
 * of the lexer during the tokenization process.
 *
 * @category  Protolyze
 * @package   Protolyze\Lexer
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
 */

namespace Protolyze\Lexer;

/**
 * Enum représentant les états possibles du lexer durant l'analyse d'un message HTTP
 *
 * @category  Protolyze
 * @package   Protolyze\Lexer
 * @author    Protolyze Team
 * @license   MIT
 * @link      https://github.com/protolyze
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
