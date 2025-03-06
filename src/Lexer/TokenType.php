<?php

namespace Protolyze\Lexer;

enum TokenType: string
{
    // Types de jetons pour la ligne de départ (requête ou statut)
    case METHOD = 'METHOD';                 // INVITE, REGISTER, OPTIONS, etc.
    case REQUEST_URI = 'REQUEST_URI';       // sip:user@domain.com
    case SIP_VERSION = 'SIP_VERSION';       // SIP/2.0
    case STATUS_CODE = 'STATUS_CODE';       // 200, 404, 500, etc.
    case REASON_PHRASE = 'REASON_PHRASE';   // OK, Not Found, etc.
    
    // Types de jetons pour les en-têtes
    case HEADER_NAME = 'HEADER_NAME';       // From, To, Call-ID, etc.
    case HEADER_VALUE = 'HEADER_VALUE';     // Valeur d'un en-tête
    case COLON = 'COLON';                   // :
    
    // Autres types de jetons
    case CRLF = 'CRLF';                     // \r\n
    case WHITESPACE = 'WHITESPACE';         // Espace, tabulation
    case BODY = 'BODY';                     // Corps du message
    
    // Jetons de fin et d'erreur
    case EOF = 'EOF';                       // Fin de fichier
    case ERROR = 'ERROR';                   // Erreur de lexing
}
