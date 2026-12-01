import { buildApiUrl } from '@/lib/apiClient'

export async function createRealtimeVoiceSession({
  assistantContext = null,
  seedMessage = '',
  searchWeb = false,
  searchMaxResults = 5,
  signal,
} = {}) {
  const response = await fetch(buildApiUrl('/assistant/voice/realtime/session'), {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      assistant_context: assistantContext,
      seed_message: seedMessage,
      search_web: searchWeb,
      search_max_results: searchMaxResults,
    }),
    signal,
  })

  const payload = await response.json().catch(function () {
    return null
  })

  if (!response.ok) {
    throw new Error(payload?.message || 'La session vocale temps réel a échoué.')
  }

  return payload
}
