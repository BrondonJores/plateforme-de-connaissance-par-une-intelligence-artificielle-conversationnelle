#!/bin/bash

RED='[0;31m'
GREEN='[0;32m'
YELLOW='[1;33m'
BLUE='[1;34m'
NORMAL='[0m'

echo -e "${BLUE} Démarrage complet de l’environnement de développement Think Tank... ${NORMAL}"

# RÉSEAU DOCKER PARTAGÉ

if ! docker network inspect ai-network >/dev/null 2>&1; then
  echo -e "${YELLOW} Création du réseau Docker ai-network... ${NORMAL}"
  docker network create ai-network >/dev/null 2>&1
fi

# DÉMARRAGE DE LARAVEL (SAIL)

echo -e "${YELLOW} Lancement de Laravel (SAIL) Think Tank... ${NORMAL}"
cd think-tank-backend || exit

if [ ! -f docker/voice/models/whisper/ggml-base.bin ] || [ ! -f docker/voice/models/piper/fr_FR-upmc-medium.onnx ]; then
  echo -e "${YELLOW} Modèles vocaux absents. Lance ./docker/voice/download-models.sh avant d’activer complètement la voix.${NORMAL}"
fi

./vendor/bin/sail build laravel.test horizon haystack
./vendor/bin/sail up -d

# ATTENTE DU DÉMARRAGE DE REDIS ET POSTGRESQL

echo -e "${BLUE} Attente que Redis et PostgreSQL soient prêts... ${NORMAL}"
sleep 5

# DÉMARRAGE DU SERVEUR OCTANE

echo -e "${GREEN} Lancement du serveur Octane... ${NORMAL}"
./vendor/bin/sail artisan octane:start --watch &

# INFORMATION HORIZON / TELESCOPE

echo -e "${GREEN} Horizon est géré par Docker et accessible via http://localhost/horizon ${NORMAL}"
echo -e "${GREEN} Telescope est accessible via http://localhost/telescope ${NORMAL}"

# DÉMARRAGE DU FRONTEND REACT

echo -e "${YELLOW} Lancement du frontend React... ${NORMAL}"
cd ../think-tank-frontend || exit
docker compose up -d --build

# DÉMARRAGE D’OLLAMA

echo -e "${YELLOW} Lancement d’Ollama... ${NORMAL}"
cd ../ollama-local || exit
docker compose up -d

# RÉCAPITULATIF

echo -e "${GREEN} Tous les conteneurs et services sont lancés ${NORMAL}"
echo -e "${GREEN} Backend : http://localhost ${NORMAL}"
echo -e "${GREEN} Frontend : http://localhost:3000 ${NORMAL}"
