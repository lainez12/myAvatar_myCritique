APP_CONTAINER=apache_my_avatar_q5
APP_DIR=/var/www/html
UPLOAD_DIR=public/uploads

DB_HOST=mysql
DB_PORT=3306
DB_NAME=my_avatar
DB_USER=userbd
DB_PASSWORD=changeme

SITE_URL=http://localhost:8888/public/
PHPMYADMIN_URL=http://localhost:8080

.PHONY: install start stop rebuild logs bash composer db migrations uploads fixtures urls

install: start composer db migrations uploads fixtures urls

start:
	docker compose up -d

composer:
	docker exec -it $(APP_CONTAINER) composer install --no-interaction --prefer-dist --optimize-autoloader

# Crée la DB propre et configure DATABASE_URL dans le conteneur
db:
	docker exec -it $(APP_CONTAINER) bash -c "\
		echo 'DATABASE_URL=\"mysql://$(DB_USER):$(DB_PASSWORD)@$(DB_HOST):$(DB_PORT)/$(DB_NAME)?serverVersion=8.0\"' > $(APP_DIR)/.env.local; \
		php $(APP_DIR)/bin/console doctrine:database:drop --if-exists --force; \
		php $(APP_DIR)/bin/console doctrine:database:create --if-not-exists; \
	"

# Applique toutes les migrations versionnées (aucune génération automatique)
migrations:
	docker exec -it $(APP_CONTAINER) bash -c "\
		php $(APP_DIR)/bin/console doctrine:migrations:migrate --no-interaction; \
	"

# Charge les fixtures à la toute fin
fixtures:
	docker exec -it $(APP_CONTAINER) bash -c "\
		php $(APP_DIR)/bin/console doctrine:fixtures:load --no-interaction; \
	"

uploads:
	docker exec -it $(APP_CONTAINER) bash -c "mkdir -p $(APP_DIR)/$(UPLOAD_DIR)"
	docker exec -it $(APP_CONTAINER) bash -c "\
		if id -u www-data >/dev/null 2>&1; then \
			chown -R www-data:www-data $(APP_DIR)/$(UPLOAD_DIR) && chmod -R 0775 $(APP_DIR)/$(UPLOAD_DIR); \
		else \
			chmod -R a+rwX $(APP_DIR)/$(UPLOAD_DIR); \
		fi \
	"

urls:
	@echo ""
	@echo "=========================================="
	@echo "✅ Installation terminée !"
	@echo "Site Symfony : $(SITE_URL)"
	@echo "phpMyAdmin  : $(PHPMYADMIN_URL)"
	@echo "=========================================="

stop:
	docker compose down

rebuild: stop
	docker compose up -d --build

logs:
	docker compose logs -f

bash:
	docker exec -it $(APP_CONTAINER) bash
