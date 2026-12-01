import { buildApiUrl, fetchJson } from '@/lib/apiClient'

export async function fetchVoiceCapabilities(signal) {
  return fetchJson('/assistant/voice/capabilities', { signal })
}

export async function transcribeAudioBlob(audioBlob, { language = 'fr-FR', signal } = {}) {
  const formData = new FormData()
  formData.append('audio', audioBlob, 'assistant-input.webm')
  formData.append('language', language)

  const response = await fetch(buildApiUrl('/assistant/voice/transcribe'), {
    method: 'POST',
    body: formData,
    headers: {
      Accept: 'application/json',
    },
    signal,
  })

  const payload = await response.json().catch(function () {
    return null
  })

  if (!response.ok) {
    throw new Error(payload?.message || 'La transcription vocale a échoué.')
  }

  return payload
}

export async function synthesizeVoice(text, { voice, signal } = {}) {
  const response = await fetch(buildApiUrl('/assistant/voice/synthesize'), {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      text,
      voice,
    }),
    signal,
  })

  const payload = await response.json().catch(function () {
    return null
  })

  if (!response.ok) {
    throw new Error(payload?.message || 'La synthèse vocale a échoué.')
  }

  return payload
}
