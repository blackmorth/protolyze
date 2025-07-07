<?php

namespace Protolyze\SIP;

/**
 * Enumération représentant les méthodes SIP standards selon RFC 3261 et extensions
 *
 * @link https://www.iana.org/assignments/sip-parameters/sip-parameters.xhtml#sip-parameters-2
 */
enum SipMethod: string
{
    // Méthodes SIP de base (RFC 3261)
    case INVITE = 'INVITE';     // Initie une session
    case ACK = 'ACK';          // Confirme la réception d'une réponse finale à INVITE
    case BYE = 'BYE';          // Termine une session
    case CANCEL = 'CANCEL';     // Annule une requête en attente
    case OPTIONS = 'OPTIONS';    // Interroge les capacités d'un serveur
    case REGISTER = 'REGISTER';   // Enregistre l'adresse de l'utilisateur

    // Extensions SIP
    case PRACK = 'PRACK';       // Confirmation provisoire (RFC 3262)
    case SUBSCRIBE = 'SUBSCRIBE';  // Demande de notification d'événement (RFC 6665)
    case NOTIFY = 'NOTIFY';      // Notification d'événement (RFC 6665)
    case PUBLISH = 'PUBLISH';     // Publication d'état d'événement (RFC 3903)
    case INFO = 'INFO';        // Information pendant une session (RFC 6086)
    case REFER = 'REFER';       // Transfert à une autre ressource (RFC 3515)
    case MESSAGE = 'MESSAGE';    // Message instantané (RFC 3428)
    case UPDATE = 'UPDATE';      // Mise à jour des paramètres de session (RFC 3311)

    // Extensions IMS/3GPP
    case SERVICE = 'SERVICE';    // Requêtes spécifiques au 3GPP IMS
    case SUBMIT = 'SUBMIT';      // Soumissions spécifiques IMS
    case RESOURCE = 'RESOURCE';  // Gestion des ressources dans IMS
    case PING = 'PING';          // Vérification de connectivité

    case BENOTIFY = 'BENOTIFY';   // Notification optimisée (RFC 6665)
    case SOURCEINFO = 'SOURCEINFO'; // Informations source (spécifications propriétaires)
    case SIPFRAG = 'SIPfrag';     // Transmission partielle d'un message SIP (RFC 3420)
    case ACL = 'ACL';             // Access Control List


    /**
     * Vérifie si une chaîne correspond à une méthode SIP valide
     *
     * @param  string $method La méthode SIP à vérifier
     * @return bool true si la méthode est valide, false sinon
     *
     * @example
     * if (SipMethod::isValid('INVITE')) {
     *    // Code pour traiter une méthode valide
     * }
     */
    public static function isValid(string $method): bool
    {
        return self::tryFrom($method) !== null;
    }

    /**
     * Convertit une chaîne en SipMethod ou lève une exception si invalide
     *
     * @param  string $method La méthode SIP à convertir
     * @return self L'instance de SipMethod correspondante
     * @throws \ValueError Si la méthode SIP est invalide
     *
     * @example
     * try {
     *    $method = SipMethod::fromStringOrFail('INVITE');
     *    // Utiliser $method...
     * } catch (\ValueError $e) {
     *    // Gérer l'erreur...
     * }
     */
    public static function fromStringOrFail(string $method): self
    {
        $sipMethod = self::tryFrom($method);

        if ($sipMethod === null) {
            throw new \ValueError(sprintf('La valeur "%s" n\'est pas une méthode SIP valide', $method));
        }

        return $sipMethod;
    }
} 
