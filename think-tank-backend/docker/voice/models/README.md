Place ici les modèles voix montés dans le conteneur `haystack`.

Préparation rapide :

```bash
cd think-tank-backend
./docker/voice/download-models.sh
```

Chemins attendus par défaut :

- `docker/voice/models/whisper/ggml-base.bin`
- `docker/voice/models/piper/fr_FR-upmc-medium.onnx`
- `docker/voice/models/piper/fr_FR-siwis-medium.onnx`

Tu peux surcharger ces chemins avec :

- `VOICE_STT_MODEL`
- `VOICE_TTS_MODEL`
- `VOICE_TTS_MODELS`
