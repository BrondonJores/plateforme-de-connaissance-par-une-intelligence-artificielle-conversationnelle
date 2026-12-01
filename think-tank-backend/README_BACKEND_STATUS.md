# README_BACKEND_STATUS

## État actuel

Le backend est propre, testé et exploitable pour le front.

Points validés :
- recherche web locale via Haystack + Ollama + SearXNG
- pipeline validé en runtime : décision -> search -> fetch -> extraction -> synthèse
- sidecar Haystack modulaire et joignable depuis Laravel
- main.py réduit au transport HTTP, orchestration déplacée vers des modules dédiés
- anciens providers chat legacy retirés du runtime backend
- endpoint /health validé avec web_search.available=true
- appels réels validés avec et sans web
- nettoyage centralisé des sources avant retour UI
- UI Filament du chatbot refondue et textes français restaurés
- fonctionnalités IA hors chat réalignées sur la pile Haystack/Ollama via des services dédiés
- modals Filament réparées et re-stylisées pour les analyses, recommandations, plans de recherche, résumés forum, réponses suggérées et améliorations de texte
- analyses publication consolidées dans le modal pour éviter le bruit des anciennes entrées du même type
- jobs et observer d’analyse publication nettoyés et branchés sur la pile IA active
- ChatbotResponseJob migré sur le contrat de génération actif et couvert par test

## Validation

- docker compose build haystack : OK
- docker compose up -d haystack : OK
- GET http://haystack:8000/health depuis Laravel : OK
- appel réel /v1/chat sans web : OK
- appel réel /v1/chat avec web : OK
- suite complète artisan test : 105 tests, 514 assertions, 0 échec

## Points encore ouverts

- routeur d'intention plus robuste
- désambiguïsation d'entités plus profonde
- évaluations comparatives sur un corpus réel
- quelques usages IA historiques restent encore à consolider hors de ce périmètre, notamment certains jobs legacy liés au chat
