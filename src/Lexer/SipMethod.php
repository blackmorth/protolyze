<?php

namespace Protolyze\Lexer;

/**
 * Enum représentant les méthodes SIP standards
 */
enum SipMethod: string
{
    case INVITE = 'INVITE';
    case ACK = 'ACK';
    case BYE = 'BYE';
    case CANCEL = 'CANCEL';
    case OPTIONS = 'OPTIONS';
    case REGISTER = 'REGISTER';
    case PRACK = 'PRACK';
    case SUBSCRIBE = 'SUBSCRIBE';
    case NOTIFY = 'NOTIFY';
    case PUBLISH = 'PUBLISH';
    case INFO = 'INFO';
    case REFER = 'REFER';
    case MESSAGE = 'MESSAGE';
    case UPDATE = 'UPDATE';
    
    /**
     * Vérifie si une chaîne correspond à une méthode SIP valide
     */
    public static function isValid(string $method): bool
    {
        return self::tryFrom($method) !== null;
    }
    
    /**
     * Convertit une chaîne en SipMethod ou retourne null si invalide
     */
    public static function fromString(string $method): ?self
    {
        return self::tryFrom($method);
    }
} 