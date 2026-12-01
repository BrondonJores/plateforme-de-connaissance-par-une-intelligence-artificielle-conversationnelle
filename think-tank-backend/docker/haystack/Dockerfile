FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1
ENV PYTHONUNBUFFERED=1
ENV LD_LIBRARY_PATH=/opt/voice/lib

ARG TARGETARCH
ARG WHISPER_CPP_VERSION=v1.7.4
ARG PIPER_VERSION=2023.11.14-2

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends curl ca-certificates ffmpeg git cmake build-essential libespeak-ng1 espeak-ng-data \
    && ln -s /usr/lib/$(dpkg-architecture -qDEB_HOST_MULTIARCH)/espeak-ng-data /usr/share/espeak-ng-data \
    && rm -rf /var/lib/apt/lists/*

RUN set -eux; \
    case "${TARGETARCH:-amd64}" in \
      amd64) export VOICE_ARCH="x86_64"; export PIPER_ARCH="x86_64" ;; \
      arm64) export VOICE_ARCH="aarch64"; export PIPER_ARCH="aarch64" ;; \
      *) echo "Unsupported arch: ${TARGETARCH:-amd64}"; exit 1 ;; \
    esac; \
    mkdir -p /opt/voice/bin /opt/voice/lib /models/whisper /models/piper; \
    git clone --depth 1 --branch "${WHISPER_CPP_VERSION}" https://github.com/ggml-org/whisper.cpp.git /tmp/whisper.cpp; \
    cmake -S /tmp/whisper.cpp -B /tmp/whisper.cpp/build -DWHISPER_SDL2=OFF; \
    cmake --build /tmp/whisper.cpp/build --config Release -j"$(nproc)"; \
    find /tmp/whisper.cpp/build -type f -name whisper-cli -exec cp {} /opt/voice/bin/whisper-cli \; ; \
    find /tmp/whisper.cpp/build \( -type f -o -type l \) \( -name 'libwhisper.so*' -o -name 'libggml*.so*' \) -exec cp -a {} /opt/voice/lib/ \; ; \
    chmod +x /opt/voice/bin/whisper-cli; \
    curl -fsSL "https://github.com/rhasspy/piper/releases/download/${PIPER_VERSION}/piper_linux_${PIPER_ARCH}.tar.gz" -o /tmp/piper.tar.gz; \
    tar -xzf /tmp/piper.tar.gz -C /tmp; \
    find /tmp -type f -name piper -exec cp {} /opt/voice/bin/piper \; ; \
    find /tmp \( -type f -o -type l \) \( -name 'libpiper_phonemize.so*' -o -name 'libonnxruntime.so*' -o -name 'libespeak-ng.so*' \) -exec cp -a {} /opt/voice/lib/ \; ; \
    chmod +x /opt/voice/bin/piper; \
    rm -rf /tmp/piper.tar.gz /tmp/piper* /tmp/whisper.cpp

COPY requirements.txt ./requirements.txt
RUN pip install --no-cache-dir -r requirements.txt

COPY app ./app

EXPOSE 8000

CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]
