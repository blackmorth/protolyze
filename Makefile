.PHONY: build up down test coverage docs shell lint

# Construit l'image Docker
build:
	docker-compose build

# Démarre le conteneur en mode interactif
up:
	docker-compose up -d app
	docker-compose exec app sh

# Arrête les conteneurs
down:
	docker-compose down

# Exécute les tests unitaires
test:
	docker-compose run --rm test

# Génère un rapport de couverture de code
coverage:
	docker-compose run --rm -e XDEBUG_MODE=coverage test ./vendor/bin/phpunit --coverage-html ./coverage

# Génère la documentation
docs:
	docker-compose run --rm docs

# Ouvre un shell dans le conteneur
shell:
	docker-compose exec app sh

# Vérifie la qualité du code (nécessite PHP_CodeSniffer)
lint:
	docker-compose run --rm app ./vendor/bin/phpcs --standard=PSR12 src tests

# Nettoie les fichiers générés
clean:
	rm -rf vendor composer.lock coverage
	docker-compose down -v 