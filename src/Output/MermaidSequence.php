<?php

declare(strict_types=1);

namespace Protolyze\Output;

use Protolyze\Analysis\Analysis;
use Protolyze\Capture\SipEvent;
use Protolyze\Finding\FindingKind;

/**
 * Diagramme de séquence Mermaid de la capture : une flèche par message, les retransmissions marquées,
 * et une note sur chaque constat, au message qui le fonde.
 */
final class MermaidSequence
{
    public static function render(Analysis $analysis): string
    {
        $retransmitted = [];
        $notes = [];
        foreach ($analysis->findings() as $finding) {
            if ($finding->kind === FindingKind::Retransmission) {
                foreach (\array_slice($finding->events, 1) as $event) {
                    $retransmitted[$event->index] = true;
                }
                continue;
            }
            $notes[$finding->events[0]->index][] = $finding->kind->value;
        }

        $participants = [];
        $body = [];
        foreach ($analysis->events as $event) {
            [$sender, $receiver] = array_map(
                static function (string $name) use (&$participants): string {
                    return $participants[$name] ??= 'P' . (\count($participants) + 1);
                },
                EventLabel::endpoints($event)
            );
            $arrow = $event->sip->isRequest() ? '->>' : '-->>';
            $body[] = "    {$sender}{$arrow}{$receiver}: " . self::text(self::label($event, isset($retransmitted[$event->index])));
            foreach ($notes[$event->index] ?? [] as $note) {
                $body[] = "    Note over {$sender},{$receiver}: " . self::text($note);
            }
        }

        $lines = ['sequenceDiagram'];
        foreach ($participants as $name => $alias) {
            $lines[] = "    participant {$alias} as " . self::text($name);
        }

        return implode("\n", [...$lines, ...$body]) . "\n";
    }

    private static function label(SipEvent $event, bool $retransmission): string
    {
        $sip = $event->sip;
        $label = $sip->summary() . ($sip->isRequest() ? " (CSeq {$sip->cseqNumber})" : '') . ' ' . $event->reference();

        return $retransmission ? "{$label} (retransmission)" : $label;
    }

    /**
     * ";" coupe une ligne Mermaid et "#" ouvre une entité : on les remplace par leur code.
     */
    private static function text(string $text): string
    {
        return strtr($text, [';' => '#59;', '#' => '#35;', "\n" => ' ']);
    }
}
