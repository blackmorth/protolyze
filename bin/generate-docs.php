#!/usr/bin/env php
<?php

// Script simple pour générer la documentation
// Dans un projet réel, vous pourriez utiliser phpDocumentor ou une autre solution

echo "Génération de la documentation pour Protolyze..." . PHP_EOL;

// Répertoire de destination
$docsDir = __DIR__ . '/../docs';

// Création du répertoire si nécessaire
if (!is_dir($docsDir)) {
    mkdir($docsDir, 0755, true);
}

$classes = [
    'Protolyze' => 'src/Protolyze.php',
    'Lexer' => 'src/Lexer/Lexer.php',
    'Parser' => 'src/Parser/Parser.php',
    'PrintVisitor' => 'src/Visitor/PrintVisitor.php',
    'JsonVisitor' => 'src/Visitor/JsonVisitor.php',
    'DebugVisitor' => 'src/Visitor/DebugVisitor.php',
];

$index = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Documentation Protolyze</title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; margin: 0; padding: 20px; }
        h1 { color: #333; }
        ul { list-style-type: none; padding: 0; }
        li { margin-bottom: 10px; }
        a { color: #0066cc; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h1>Documentation Protolyze</h1>
    <p>Bibliothèque d'analyse de messages SIP</p>
    
    <h2>Classes principales</h2>
    <ul>
HTML;

foreach ($classes as $name => $path) {
    $index .= "        <li><a href=\"{$name}.html\">{$name}</a></li>\n";
    
    // Extraction de la documentation depuis le code source
    $source = file_get_contents(__DIR__ . '/../' . $path);
    
    // Simplification extrême - dans un cas réel, utilisez phpDocumentor
    $classDoc = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Documentation de {$name}</title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; margin: 0; padding: 20px; }
        h1 { color: #333; }
        pre { background-color: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Documentation de {$name}</h1>
    <a href="index.html">Retour à l'index</a>
    
    <h2>Code source</h2>
    <pre><code>{$source}</code></pre>
</body>
</html>
HTML;
    
    file_put_contents($docsDir . '/' . $name . '.html', $classDoc);
}

$index .= <<<HTML
    </ul>
</body>
</html>
HTML;

file_put_contents($docsDir . '/index.html', $index);

echo "Documentation générée dans le répertoire {$docsDir}" . PHP_EOL; 
