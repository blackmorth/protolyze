<?php

namespace Protolyze\Visitor;

use Protolyze\Parser\AST\BodyNode;
use Protolyze\Parser\AST\HeaderNode;
use Protolyze\Parser\AST\RequestLineNode;
use Protolyze\Parser\AST\SipMessageNode;
use Protolyze\Parser\AST\StatusLineNode;

/**
 * Visiteur qui génère une représentation graphique de l'AST au format DOT (Graphviz)
 */
class DotGraphVisitor implements VisitorInterface
{
    private array $nodes = [];
    private array $edges = [];
    private int $nodeCounter = 0;

    /**
     * Visite un nœud de message SIP et construit la représentation DOT
     */
    public function visitSipMessage(SipMessageNode $node): string
    {
        // Réinitialiser les collections
        $this->nodes = [];
        $this->edges = [];
        $this->nodeCounter = 0;

        // Créer le nœud racine
        $rootId = $this->addNode(
            'SipMessage',
            [
                'type' => $node->isRequest() ? 'request' : 'response',
            ],
        );

        // Visiter la ligne de départ
        $startLineId = $node->startLine->accept($this);
        $this->addEdge($rootId, $startLineId, 'start_line');

        // Visiter les en-têtes
        foreach ($node->headers as $index => $header) {
            $headerId = $header->accept($this);
            $this->addEdge($rootId, $headerId, "header[$index]");
        }

        // Visiter le corps s'il existe
        if ($node->body !== null) {
            $bodyId = $node->body->accept($this);
            $this->addEdge($rootId, $bodyId, 'body');
        }

        // Générer le graphe DOT
        return $this->generateDotGraph();
    }

    /**
     * Visite un nœud de ligne de requête
     */
    public function visitRequestLine(RequestLineNode $node): string
    {
        return $this->addNode(
            'RequestLine',
            [
                'method' => $node->method,
                'uri' => $node->uri,
                'version' => $node->version,
            ],
        );
    }

    /**
     * Visite un nœud de ligne de statut
     */
    public function visitStatusLine(StatusLineNode $node): string
    {
        return $this->addNode(
            'StatusLine',
            [
                'version' => $node->version,
                'status_code' => $node->statusCode->value,
                'reason_phrase' => $node->reasonPhrase,
            ],
        );
    }

    /**
     * Visite un nœud d'en-tête
     */
    public function visitHeader(HeaderNode $node): string
    {
        return $this->addNode(
            'Header',
            [
                'name' => $node->name,
                'value' => $node->value,
            ],
        );
    }

    /**
     * Visite un nœud de corps
     */
    public function visitBody(BodyNode $node): string
    {
        return $this->addNode(
            'Body',
            [
                'content_type' => $node->contentType,
                'content_length' => strlen($node->content),
            ],
        );
    }

    /**
     * Ajoute un nœud au graphe et retourne son identifiant
     */
    private function addNode(string $type, array $attributes): string
    {
        $id = "node" . $this->nodeCounter++;

        $label = $type;
        if (!empty($attributes)) {
            $label .= "\\n";
            foreach ($attributes as $key => $value) {
                // Échapper les guillemets et les caractères spéciaux
                $escapedValue = str_replace('"', '\\"', (string) $value);
                $escapedValue = str_replace("\n", "\\n", $escapedValue);

                // Tronquer les valeurs trop longues
                if (strlen($escapedValue) > 30) {
                    $escapedValue = substr($escapedValue, 0, 27) . "...";
                }

                $label .= "$key: $escapedValue\\n";
            }
        }

        $this->nodes[$id] = "\"$id\" [label=\"$label\", shape=box];";
        return $id;
    }

    /**
     * Ajoute une arête au graphe
     */
    private function addEdge(string $fromId, string $toId, string $label): void
    {
        $this->edges[] = "\"$fromId\" -> \"$toId\" [label=\"$label\"];";
    }

    /**
     * Génère le graphe DOT complet
     */
    private function generateDotGraph(): string
    {
        $dot = "digraph SipMessage {\n";
        $dot .= "  rankdir=LR;\n";
        $dot .= "  node [fontname=\"Arial\", fontsize=10];\n";
        $dot .= "  edge [fontname=\"Arial\", fontsize=8];\n\n";

        // Ajouter les nœuds
        foreach ($this->nodes as $node) {
            $dot .= "  $node\n";
        }

        $dot .= "\n";

        // Ajouter les arêtes
        foreach ($this->edges as $edge) {
            $dot .= "  $edge\n";
        }

        $dot .= "}\n";

        return $dot;
    }
}
