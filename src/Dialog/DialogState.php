<?php

declare(strict_types=1);

namespace Protolyze\Dialog;

/**
 * RFC 3261 §12 : un 1xx avec tag crée un dialogue précoce, le 2xx le confirme, BYE ou un échec le termine.
 */
enum DialogState: string
{
    case Early = 'early';
    case Confirmed = 'confirmed';
    case Terminated = 'terminated';
}
