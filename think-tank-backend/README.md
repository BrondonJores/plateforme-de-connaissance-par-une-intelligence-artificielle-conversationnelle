<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## État du projet

- Suivi backend actuel : [README_BACKEND_STATUS.md](README_BACKEND_STATUS.md)

## IA locale Ollama

La voie principale du backend IA repose maintenant sur `Gemma 2B + Ollama`, avec une couche de recherche web séparée compatible `SearXNG`.

Configuration minimale dans `.env` :
- `GEMMA_ENABLED=true`
- `GEMMA_URL=http://ollama:11434`
- `GEMMA_MODEL=gemma3:1b`
- `WEB_SEARCH_ENABLED=true`
- `SEARXNG_URL=http://localhost:8080`
- optionnel : `WEB_SEARCH_MAX_RESULTS=5`
- optionnel : `WEB_SEARCH_LANGUAGE=fr`
- optionnel : `WEB_SEARCH_CATEGORIES=general`

Points d'entrée utiles :
- `GET /api/v1/ai/capabilities`
- `POST /api/v1/ai/chat`
- `POST /ai/stream`
- payload optionnel du chat et du stream : `search_web`, `search_domains`, `search_max_results`

Important : la recherche web dépend d'un backend de recherche séparé. Ici, le repo est prêt pour `SearXNG`. Le chat API `/api/v1/ai/chat` et le streaming web `/ai/stream` partagent maintenant la même pile locale `Gemma 2B + Ollama + recherche web`.

## Voix locale

Deux piles vocales coexistent maintenant :

1. Pipeline local batch existant
- `whisper.cpp` pour la transcription
- `piper` pour la synthèse
- sidecar `haystack`
- endpoints :
  - `GET /api/v1/assistant/voice/capabilities`
  - `POST /api/v1/assistant/voice/transcribe`
  - `POST /api/v1/assistant/voice/synthesize`

2. Transport vocal temps réel local
- `LiveKit` auto-hébergé dans `docker compose`
- génération de session WebRTC locale via `POST /api/v1/assistant/voice/realtime/session`
- contrat Laravel dédié : [app/Contracts/AI/RealtimeVoiceSessionServiceContract.php](app/Contracts/AI/RealtimeVoiceSessionServiceContract.php)
- implémentations :
  - OpenAI : [app/Services/AI/OpenAIRealtimeVoiceSessionService.php](app/Services/AI/OpenAIRealtimeVoiceSessionService.php)
  - LiveKit local : [app/Services/AI/LiveKitRealtimeVoiceSessionService.php](app/Services/AI/LiveKitRealtimeVoiceSessionService.php)

Configuration locale minimale pour le transport WebRTC local :
- `VOICE_REALTIME_ENABLED=true`
- `VOICE_REALTIME_PROVIDER=livekit-local`
- `LIVEKIT_WS_URL=ws://localhost:7880`
- `LIVEKIT_API_KEY=devkey`
- `LIVEKIT_API_SECRET=secret`

Services Docker concernés :
- `livekit` : serveur WebRTC local
- `haystack` : STT/TTS local batch
- `realtime-voice` : sidecar de session OpenAI Realtime si on choisit le provider `openai`

État actuel :
- le transport WebRTC local et la génération de token sont câblés
- le frontend peut maintenant activer le provider `livekit-local`
- la conversation live locale s’appuie sur LiveKit pour la session et sur la pile vocale locale existante pour `écoute -> Nora -> lecture`

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
