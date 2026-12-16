# Protolyze

Analyse de captures SIP. Protolyze range chaque message dans sa transaction et son dialogue
([RFC 3261](https://www.rfc-editor.org/rfc/rfc3261) §12 et §17), puis relève ce que la capture montre ou ne montre pas :
requête sans réponse finale, 2xx sans ACK, dialogue sans BYE, 2xx après un CANCEL, requête après la fin du dialogue,
retransmissions, réponses et ACK orphelins.

Ce sont des **constats, pas des diagnostics** : une réponse absente peut venir d'un élément en panne comme d'une capture
coupée trop tôt. Chaque constat désigne les messages qui le fondent.

La lecture des messages (formes compactes, corps, multipart, SDP) est confiée à
[universal-mime](https://github.com/blackmorth/universal-mime) (1.6 ou plus) ; Protolyze ne s'occupe que du protocole.

PHP 8.2+.

```sh
composer require blackmorth/protolyze
```

## En ligne de commande

Des messages bruts collés les uns aux autres, comme sur une connexion TCP :

```sh
vendor/bin/protolyze appel.sip                    # rapport texte
vendor/bin/protolyze --format=json appel.sip      # pour un autre outil
vendor/bin/protolyze --format=mermaid appel.sip   # diagramme de séquence
cat *.sip | vendor/bin/protolyze --call-id=a84b4c76e66710@pc33.example.com
```

```
Call-ID proxy@example.com
  dialogue a1 / b1 : terminated, fin par 200 OK proxy.sip#10
  INVITE proxy.sip#1 -> 180 Ringing proxy.sip#4, 200 OK proxy.sip#6
  INVITE proxy.sip#2 -> 180 Ringing proxy.sip#3, 200 OK proxy.sip#5
  ...
Constats (1)
  [no-ack-for-2xx] proxy@example.com : 200 OK proxy.sip#5 à INVITE proxy.sip#2 sans ACK
```

## En PHP

Un journal a son propre format : son lecteur fournit des `CapturedMessage`, avec l'heure et les adresses quand il les
connaît. Sans adresses, les participants du diagramme sont déduits de From et de To.

```php
use Protolyze\Analysis\Analyzer;
use Protolyze\Capture\CapturedMessage;
use UniversalMime\UniversalMime;

$analysis = Analyzer::analyze((function () use ($journal) {
    foreach ($journal as $entry) {
        yield new CapturedMessage(
            UniversalMime::parse($entry->raw),
            time: $entry->time,
            source: $entry->from,            // "10.0.0.1:5060", nom d'un serveur…
            destination: $entry->to,
            origin: "{$entry->file}:{$entry->line}",
        );
    }
})());

foreach ($analysis->findings() as $finding) {
    $finding->kind;          // FindingKind::NoAckForSuccess…
    $finding->description;   // "200 OK appel.log:812 2026-12-16 10:00:01.234+00:00 à INVITE … sans ACK"
    $finding->events;        // messages en cause
}
$analysis->transactions;     // requête, réponses provisoires et finales, CANCEL, ACK d'échec, retransmissions
$analysis->dialogs;          // état early / confirmed / terminated, fin, ACK des 2xx par saut
```

Sorties : `TextReport`, `JsonReport`, `MermaidSequence` (`Protolyze\Output`).

## Règles suivies

| Sujet | Règle | RFC 3261 |
|---|---|---|
| Transaction | branche du Via du haut + sent-by + méthode ; l'ACK d'un échec rejoint son INVITE | §17.2.3 |
| Sans branche `z9hG4bK` | Call-ID, CSeq, tag From et Via | §17.2.3 (RFC 2543) |
| CANCEL | transaction à part, rattachée à l'INVITE de même branche | §9.1 |
| Dialogue | Call-ID + les deux tags ; un 1xx avec tag le crée, le 2xx le confirme | §12.1 |
| Fourche | un dialogue par tag de l'appelé | §13.2.2.4 |
| ACK d'un 2xx | rattaché au dialogue, saut par saut (CSeq + sent-by) | §13.2.2.4 |
| Fin | réponse finale au BYE, échec de l'INVITE, 408 ou 481 en dialogue | §12.2.1.2, §15 |

Chaque saut d'un proxy en route forme sa propre transaction : la capture d'un appel à travers un proxy en compte
plusieurs, dans le même dialogue. Les messages doivent arriver dans l'ordre où ils ont circulé. Un même message
journalisé par l'émetteur et par le récepteur apparaît comme une retransmission.

L'analyse ne garde pas les messages, seulement leurs champs SIP, une seule copie par valeur répétée, et leur
référence (`origin`) pour les relire : 140 000 messages tiennent en 124 Mo et environ 9 s de CPU, lecture comprise.

Non suivis : les dialogues d'abonnement (SUBSCRIBE/NOTIFY, RFC 6665) et REFER.

## Développement

```sh
composer install
composer check   # php-cs-fixer, PHPStan niveau max, PHPUnit
```

Les captures de test sont dans `tests/fixtures/` (messages bruts en CRLF).

## Licence

MIT
