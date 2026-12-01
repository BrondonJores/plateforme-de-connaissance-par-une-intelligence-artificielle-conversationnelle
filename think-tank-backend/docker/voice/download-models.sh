#!/bin/bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
MODELS_DIR="${ROOT_DIR}/models"
WHISPER_DIR="${MODELS_DIR}/whisper"
PIPER_DIR="${MODELS_DIR}/piper"

mkdir -p "${WHISPER_DIR}" "${PIPER_DIR}"

WHISPER_MODEL_URL="${WHISPER_MODEL_URL:-https://huggingface.co/ggerganov/whisper.cpp/resolve/main/ggml-base.bin}"
PIPER_MODEL_URL="${PIPER_MODEL_URL:-https://huggingface.co/rhasspy/piper-voices/resolve/main/fr/fr_FR/upmc/medium/fr_FR-upmc-medium.onnx}"
PIPER_CONFIG_URL="${PIPER_CONFIG_URL:-https://huggingface.co/rhasspy/piper-voices/resolve/main/fr/fr_FR/upmc/medium/fr_FR-upmc-medium.onnx.json}"
PIPER_ALT_MODEL_URL="${PIPER_ALT_MODEL_URL:-https://huggingface.co/rhasspy/piper-voices/resolve/main/fr/fr_FR/siwis/medium/fr_FR-siwis-medium.onnx}"
PIPER_ALT_CONFIG_URL="${PIPER_ALT_CONFIG_URL:-https://huggingface.co/rhasspy/piper-voices/resolve/main/fr/fr_FR/siwis/medium/fr_FR-siwis-medium.onnx.json}"

echo "Téléchargement du modèle Whisper dans ${WHISPER_DIR}..."
curl -fL "${WHISPER_MODEL_URL}" -o "${WHISPER_DIR}/ggml-base.bin"

echo "Téléchargement du modèle Piper dans ${PIPER_DIR}..."
curl -fL "${PIPER_MODEL_URL}" -o "${PIPER_DIR}/fr_FR-upmc-medium.onnx"

echo "Téléchargement de la config Piper dans ${PIPER_DIR}..."
curl -fL "${PIPER_CONFIG_URL}" -o "${PIPER_DIR}/fr_FR-upmc-medium.onnx.json"

echo "Téléchargement du modèle Piper alternatif dans ${PIPER_DIR}..."
curl -fL "${PIPER_ALT_MODEL_URL}" -o "${PIPER_DIR}/fr_FR-siwis-medium.onnx"

echo "Téléchargement de la config Piper alternative dans ${PIPER_DIR}..."
curl -fL "${PIPER_ALT_CONFIG_URL}" -o "${PIPER_DIR}/fr_FR-siwis-medium.onnx.json"

echo "Modèles vocaux prêts."
