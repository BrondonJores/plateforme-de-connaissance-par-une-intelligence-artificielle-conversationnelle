import { Room, RoomEvent } from 'livekit-client'
import { createRealtimeVoiceSession } from '@/features/assistant/realtimeVoiceAssistantService'
import { createSpeechRecognition, speakText, stopSpeaking, supportsBrowserSpeechRecognition, supportsBrowserSpeechSynthesis } from '@/features/assistant/browserVoice'
import { synthesizeVoice } from '@/features/assistant/voiceAssistantService'

function parseEventPayload(data) {
  if (typeof data !== 'string') {
    return null
  }

  try {
    return JSON.parse(data)
  } catch {
    return null
  }
}

function extractTranscript(event) {
  if (typeof event?.transcript === 'string') {
    return event.transcript
  }

  const content = Array.isArray(event?.item?.content) ? event.item.content : []
  const transcriptItem = content.find(function (entry) {
    return typeof entry?.transcript === 'string'
  })

  return typeof transcriptItem?.transcript === 'string' ? transcriptItem.transcript : ''
}

function canUseOpenAiRealtime() {
  return (
    typeof window !== 'undefined'
    && typeof window.RTCPeerConnection !== 'undefined'
    && typeof navigator !== 'undefined'
    && Boolean(navigator.mediaDevices?.getUserMedia)
  )
}

function canUseLiveKitRealtime() {
  return typeof window !== 'undefined' && supportsBrowserSpeechRecognition()
}

export function supportsRealtimeAssistantVoice(options = {}) {
  const provider = typeof options.provider === 'string' ? options.provider : ''

  if (provider === 'livekit-local' || provider === 'pipecat-local') {
    return canUseLiveKitRealtime()
  }

  return canUseOpenAiRealtime()
}

async function createOpenAiRealtimeSession(sessionPayload, callbacks) {
  const onAssistantTranscriptDelta = callbacks.onAssistantTranscriptDelta || function () {}
  const onAssistantTranscriptDone = callbacks.onAssistantTranscriptDone || function () {}
  const onError = callbacks.onError || function () {}
  const onListeningChange = callbacks.onListeningChange || function () {}
  const onClosed = callbacks.onClosed || function () {}
  const onSpeakingChange = callbacks.onSpeakingChange || function () {}
  const onStatusChange = callbacks.onStatusChange || function () {}
  const onUserTranscript = callbacks.onUserTranscript || function () {}

  const ephemeralKey = sessionPayload?.client_secret?.value
  if (!ephemeralKey) {
    throw new Error('La clé éphémère Realtime est absente.')
  }

  const peerConnection = new RTCPeerConnection()
  const localStream = await navigator.mediaDevices.getUserMedia({
    audio: {
      autoGainControl: true,
      channelCount: 1,
      echoCancellation: true,
      noiseSuppression: true,
    },
  })
  const remoteStream = new MediaStream()
  const remoteAudio = new Audio()
  remoteAudio.autoplay = true
  remoteAudio.playsInline = true
  remoteAudio.srcObject = remoteStream

  let assistantTranscript = ''
  let closed = false

  function closeResources() {
    if (closed) {
      return
    }

    closed = true
    onListeningChange(false)
    onSpeakingChange(false)

    peerConnection.getSenders().forEach(function (sender) {
      sender.track?.stop()
    })
    peerConnection.getReceivers().forEach(function (receiver) {
      receiver.track?.stop()
    })
    localStream.getTracks().forEach(function (track) {
      track.stop()
    })
    remoteStream.getTracks().forEach(function (track) {
      track.stop()
    })
    remoteAudio.pause()
    remoteAudio.srcObject = null
    peerConnection.close()
    onStatusChange('Mode vocal en direct arrêté.')
    onClosed()
  }

  peerConnection.ontrack = function (event) {
    event.streams.forEach(function (stream) {
      stream.getAudioTracks().forEach(function (track) {
        remoteStream.addTrack(track)
      })
    })
    void remoteAudio.play().catch(function () {})
  }

  peerConnection.onconnectionstatechange = function () {
    const state = peerConnection.connectionState

    if (state === 'connected') {
      onStatusChange('Conversation vocale en direct active.')
      return
    }

    if (state === 'failed' || state === 'disconnected' || state === 'closed') {
      closeResources()
    }
  }

  localStream.getTracks().forEach(function (track) {
    peerConnection.addTrack(track, localStream)
  })

  const dataChannel = peerConnection.createDataChannel('oai-events')
  dataChannel.onopen = function () {
    onStatusChange('Conversation vocale en direct active.')
  }
  dataChannel.onmessage = function (messageEvent) {
    const event = parseEventPayload(messageEvent.data)
    if (!event || typeof event.type !== 'string') {
      return
    }

    if (event.type === 'input_audio_buffer.speech_started') {
      onListeningChange(true)
      onSpeakingChange(false)
      onStatusChange('Je t’écoute…')
      return
    }

    if (event.type === 'input_audio_buffer.speech_stopped') {
      onListeningChange(false)
      onStatusChange('Je prépare ma réponse…')
      return
    }

    if (event.type === 'conversation.item.input_audio_transcription.completed') {
      const transcript = extractTranscript(event).trim()
      if (transcript !== '') {
        onUserTranscript(transcript)
      }
      return
    }

    if (event.type === 'response.audio_transcript.delta') {
      assistantTranscript += typeof event.delta === 'string' ? event.delta : ''
      onSpeakingChange(true)
      onAssistantTranscriptDelta(assistantTranscript)
      return
    }

    if (event.type === 'response.audio_transcript.done') {
      const finalTranscript = typeof event.transcript === 'string' && event.transcript.trim() !== ''
        ? event.transcript
        : assistantTranscript
      onSpeakingChange(false)
      onAssistantTranscriptDone(finalTranscript)
      assistantTranscript = ''
      onStatusChange('Conversation vocale en direct active.')
      return
    }

    if (event.type === 'error') {
      const message = event.error?.message || 'La session vocale temps réel a échoué.'
      onError(new Error(message))
    }
  }

  const offer = await peerConnection.createOffer()
  await peerConnection.setLocalDescription(offer)

  const response = await fetch('https://api.openai.com/v1/realtime/calls', {
    method: 'POST',
    headers: {
      Authorization: `Bearer ${ephemeralKey}`,
      'Content-Type': 'application/sdp',
    },
    body: offer.sdp,
  })

  if (!response.ok) {
    closeResources()
    let message = 'La connexion WebRTC temps réel a échoué.'

    try {
      const payload = await response.json()
      message = payload?.error?.message || payload?.message || message
    } catch {
      const text = await response.text().catch(function () {
        return ''
      })
      if (text.trim() !== '') {
        message = text
      }
    }

    throw new Error(message)
  }

  const answerSdp = await response.text()
  await peerConnection.setRemoteDescription({
    type: 'answer',
    sdp: answerSdp,
  })

  return {
    interrupt() {
      if (dataChannel.readyState === 'open') {
        dataChannel.send(JSON.stringify({ type: 'response.cancel' }))
      }
      onSpeakingChange(false)
    },
    stop() {
      closeResources()
    },
  }
}

async function createLiveKitLocalRealtimeSession(sessionPayload, callbacks) {
  const ASSISTANT_READY_TIMEOUT_MS = 6000
  const BARGE_IN_MIN_CONFIDENCE = 0.35
  const BARGE_IN_MIN_LENGTH = 4
  const BARGE_IN_COOLDOWN_MS = 900
  const STREAMING_SPEECH_MIN_BUFFER = 80
  const onAssistantTranscriptDelta = callbacks.onAssistantTranscriptDelta || function () {}
  const onAssistantTranscriptDone = callbacks.onAssistantTranscriptDone || function () {}
  const onError = callbacks.onError || function () {}
  const onListeningChange = callbacks.onListeningChange || function () {}
  const onClosed = callbacks.onClosed || function () {}
  const onSpeakingChange = callbacks.onSpeakingChange || function () {}
  const onStatusChange = callbacks.onStatusChange || function () {}
  const onUserTranscript = callbacks.onUserTranscript || function () {}
  const assistantContext = callbacks.assistantContext && typeof callbacks.assistantContext === 'object' ? callbacks.assistantContext : null
  const seedMessage = typeof callbacks.seedMessage === 'string' ? callbacks.seedMessage.trim() : ''
  const preferredVoice = typeof callbacks.preferredVoice === 'string' ? callbacks.preferredVoice.trim() : ''
  const preferBackendTts = callbacks.preferBackendTts === true

  if (!canUseLiveKitRealtime()) {
    throw new Error('La conversation live locale nécessite la reconnaissance vocale du navigateur.')
  }

  const wsUrl = typeof sessionPayload?.ws_url === 'string' ? sessionPayload.ws_url : ''
  const token = typeof sessionPayload?.token === 'string' ? sessionPayload.token : ''
  const assistantIdentity = typeof sessionPayload?.agent_identity === 'string' && sessionPayload.agent_identity.trim() !== ''
    ? sessionPayload.agent_identity.trim()
    : 'nora-live'

  if (!wsUrl || !token) {
    throw new Error('La session LiveKit locale est incomplète.')
  }

  const room = new Room()
  const recognition = createSpeechRecognition(
    {
      onStart() {
        onListeningChange(true)
      },
      onResult(payload) {
        const transcript = typeof payload?.transcript === 'string' ? payload.transcript.trim() : ''
        const confidence = Number(payload?.confidence || 0)

        if (!transcript) {
          return
        }

        if (
          isAssistantPlaybackActive
          && Date.now() - lastInterruptAt > BARGE_IN_COOLDOWN_MS
          && !shouldIgnoreBargeInTranscript(transcript, confidence)
        ) {
          void interruptAssistant(payload.isFinal ? 'user_barge_in_final' : 'user_barge_in_partial')
        }

        if (!payload.isFinal) {
          onStatusChange('Je t’écoute…')
          return
        }

        void processTranscript(transcript)
      },
      onError(code) {
        if (closed) {
          return
        }

        const message = code === 'not-allowed'
          ? 'L’accès au micro a été refusé.'
          : 'La capture vocale temps réel a échoué.'
        onError(new Error(message))
      },
      onEnd() {
        onListeningChange(false)

        if (!closed && !manualRecognitionStop && !isProcessing && !isAssistantPlaybackActive) {
          startRecognition()
        }
      },
    },
    {
      continuous: false,
      interimResults: true,
      language: 'fr-FR',
    },
  )

  if (!recognition) {
    throw new Error('La reconnaissance vocale du navigateur n’est pas disponible ici.')
  }

  let closed = false
  let manualRecognitionStop = false
  let currentAudio = null
  let isProcessing = false
  let isAssistantPlaybackActive = false
  let currentAssistantTranscript = ''
  let lastInterruptAt = 0
  let speechBuffer = ''
  let speechQueue = []
  let speechQueueActive = false
  let speechGeneration = 0
  let audioQueue = []
  let audioQueueActive = false
  let assistantReady = false
  let assistantReadyResolver = null
  const assistantReadyPromise = new Promise(function (resolve) {
    assistantReadyResolver = resolve
  })

  function markAssistantReady() {
    if (assistantReady) {
      return
    }

    assistantReady = true
    assistantReadyResolver?.()
    assistantReadyResolver = null
  }

  async function waitForAssistantReady() {
    if (assistantReady) {
      return
    }

    await Promise.race([
      assistantReadyPromise,
      new Promise(function (resolve) {
        window.setTimeout(resolve, ASSISTANT_READY_TIMEOUT_MS)
      }),
    ])
  }

  async function publishEvent(topic, payload) {
    if (room.state !== 'connected') {
      return
    }

    try {
      const data = new TextEncoder().encode(JSON.stringify(payload))
      await room.localParticipant.publishData(data, { reliable: true, topic })
    } catch {}
  }

  function takeSpeakableSegments(buffer, forceFlush = false) {
    const source = String(buffer || '')
    const segments = []
    let remaining = source
    const boundaryPattern = /(.+?[.!?;:])(\s+|$)/u

    while (true) {
      const match = remaining.match(boundaryPattern)
      if (!match) {
        break
      }

      const segment = match[1]?.trim()
      if (segment) {
        segments.push(segment)
      }
      remaining = remaining.slice(match[0].length)
    }

    if (forceFlush) {
      const trailing = remaining.trim()
      if (trailing) {
        segments.push(trailing)
        remaining = ''
      }
    } else if (remaining.trim().length >= STREAMING_SPEECH_MIN_BUFFER) {
      const splitIndex = remaining.lastIndexOf(' ')
      if (splitIndex > 20) {
        const segment = remaining.slice(0, splitIndex).trim()
        if (segment) {
          segments.push(segment)
        }
        remaining = remaining.slice(splitIndex + 1)
      }
    }

    return {
      remaining,
      segments,
    }
  }

  function normalizeSpokenTranscript(value) {
    return String(value || '')
      .trim()
      .toLowerCase()
      .replace(/[!?.,;:()[\]"]/g, ' ')
      .replace(/\s+/g, ' ')
  }

  function shouldIgnoreBargeInTranscript(transcript, confidence) {
    const normalized = normalizeSpokenTranscript(transcript)

    if (normalized.length < BARGE_IN_MIN_LENGTH) {
      return true
    }

    if (confidence > 0 && confidence < BARGE_IN_MIN_CONFIDENCE) {
      return true
    }

    return [
      'euh',
      'heu',
      'hum',
      'hmm',
      'mm',
      'ah',
      'oh',
      'oui',
      'non',
      'ok',
      'stop',
    ].includes(normalized)
  }

  async function interruptAssistant(reason) {
    lastInterruptAt = Date.now()
    isProcessing = false
    currentAssistantTranscript = ''
    await publishEvent('assistant.interrupt', {
      reason,
    })
    stopPlayback()
  }

  function stopPlayback() {
    speechGeneration += 1
    speechBuffer = ''
    speechQueue = []
    speechQueueActive = false
    audioQueue = []
    audioQueueActive = false

    if (currentAudio) {
      currentAudio.pause()
      currentAudio = null
    }

    isAssistantPlaybackActive = false
    stopSpeaking()
    onSpeakingChange(false)
  }

  function pumpSpeechQueue() {
    if (!supportsBrowserSpeechSynthesis() || speechQueueActive || speechQueue.length === 0 || closed) {
      return
    }

    const segment = speechQueue.shift()
    if (!segment) {
      return
    }

    const generation = speechGeneration
    const utterance = new window.SpeechSynthesisUtterance(segment)
    utterance.lang = 'fr-FR'
    utterance.rate = 1
    utterance.pitch = 1

    speechQueueActive = true
    isAssistantPlaybackActive = true

    utterance.onstart = function () {
      if (generation !== speechGeneration) {
        return
      }

      stopRecognition()
      onSpeakingChange(true)
    }

    utterance.onend = function () {
      if (generation !== speechGeneration) {
        return
      }

      speechQueueActive = false

      if (speechQueue.length > 0) {
        pumpSpeechQueue()
        return
      }

      isAssistantPlaybackActive = false
      onSpeakingChange(false)
      if (!closed && !isProcessing) {
        startRecognition()
      }
    }

    utterance.onerror = function () {
      if (generation !== speechGeneration) {
        return
      }

      speechQueueActive = false
      isAssistantPlaybackActive = false
      onSpeakingChange(false)
      if (!closed && !isProcessing) {
        startRecognition()
      }
    }

    window.speechSynthesis.speak(utterance)
  }

  function queueSpeechSegments(segments) {
    if (!supportsBrowserSpeechSynthesis() || preferBackendTts) {
      return
    }

    const normalized = segments
      .map(function (segment) {
        return String(segment || '').trim()
      })
      .filter(Boolean)

    if (normalized.length === 0) {
      return
    }

    speechQueue = speechQueue.concat(normalized)
    pumpSpeechQueue()
  }

  async function pumpAudioQueue() {
    if (!preferBackendTts || audioQueueActive || audioQueue.length === 0 || closed) {
      return
    }

    const segment = audioQueue.shift()
    if (!segment) {
      return
    }

    audioQueueActive = true

    try {
      const payload = await synthesizeVoice(segment, {
        voice: preferredVoice || undefined,
      })

      if (!payload?.audio_base64) {
        throw new Error('Aucun audio n’a été généré.')
      }

      currentAudio = new Audio(`data:${payload.content_type || 'audio/wav'};base64,${payload.audio_base64}`)
      currentAudio.onplay = function () {
        isAssistantPlaybackActive = true
        stopRecognition()
        onSpeakingChange(true)
      }
      currentAudio.onended = function () {
        currentAudio = null
        audioQueueActive = false

        if (audioQueue.length > 0) {
          void pumpAudioQueue()
          return
        }

        isAssistantPlaybackActive = false
        onSpeakingChange(false)
        if (!closed && !isProcessing) {
          startRecognition()
        }
      }
      currentAudio.onerror = function () {
        currentAudio = null
        audioQueueActive = false
        isAssistantPlaybackActive = false
        onSpeakingChange(false)
        if (!closed && !isProcessing) {
          startRecognition()
        }
      }
      await currentAudio.play()
    } catch {
      audioQueueActive = false
      if (supportsBrowserSpeechSynthesis()) {
        queueSpeechSegments([segment])
      }
    }
  }

  function queueAudioSegments(segments) {
    const normalized = segments
      .map(function (segment) {
        return String(segment || '').trim()
      })
      .filter(Boolean)

    if (normalized.length === 0) {
      return
    }

    audioQueue = audioQueue.concat(normalized)
    void pumpAudioQueue()
  }

  async function playAssistantReply(text) {
    if (supportsBrowserSpeechSynthesis() && !preferBackendTts) {
      const extracted = takeSpeakableSegments(text, true)
      queueSpeechSegments(extracted.segments)
      return
    }

    stopPlayback()

    if (preferBackendTts) {
      try {
        const payload = await synthesizeVoice(text, {
          voice: preferredVoice || undefined,
        })

        if (payload?.audio_base64) {
          currentAudio = new Audio(`data:${payload.content_type || 'audio/wav'};base64,${payload.audio_base64}`)
          currentAudio.onplay = function () {
            isAssistantPlaybackActive = true
            stopRecognition()
            onSpeakingChange(true)
          }
          currentAudio.onended = function () {
            isAssistantPlaybackActive = false
            onSpeakingChange(false)
            currentAudio = null
            if (!closed && !isProcessing) {
              startRecognition()
            }
          }
          currentAudio.onerror = function () {
            isAssistantPlaybackActive = false
            onSpeakingChange(false)
            currentAudio = null
            if (!closed && !isProcessing) {
              startRecognition()
            }
          }
          await currentAudio.play()
          return
        }
      } catch {}
    }

    const started = speakText(text, {
      onStart() {
        isAssistantPlaybackActive = true
        stopRecognition()
        onSpeakingChange(true)
      },
      onEnd() {
        isAssistantPlaybackActive = false
        onSpeakingChange(false)
        if (!closed && !isProcessing) {
          startRecognition()
        }
      },
      onError() {
        isAssistantPlaybackActive = false
        onSpeakingChange(false)
      },
    })

    if (!started && !closed && !isProcessing) {
      startRecognition()
    }
  }

  function stopRecognition() {
    manualRecognitionStop = true
    try {
      recognition.stop()
    } catch {}
  }

  function startRecognition() {
    if (closed || isProcessing) {
      return
    }

    manualRecognitionStop = false
    onStatusChange('Je t’écoute…')

    try {
      recognition.start()
    } catch {}
  }

  async function processTranscript(transcript) {
    if (closed || isProcessing) {
      return
    }

    isProcessing = true
    currentAssistantTranscript = ''
    manualRecognitionStop = true
    onListeningChange(false)
    onStatusChange('Je prépare ma réponse…')
    stopPlayback()
    onUserTranscript(transcript)
    await publishEvent('assistant.user_transcript', {
      transcript,
    })
  }

  room.on(RoomEvent.DataReceived, function (payload, participant, _kind, topic) {
    if (closed || !topic) {
      return
    }

    if (participant?.identity === room.localParticipant.identity) {
      return
    }

    const data = parseEventPayload(new TextDecoder().decode(payload))
    if (!data) {
      return
    }

    if (participant?.identity === assistantIdentity) {
      markAssistantReady()
    }

    if (topic === 'assistant.reply.delta') {
      const delta = typeof data.delta === 'string' ? data.delta : ''
      currentAssistantTranscript = typeof data.transcript === 'string'
        ? data.transcript
        : currentAssistantTranscript + delta
      if (supportsBrowserSpeechSynthesis() && !preferBackendTts) {
        speechBuffer += delta
        const extracted = takeSpeakableSegments(speechBuffer, false)
        speechBuffer = extracted.remaining
        queueSpeechSegments(extracted.segments)
      }
      onSpeakingChange(true)
      onStatusChange('Nora te répond…')
      onAssistantTranscriptDelta(currentAssistantTranscript)
      return
    }

    if (topic === 'assistant.reply.segment') {
      const segment = typeof data.segment === 'string' ? data.segment.trim() : ''
      if (segment && preferBackendTts) {
        queueAudioSegments([segment])
      }
      return
    }

    if (topic === 'assistant.reply.done') {
      const answer = typeof data.transcript === 'string'
        ? data.transcript.trim()
        : currentAssistantTranscript.trim()
      if (supportsBrowserSpeechSynthesis() && !preferBackendTts) {
        const extracted = takeSpeakableSegments(speechBuffer, true)
        speechBuffer = extracted.remaining
        queueSpeechSegments(extracted.segments)
      }
      currentAssistantTranscript = ''
      isProcessing = false
      onAssistantTranscriptDone(answer)
      if (answer) {
        if (!supportsBrowserSpeechSynthesis()) {
          void playAssistantReply(answer)
        }
      } else if (!closed) {
        startRecognition()
      }
      return
    }

    if (topic === 'assistant.status') {
      const message = typeof data.message === 'string' ? data.message.trim() : ''
      if (message) {
        onStatusChange(message)
      }
      return
    }

    if (topic === 'assistant.error') {
      isProcessing = false
      currentAssistantTranscript = ''
      onSpeakingChange(false)
      onError(new Error(typeof data.message === 'string' && data.message.trim() !== '' ? data.message : 'La session vocale temps réel a échoué.'))
      if (!closed) {
        startRecognition()
      }
    }
  })

  room.on(RoomEvent.ParticipantConnected, function (participant) {
    if (participant?.identity === assistantIdentity) {
      markAssistantReady()
    }
  })

  await room.connect(wsUrl, token, {
    autoSubscribe: true,
  })

  room.remoteParticipants.forEach(function (participant) {
    if (participant?.identity === assistantIdentity) {
      markAssistantReady()
    }
  })

  room.on('disconnected', function () {
    if (closed) {
      return
    }

    closed = true
    stopRecognition()
    stopPlayback()
    onStatusChange('Mode vocal en direct arrêté.')
    onClosed()
  })

  onStatusChange('Conversation vocale LiveKit active.')

  void waitForAssistantReady().then(function () {
    if (closed) {
      return
    }

    if (seedMessage) {
      void processTranscript(seedMessage)
      return
    }

    startRecognition()
  })

  return {
    interrupt() {
      void interruptAssistant('user_interrupt').finally(function () {
        if (!closed) {
          startRecognition()
        }
      })
    },
    stop() {
      if (closed) {
        return
      }

      closed = true
      void interruptAssistant('session_stop')
      stopRecognition()
      stopPlayback()
      room.disconnect()
      onListeningChange(false)
      onSpeakingChange(false)
      onStatusChange('Mode vocal en direct arrêté.')
      onClosed()
    },
  }
}

export async function createRealtimeAssistantVoiceSession(options = {}) {
  const onStatusChange = options.onStatusChange || function () {}
  const assistantContext = options.assistantContext || null
  const seedMessage = options.seedMessage || ''
  const searchWeb = options.searchWeb === true
  const searchMaxResults = Number.isInteger(options.searchMaxResults) ? options.searchMaxResults : 5

  onStatusChange('Connexion vocale en direct…')

  const sessionPayload = await createRealtimeVoiceSession({
    assistantContext,
    seedMessage,
    searchWeb,
    searchMaxResults,
    signal: options.signal,
  })

  const provider = typeof sessionPayload?.provider === 'string' ? sessionPayload.provider : 'openai'
  const webSearchAvailable = sessionPayload?.web_search_available !== false

  if (searchWeb && provider === 'openai' && !webSearchAvailable) {
    throw new Error('Le mode vocal realtime OpenAI ne prend pas en charge la recherche web vérifiée. Utilise le mode realtime local ou le chat standard.')
  }

  if (provider === 'livekit-local' || provider === 'pipecat-local') {
    return createLiveKitLocalRealtimeSession(sessionPayload, {
      ...options,
      assistantContext,
      seedMessage,
    })
  }

  return createOpenAiRealtimeSession(sessionPayload, options)
}
