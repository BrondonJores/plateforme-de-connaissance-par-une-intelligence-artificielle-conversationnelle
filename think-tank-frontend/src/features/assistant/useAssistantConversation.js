import { useCallback, useEffect, useRef, useState } from 'react'
import { createRealtimeAssistantVoiceSession, supportsRealtimeAssistantVoice } from '@/features/assistant/browserRealtimeVoice'
import { createAssistantRequestId, streamAssistantResponse } from '@/features/assistant/assistantService'
import { createAudioRecordingSession, supportsAudioRecording } from '@/features/assistant/browserAudioRecorder'
import { createSpeechRecognition, speakText, stopSpeaking, supportsBrowserSpeechRecognition, supportsBrowserSpeechSynthesis } from '@/features/assistant/browserVoice'
import { fetchVoiceCapabilities, synthesizeVoice, transcribeAudioBlob } from '@/features/assistant/voiceAssistantService'

function createLocalMessageId(prefix) {
  return prefix + '-' + Math.random().toString(36).slice(2, 10)
}

function buildSeedMessage(seed) {
  if (!seed || typeof seed !== 'object') {
    return ''
  }

  if (seed.kind === 'publication') {
    return 'Présente-moi cette publication.'
  }

  if (seed.kind === 'event') {
    return 'Présente-moi cet événement.'
  }

  if (seed.kind === 'expert') {
    return 'Présente-moi cet expert.'
  }

  if (seed.kind === 'publications') {
    return 'Oriente-moi dans les publications de l’institut.'
  }

  if (seed.kind === 'events') {
    return 'Oriente-moi dans l’agenda de l’institut.'
  }

  if (seed.kind === 'experts') {
    return 'Oriente-moi dans les expertises de l’institut.'
  }

  return ''
}

function normalizeSendPayload(overridePayload, inputValue) {
  if (typeof overridePayload === 'string') {
    return {
      context: null,
      message: overridePayload.trim(),
    }
  }

  if (overridePayload && typeof overridePayload === 'object') {
    return {
      context: overridePayload.context && typeof overridePayload.context === 'object' ? overridePayload.context : null,
      message: typeof overridePayload.message === 'string' ? overridePayload.message.trim() : '',
    }
  }

  return {
    context: null,
    message: inputValue.trim(),
  }
}

const STARTER_PROMPTS = [
  'Résume-moi les grands thèmes traités par l’institut.',
  'Quels sujets récents faut-il lire sur l’énergie et l’industrie ?',
  'Aide-moi à repérer un expert sur la gouvernance publique.',
  'Quels événements à venir méritent l’attention cette semaine ?',
]

export default function useAssistantConversation(options) {
  const initialSeed = options && options.initialSeed && typeof options.initialSeed === 'object' ? options.initialSeed : null
  const initialSeedMessage = buildSeedMessage(initialSeed)
  const [messages, setMessages] = useState([])
  const [inputValue, setInputValue] = useState('')
  const [status, setStatus] = useState('idle')
  const [error, setError] = useState('')
  const [searchWebEnabled, setSearchWebEnabled] = useState(false)
  const [searchMaxResults, setSearchMaxResults] = useState(5)
  const [isListening, setIsListening] = useState(false)
  const [isSpeaking, setIsSpeaking] = useState(false)
  const [voiceDraft, setVoiceDraft] = useState('')
  const [voiceError, setVoiceError] = useState('')
  const [voiceCapabilities, setVoiceCapabilities] = useState(null)
  const [realtimeStatus, setRealtimeStatus] = useState('')
  const [isRealtimeActive, setIsRealtimeActive] = useState(false)
  const [isRealtimeConnecting, setIsRealtimeConnecting] = useState(false)
  const abortControllerRef = useRef(null)
  const autoPromptKeyRef = useRef('')
  const recognitionRef = useRef(null)
  const recordingSessionRef = useRef(null)
  const audioRef = useRef(null)
  const realtimeSessionRef = useRef(null)
  const realtimeAssistantMessageIdRef = useRef(null)

  const sendMessage = useCallback(async function sendMessage(overridePayload) {
    const payload = normalizeSendPayload(overridePayload, inputValue)
    const prompt = payload.message
    const assistantContext = payload.context

    if (!prompt || status === 'streaming') {
      return
    }

    const userMessageId = createLocalMessageId('user')
    const assistantMessageId = createLocalMessageId('assistant')
    const requestId = createAssistantRequestId()
    const history = messages
      .filter(function (message) {
        return message.role === 'user' || message.role === 'assistant'
      })
      .map(function (message) {
        return {
          role: message.role,
          content: message.content,
        }
      })
      .slice(-20)

    setError('')
    setStatus('streaming')
    setMessages(function (current) {
      return current.concat([
        { id: userMessageId, role: 'user', content: prompt },
        {
          id: assistantMessageId,
          role: 'assistant',
          content: '',
          isStreaming: true,
          model: '',
          searchWebEnabled: searchWebEnabled,
          sources: [],
          usage: {},
          webSearchUsed: false,
        },
      ])
    })

    if (!overridePayload || typeof overridePayload === 'string') {
      setInputValue('')
    }

    const controller = new AbortController()
    abortControllerRef.current = controller

    try {
      const result = await streamAssistantResponse({
        context: assistantContext,
        history: history,
        message: prompt,
        onChunk: function (_chunk, fullText) {
          setMessages(function (current) {
            return current.map(function (message) {
              if (message.id !== assistantMessageId) {
                return message
              }

              return {
                ...message,
                content: fullText,
                isStreaming: true,
              }
            })
          })
        },
        requestId: requestId,
        searchMaxResults: searchMaxResults,
        searchWeb: searchWebEnabled,
        signal: controller.signal,
      })

      setMessages(function (current) {
        return current.map(function (message) {
          if (message.id !== assistantMessageId) {
            return message
          }

          return {
            ...message,
            content: result.text || 'Je n’ai pas de réponse à afficher pour le moment.',
            isStreaming: false,
            model: result.model || message.model,
            sources: Array.isArray(result.sources) ? result.sources : [],
            usage: result.usage && typeof result.usage === 'object' ? result.usage : {},
            webSearchUsed: Boolean(result.webSearchUsed),
          }
        })
      })

      if (result.text) {
        setVoiceDraft('')
      }
    } catch (streamError) {
      if (streamError && streamError.name === 'AbortError') {
        setMessages(function (current) {
          return current.filter(function (message) {
            return message.id !== assistantMessageId
          })
        })
        setStatus('idle')
        return
      }

      const fallbackMessage = streamError instanceof Error ? streamError.message : 'L’assistant est indisponible pour le moment.'
      setError(fallbackMessage)
      setMessages(function (current) {
        return current.map(function (message) {
          if (message.id !== assistantMessageId) {
            return message
          }

          return {
            ...message,
            content: 'Je n’ai pas pu répondre pour le moment. Réessaie dans quelques instants.',
            isStreaming: false,
            isError: true,
          }
        })
      })
    } finally {
      abortControllerRef.current = null
      setStatus('idle')
    }
  }, [inputValue, messages, searchMaxResults, searchWebEnabled, status])

  const startVoiceInput = useCallback(function startVoiceInput() {
    if (isListening) {
      return
    }

    setVoiceError('')

    const backendCanTranscribe = Boolean(voiceCapabilities?.speech_to_text?.available)

    if (backendCanTranscribe && supportsAudioRecording()) {
      createAudioRecordingSession({
        onStart: function () {
          setIsListening(true)
          setVoiceDraft('Enregistrement en cours…')
        },
        onError: function () {
          setIsListening(false)
          setVoiceError('La capture audio a échoué.')
        },
      })
        .then(function (session) {
          recordingSessionRef.current = session
        })
        .catch(function (recordingError) {
          setIsListening(false)
          setVoiceError(recordingError instanceof Error ? recordingError.message : 'Le micro n’est pas disponible.')
        })

      return
    }

    if (!supportsBrowserSpeechRecognition()) {
      setVoiceError('La reconnaissance vocale du navigateur n’est pas disponible ici.')
      return
    }

    recognitionRef.current = createSpeechRecognition({
      onStart: function () {
        setIsListening(true)
      },
      onResult: function (payload) {
        setVoiceDraft(payload.transcript)
        setInputValue(payload.transcript)
      },
      onError: function (code) {
        setIsListening(false)
        setVoiceError(code === 'not-allowed' ? 'L’accès au micro a été refusé.' : 'La capture vocale a échoué.')
      },
      onEnd: function () {
        setIsListening(false)
      },
    })

    recognitionRef.current?.start()
  }, [isListening, voiceCapabilities])

  const stopVoiceInput = useCallback(async function stopVoiceInput() {
    if (recordingSessionRef.current) {
      const session = recordingSessionRef.current
      recordingSessionRef.current = null
      setIsListening(false)

      try {
        const audioBlob = await session.stop()
        const result = await transcribeAudioBlob(audioBlob, {
          language: 'fr-FR',
        })

        const transcript = typeof result.transcript === 'string' ? result.transcript.trim() : ''
        setVoiceDraft(transcript)
        if (transcript) {
          setInputValue(transcript)
        }
      } catch (recordingError) {
        setVoiceError(recordingError instanceof Error ? recordingError.message : 'La transcription vocale a échoué.')
      }

      return
    }

    recognitionRef.current?.stop()
    recognitionRef.current = null
    setIsListening(false)
  }, [])

  const speakLatestAssistantMessage = useCallback(function speakLatestAssistantMessage() {
    const latestAssistantMessage = [...messages].reverse().find(function (message) {
      return message.role === 'assistant' && message.content && !message.isError
    })

    if (!latestAssistantMessage?.content) {
      return
    }

    setVoiceError('')

    if (voiceCapabilities?.text_to_speech?.available) {
      synthesizeVoice(latestAssistantMessage.content)
        .then(function (payload) {
          if (!payload?.audio_base64) {
            throw new Error('Aucun audio n’a été généré.')
          }

          stopSpeaking()
          if (audioRef.current) {
            audioRef.current.pause()
            audioRef.current = null
          }

          const audio = new Audio(`data:${payload.content_type || 'audio/wav'};base64,${payload.audio_base64}`)
          audioRef.current = audio
          audio.onplay = function () {
            setIsSpeaking(true)
          }
          audio.onended = function () {
            setIsSpeaking(false)
            audioRef.current = null
          }
          audio.onerror = function () {
            setIsSpeaking(false)
            setVoiceError('La lecture vocale backend a échoué.')
            audioRef.current = null
          }
          void audio.play()
        })
        .catch(function (synthesisError) {
          setIsSpeaking(false)
          setVoiceError(synthesisError instanceof Error ? synthesisError.message : 'La synthèse vocale a échoué.')
        })

      return
    }

    if (!supportsBrowserSpeechSynthesis()) {
      setVoiceError('La synthèse vocale du navigateur n’est pas disponible ici.')
      return
    }

    const started = speakText(latestAssistantMessage.content, {
      onStart: function () {
        setIsSpeaking(true)
      },
      onEnd: function () {
        setIsSpeaking(false)
      },
      onError: function () {
        setIsSpeaking(false)
        setVoiceError('La lecture vocale a échoué.')
      },
    })

    if (!started) {
      setVoiceError('La lecture vocale est indisponible.')
    }
  }, [messages, voiceCapabilities])

  const stopVoicePlayback = useCallback(function stopVoicePlayback() {
    if (audioRef.current) {
      audioRef.current.pause()
      audioRef.current = null
    }
    stopSpeaking()
    setIsSpeaking(false)
  }, [])

  const stopRealtimeConversation = useCallback(function stopRealtimeConversation() {
    realtimeSessionRef.current?.stop()
    realtimeSessionRef.current = null
    realtimeAssistantMessageIdRef.current = null
    setIsRealtimeActive(false)
    setIsRealtimeConnecting(false)
    setRealtimeStatus('')
    setIsListening(false)
    setIsSpeaking(false)
  }, [])

  const startRealtimeConversation = useCallback(async function startRealtimeConversation() {
    if (isRealtimeActive || isRealtimeConnecting) {
      return
    }

    stopVoicePlayback()
    recognitionRef.current?.stop()
    recognitionRef.current = null
    if (recordingSessionRef.current) {
      const session = recordingSessionRef.current
      recordingSessionRef.current = null
      void session.stop().catch(function () {})
    }

    setVoiceError('')
    setVoiceDraft('')
    setIsRealtimeConnecting(true)
    setRealtimeStatus('Connexion vocale en direct…')

    try {
      const session = await createRealtimeAssistantVoiceSession({
        assistantContext: initialSeed,
        onAssistantTranscriptDelta: function (transcript) {
          setMessages(function (current) {
            const messageId = realtimeAssistantMessageIdRef.current

            if (!messageId) {
              const newMessageId = createLocalMessageId('assistant-live')
              realtimeAssistantMessageIdRef.current = newMessageId

              return current.concat([
                {
                  id: newMessageId,
                  role: 'assistant',
                  content: transcript,
                  isStreaming: true,
                  model: voiceCapabilities?.realtime?.model || 'gpt-realtime',
                  searchWebEnabled: false,
                  sources: [],
                  usage: {},
                  webSearchUsed: false,
                },
              ])
            }

            return current.map(function (message) {
              if (message.id !== messageId) {
                return message
              }

              return {
                ...message,
                content: transcript,
                isStreaming: true,
              }
            })
          })
        },
        onAssistantTranscriptDone: function (transcript) {
          setMessages(function (current) {
            const messageId = realtimeAssistantMessageIdRef.current
            realtimeAssistantMessageIdRef.current = null

            if (!messageId) {
              return current.concat([
                {
                  id: createLocalMessageId('assistant-live'),
                  role: 'assistant',
                  content: transcript,
                  isStreaming: false,
                  model: voiceCapabilities?.realtime?.model || 'gpt-realtime',
                  searchWebEnabled: false,
                  sources: [],
                  usage: {},
                  webSearchUsed: false,
                },
              ])
            }

            return current.map(function (message) {
              if (message.id !== messageId) {
                return message
              }

              return {
                ...message,
                content: transcript,
                isStreaming: false,
              }
            })
          })
        },
        onError: function (realtimeError) {
          setVoiceError(realtimeError instanceof Error ? realtimeError.message : 'La session vocale temps réel a échoué.')
          stopRealtimeConversation()
        },
        onListeningChange: function (value) {
          setIsListening(value)
          if (value) {
            setVoiceDraft('Je t’écoute…')
          } else {
            setVoiceDraft('')
          }
        },
        onClosed: function () {
          realtimeSessionRef.current = null
          realtimeAssistantMessageIdRef.current = null
          setIsRealtimeActive(false)
          setIsRealtimeConnecting(false)
        },
        onSpeakingChange: function (value) {
          setIsSpeaking(value)
        },
        onStatusChange: function (value) {
          setRealtimeStatus(value)
        },
        onUserTranscript: function (transcript) {
          setVoiceDraft(transcript)
          setMessages(function (current) {
            return current.concat([
              {
                id: createLocalMessageId('user-live'),
                role: 'user',
                content: transcript,
              },
            ])
          })
        },
        preferBackendTts: Boolean(voiceCapabilities?.text_to_speech?.available),
        preferredVoice: voiceCapabilities?.text_to_speech?.voice || '',
        searchWeb: searchWebEnabled,
        searchMaxResults: searchMaxResults,
        seedMessage: inputValue.trim(),
      })

      realtimeSessionRef.current = session
      setIsRealtimeConnecting(false)
      setIsRealtimeActive(true)
      setRealtimeStatus('Conversation vocale en direct active.')
    } catch (realtimeError) {
      setIsRealtimeConnecting(false)
      setIsRealtimeActive(false)
      setRealtimeStatus('')
      setVoiceError(realtimeError instanceof Error ? realtimeError.message : 'La session vocale temps réel a échoué.')
    }
  }, [initialSeed, inputValue, isRealtimeActive, isRealtimeConnecting, searchMaxResults, searchWebEnabled, stopRealtimeConversation, stopVoicePlayback, voiceCapabilities])

  useEffect(function () {
    const controller = new AbortController()

    fetchVoiceCapabilities(controller.signal)
      .then(function (payload) {
        setVoiceCapabilities(payload)
      })
      .catch(function () {
        setVoiceCapabilities(null)
      })

    return function cleanupCapabilities() {
      controller.abort()
    }
  }, [])

  useEffect(function () {
    return function cleanupVoice() {
      realtimeSessionRef.current?.stop()
      recognitionRef.current?.stop()
      if (recordingSessionRef.current) {
        void recordingSessionRef.current.stop()
      }
      if (audioRef.current) {
        audioRef.current.pause()
      }
      stopSpeaking()
    }
  }, [])

  useEffect(
    function () {
      const key = initialSeed ? JSON.stringify(initialSeed) : ''

      if (!initialSeedMessage || !key || autoPromptKeyRef.current === key) {
        return
      }

      autoPromptKeyRef.current = key
      void sendMessage({
        context: initialSeed,
        message: initialSeedMessage,
      })
    },
    [initialSeed, initialSeedMessage, sendMessage],
  )

  function stopStreaming() {
    if (abortControllerRef.current) {
      abortControllerRef.current.abort()
    }
  }

  function resetConversation() {
    stopStreaming()
    stopRealtimeConversation()
    stopVoiceInput()
    stopVoicePlayback()
    setMessages([])
    setError('')
    setStatus('idle')
    setVoiceDraft('')
    setVoiceError('')
  }

  return {
    error: error,
    inputValue: inputValue,
    messages: messages,
    resetConversation: resetConversation,
    isListening: isListening,
    isRealtimeActive: isRealtimeActive,
    isRealtimeConnecting: isRealtimeConnecting,
    isSpeaking: isSpeaking,
    realtimeStatus: realtimeStatus,
    searchWebEnabled: searchWebEnabled,
    searchMaxResults: searchMaxResults,
    sendMessage: sendMessage,
    setInputValue: setInputValue,
    setSearchMaxResults: setSearchMaxResults,
    setSearchWebEnabled: setSearchWebEnabled,
    speakLatestAssistantMessage: speakLatestAssistantMessage,
    startRealtimeConversation: startRealtimeConversation,
    starterPrompts: STARTER_PROMPTS,
    startVoiceInput: startVoiceInput,
    status: status,
    stopRealtimeConversation: stopRealtimeConversation,
    stopVoiceInput: stopVoiceInput,
    stopVoicePlayback: stopVoicePlayback,
    stopStreaming: stopStreaming,
    supportsRealtimeVoice: Boolean(voiceCapabilities?.realtime?.available)
      && supportsRealtimeAssistantVoice({
        provider: voiceCapabilities?.realtime?.provider,
      }),
    supportsVoiceInput: Boolean(voiceCapabilities?.speech_to_text?.available) || supportsBrowserSpeechRecognition(),
    supportsVoiceOutput: Boolean(voiceCapabilities?.text_to_speech?.available) || supportsBrowserSpeechSynthesis(),
    voiceCapabilities: voiceCapabilities,
    voiceDraft: voiceDraft,
    voiceError: voiceError,
  }
}
