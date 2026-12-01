#!/bin/bash

RED='[0;31m'
GREEN='[0;32m'
YELLOW='[1;33m'
BLUE='[1;34m'
NORMAL='[0m'

echo -e "${BLUE} Arrêt complet de l’environnement de développement Think Tank... ${NORMAL}"

# ARRÊT DE LARAVEL (SAIL)

echo -e "${RED} Arrêt de Laravel (SAIL) Think Tank... ${NORMAL}"
cd think-tank-backend || exit
./vendor/bin/sail down

# ARRÊT DU FRONTEND REACT

echo -e "${RED} Arrêt du frontend React... ${NORMAL}"
cd ../think-tank-frontend || exit
docker compose down

# ARRÊT D’OLLAMA

echo -e "${RED} Arrêt d’Ollama... ${NORMAL}"
cd ../ollama-local || exit
docker compose down

# RÉCAPITULATIF

echo -e "${GREEN} Tous les conteneurs et services sont arrêtés ${NORMAL}"
