<?php

declare(strict_types=1);

namespace Protolyze\Finding;

/**
 * Ce que la capture montre ou ne montre pas. Ce sont des constats, pas des diagnostics : une réponse
 * absente peut venir d'un élément en panne comme d'une capture coupée trop tôt.
 */
enum FindingKind: string
{
    case NoFinalResponse = 'no-final-response';
    case ResponseWithoutRequest = 'response-without-request';
    case NoAckForSuccess = 'no-ack-for-2xx';
    case NoAckForFailure = 'no-ack-for-failure';
    case AckWithoutInvite = 'ack-without-invite';
    case DialogNotTerminated = 'dialog-not-terminated';
    case AnsweredAfterCancel = 'answered-after-cancel';
    case RequestAfterDialogEnd = 'request-after-dialog-end';
    case Retransmission = 'retransmission';
}
