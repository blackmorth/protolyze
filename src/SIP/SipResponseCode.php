<?php

namespace Protolyze\SIP;

/**
 * Enumération représentant les codes de réponse SIP standards et extensions
 * 
 * @link https://www.iana.org/assignments/sip-parameters/sip-parameters.xhtml#sip-parameters-6
 */
enum SipResponseCode: int
{
    // 1xx - Réponses Provisoires
    case TRYING = 100;                // En cours de traitement
    case RINGING = 180;               // Destination sonne
    case CALL_BEING_FORWARDED = 181;  // Appel en cours de transfert
    case QUEUED = 182;                // Appel en file d'attente
    case SESSION_PROGRESS = 183;      // Session en cours de négociation
    case EARLY_DIALOG_TERMINATED = 199; // Dialogue précoce terminé

    // 2xx - Réponses de Succès
    case OK = 200;                    // Succès
    case ACCEPTED = 202;              // Requête acceptée, traitement différé

    // 3xx - Redirections
    case MULTIPLE_CHOICES = 300;      // Plusieurs choix
    case MOVED_PERMANENTLY = 301;     // Déplacé définitivement
    case MOVED_TEMPORARILY = 302;     // Déplacé temporairement
    case USE_PROXY = 305;             // Utiliser un proxy
    case ALTERNATIVE_SERVICE = 380;   // Service alternatif

    // 4xx - Erreurs Client
    case BAD_REQUEST = 400;           // Requête incorrecte
    case UNAUTHORIZED = 401;          // Non autorisé
    case PAYMENT_REQUIRED = 402;      // Paiement nécessaire (réservé à l'avenir)
    case FORBIDDEN = 403;             // Interdit
    case NOT_FOUND = 404;             // Non trouvé
    case METHOD_NOT_ALLOWED = 405;    // Méthode non autorisée
    case NOT_ACCEPTABLE = 406;        // Non acceptable
    case PROXY_AUTHENTICATION_REQUIRED = 407; // Authentification proxy requise
    case REQUEST_TIMEOUT = 408;       // Expiration de la requête
    case GONE = 410;                  // La ressource n'est plus disponible
    case CONDITIONAL_REQUEST_FAILED = 412; // Requête conditionnelle échouée
    case REQUEST_ENTITY_TOO_LARGE = 413;   // Corps de la requête trop grand
    case REQUEST_URI_TOO_LONG = 414;  // URI trop long
    case UNSUPPORTED_MEDIA_TYPE = 415;    // Type MIME non supporté
    case UNSUPPORTED_URI_SCHEME = 416;    // URI non supporté
    case UNKNOWN_RESOURCE_PRIORITY = 417; // Priorité de ressource inconnue
    case BAD_EXTENSION = 420;         // Extension SIP incorrecte
    case EXTENSION_REQUIRED = 421;    // Extension requise
    case SESSION_INTERVAL_TOO_SMALL = 422; // Intervalle de session trop petit
    case TEMPORARILY_UNAVAILABLE = 480; // Indisponible temporairement
    case CALL_TRANSACTION_DOES_NOT_EXIST = 481; // Transaction introuvable
    case LOOP_DETECTED = 482;         // Boucle détectée
    case TOO_MANY_HOPS = 483;         // Trop de sauts
    case ADDRESS_INCOMPLETE = 484;    // Adresse incomplète
    case AMBIGUOUS = 485;             // Ambigu
    case BUSY_HERE = 486;             // Occupé
    case REQUEST_TERMINATED = 487;    // Requête terminée
    case NOT_ACCEPTABLE_HERE = 488;   // Non acceptable ici
    case BAD_EVENT = 489;             // Événement incorrect
    case REQUEST_PENDING = 491;       // Requête en attente
    case UNDECIPHERABLE = 493;        // Indéchiffrable

    // 5xx - Erreurs Serveur
    case INTERNAL_SERVER_ERROR = 500; // Erreur interne du serveur
    case NOT_IMPLEMENTED = 501;       // Fonctionnalité non supportée
    case BAD_GATEWAY = 502;           // Passerelle incorrecte
    case SERVICE_UNAVAILABLE = 503;   // Service indisponible
    case SERVER_TIMEOUT = 504;        // Expiration du serveur
    case VERSION_NOT_SUPPORTED = 505; // Version de SIP non supportée
    case MESSAGE_TOO_LARGE = 513;     // Message trop grand

    // 6xx - Erreurs Globales
    case BUSY_EVERYWHERE = 600;       // Occupé partout
    case DECLINE = 603;               // Rejet
    case DOES_NOT_EXIST_ANYWHERE = 604; // N'existe nulle part
    case NOT_ACCEPTABLE_GLOBAL = 606;   // Non acceptable (global)

    /**
     * Vérifie si un entier correspond à un code de réponse SIP valide
     *
     * @param  int $code Le code à vérifier
     * @return bool true si le code est valide, false sinon
     */
    public static function isValid(int $code): bool
    {
        return self::tryFrom($code) !== null;
    }

    /**
     * Retourne la catégorie du code de réponse SIP
     * 
     * @return string Une des catégories : 1xx, 2xx, ..., 6xx
     */
    public function getCategory(): string
    {
        return match (true) {
            $this->value >= 100 && $this->value < 200 => '1xx - Réponses Provisoires',
            $this->value >= 200 && $this->value < 300 => '2xx - Réponses de Succès',
            $this->value >= 300 && $this->value < 400 => '3xx - Redirections',
            $this->value >= 400 && $this->value < 500 => '4xx - Erreurs Client',
            $this->value >= 500 && $this->value < 600 => '5xx - Erreurs Serveur',
            $this->value >= 600 => '6xx - Erreurs Globales',
        };
    }
}