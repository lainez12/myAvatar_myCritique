#!/usr/bin/env bash
set -euo pipefail

# Paramètres
APP_DIR="/var/www/html"
UPLOAD_DIR="${1:-public/uploads}"   # Usage: script_init.bash [upload_dir]

cd "$APP_DIR" || { echo "Erreur: impossible d'accéder à $APP_DIR"; exit 1; }

echo "==> Initialisation du projet dans $APP_DIR"
echo "Upload dir: $UPLOAD_DIR"

# Composer install
if command -v composer >/dev/null 2>&1; then
  COMPOSER_BIN="composer"
elif [ -x /usr/local/bin/composer ]; then
  COMPOSER_BIN="/usr/local/bin/composer"
else
  echo "Erreur: composer introuvable. Installer composer avant d'exécuter ce script."
  exit 2
fi

echo "==> Lancement de : $COMPOSER_BIN install --no-interaction --prefer-dist --optimize-autoloader"
$COMPOSER_BIN install --no-interaction --prefer-dist --optimize-autoloader

# Vérifier la présence de la console Symfony
if [ ! -f bin/console ]; then
  echo "Erreur: bin/console introuvable. Assurez-vous d'être dans un projet Symfony."
  exit 3
fi

PHP_BIN="${PHP_BIN:-php}"

# Création de la base de données (si non existante)
echo "==> Création de la base de données (si nécessaire)"
$PHP_BIN bin/console doctrine:database:create --if-not-exists --no-interaction || {
  echo "Attention: la création de la base a échoué (mais le processus continue si la DB existe déjà)."
}

# --- NOUVEAU: générer une migration initiale si aucune migration n'existe ---
MIGRATIONS_DIR="${MIGRATIONS_DIR:-migrations}"
echo "==> Vérification des migrations dans $MIGRATIONS_DIR"
# si dossier absent ou pas de fichier php dedans, tenter de générer une migration
if [ ! -d "$MIGRATIONS_DIR" ] || [ -z "$(find "$MIGRATIONS_DIR" -maxdepth 1 -type f -name '*.php' -print -quit 2>/dev/null || true)" ]; then
  echo "Aucune migration détectée. Tentative de création via doctrine:migrations:diff"
  # allow diff to fail without arrêter le script (par ex. si aucun changement à détecter)
  set +e
  $PHP_BIN bin/console doctrine:migrations:diff --no-interaction
  DIFF_RC=$?
  set -e
  if [ $DIFF_RC -eq 0 ]; then
    echo "Si des changements de mapping existaient, une migration a été générée dans $MIGRATIONS_DIR."
  else
    echo "La génération de migration a échoué ou n'a rien produit. On continue (aucune migration créée)."
  fi
else
  echo "Des migrations existent déjà dans $MIGRATIONS_DIR, aucune génération nécessaire."
fi
# --- FIN NOUVEAU ---

# Exécuter les migrations
echo "==> Exécution des migrations Doctrine"
# --allow-no-migration pour ne pas échouer si aucune migration
$PHP_BIN bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration || {
  echo "Erreur lors de l'exécution des migrations."
  exit 4
}

# Donner les droits d'écriture au dossier d'uploads (paramétrable)
echo "==> Configuration des permissions pour $UPLOAD_DIR"
if [ ! -d "$UPLOAD_DIR" ]; then
  echo "Le dossier $UPLOAD_DIR n'existe pas, création..."
  mkdir -p "$UPLOAD_DIR"
fi

if [ "$(id -u)" -eq 0 ] 2>/dev/null; then
  # Si on est root dans le container, préférer chown vers www-data
  if id -u www-data >/dev/null 2>&1; then
    chown -R www-data:www-data "$UPLOAD_DIR" || true
    chmod -R 0775 "$UPLOAD_DIR" || true
    echo "Propriété attribuée à www-data:www-data et permissions 775 sur $UPLOAD_DIR"
  else
    chmod -R 0777 "$UPLOAD_DIR" || true
    echo "www-data introuvable : permissions 777 appliquées sur $UPLOAD_DIR"
  fi
else
  # Pas root : tenter d'ajouter les droits d'écriture via chmod
  chmod -R a+rwX "$UPLOAD_DIR" || {
    echo "Impossible de modifier les permissions (non root). Assurez-vous que l'utilisateur du serveur a les droits sur $UPLOAD_DIR"
  }
  echo "Permissions ajustées (non-root)."
fi

echo "==> Initialisation terminée."
exit 0
