# Protolyze

![Protolyze CI](https://github.com/blackmorth/protolyze/workflows/Protolyze%20CI/badge.svg)
[![codecov](https://codecov.io/gh/blackmorth/protolyze/branch/main/graph/badge.svg)](https://codecov.io/gh/blackmorth/protolyze)

Protolyze est une librairie PHP pour analyser et manipuler les messages SIP.

## Installation

Utilisez Composer pour installer la librairie :

```bash
composer require blackmorth/protolyze
```

## Utilisation

```php
use Protolyze\Protolyze;

$sip = new Protolyze();
$message = $sip->parse($sipMessage);

// Accéder aux informations du message
echo $message->isRequest() ? "Requête" : "Réponse";
echo $message->startLine->method ?? "";

// Convertir en JSON
$json = $sip->toJson($message, true);

// Normaliser un message
$normalized = $sip->normalize($sipMessage);
```

## Développement

### Avec Docker

```bash
# Construction de l'image
make build

# Exécution des tests
make test

# Génération du rapport de couverture
make coverage

# Vérification du style de code
make lint
```

### Documentation

La documentation est disponible [ici](https://blackmorth.github.io/protolyze/).

## Licence

MIT
