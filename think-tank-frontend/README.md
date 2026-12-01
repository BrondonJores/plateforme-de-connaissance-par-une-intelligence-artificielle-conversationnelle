# Think Tank Frontend

Frontend React + JavaScript pour la future vitrine publique du projet Think Tank.

## Stack

- React
- Vite
- Tailwind CSS
- Heroicons
- React Router

## Architecture

```text
src/
  app/              shell global et routes
  components/
    layout/         header, footer
    sections/       blocs éditoriaux de pages
    ui/             primitives réutilisables
  data/             contenu statique et configuration éditoriale
  hooks/            hooks transverses
  lib/              helpers utilitaires
  pages/            composition des routes
```

L’idée est de garder une séparation nette entre :
- la composition des pages
- les sections métier
- les primitives d’interface
- les données de contenu

## Assistant vocal

L’assistant front supporte maintenant trois modes distincts :

1. Conversation texte
- streaming HTTP classique vers `/api/v1/assistant/stream`

2. Voix batch locale
- enregistrement micro
- transcription via `/api/v1/assistant/voice/transcribe`
- lecture via `/api/v1/assistant/voice/synthesize`

3. Voix temps réel
- mode WebRTC prévu via `/api/v1/assistant/voice/realtime/session`
- le client OpenAI Realtime direct est déjà intégré
- le provider `livekit-local` est maintenant supporté côté UI pour une boucle vocale locale `écoute -> Nora -> lecture`

## Direction UI

La direction visuelle est inspirée de patterns observés sur plusieurs sites de think tanks de référence :
- Brookings : https://www.brookings.edu/
- Chatham House : https://www.chathamhouse.org/
- CSIS : https://www.csis.org/
- RAND : https://www.rand.org/
- Carnegie Endowment : https://www.carnegieendowment.org/

Ce qui a été retenu :
- une hiérarchie éditoriale forte dès la page d’accueil
- la cohabitation publications + événements + experts
- des cartes lisibles et rapides à scanner
- une ambiance plus rédaction stratégique que site institutionnel froid

## Lancer le projet

```bash
npm install
npm run dev
```

## Build

```bash
npm run build
```
