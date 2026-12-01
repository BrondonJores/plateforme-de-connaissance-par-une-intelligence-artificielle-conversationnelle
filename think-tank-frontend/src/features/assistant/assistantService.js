import { sanitizeAssistantText } from '@/features/assistant/assistantText'

function buildStreamPath() {
  return '/api/v1/assistant/stream'
}

function buildMetadataPath(requestId) {
  return '/api/v1/assistant/stream/' + encodeURIComponent(requestId) + '/metadata'
}

export function createAssistantRequestId() {
  if (globalThis.crypto && typeof globalThis.crypto.randomUUID === 'function') {
    return globalThis.crypto.randomUUID()
  }

  return 'assistant-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10)
}

async function parseErrorResponse(response) {
  const contentType = response.headers.get('content-type') || ''

  if (contentType.includes('application/json')) {
    const payload = await response.json().catch(function () {
      return null
    })

    return payload && payload.message ? payload.message : null
  }

  const text = await response.text().catch(function () {
    return ''
  })

  return text.trim() || null
}

async function fetchAssistantMetadata(requestId, signal) {
  const response = await fetch(buildMetadataPath(requestId), {
    method: 'GET',
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
    },
    signal: signal,
  })

  if (!response.ok) {
    return null
  }

  const payload = await response.json().catch(function () {
    return null
  })

  if (!payload || typeof payload !== 'object') {
    return null
  }

  return {
    model: typeof payload.model === 'string' ? payload.model : '',
    requestId: typeof payload.request_id === 'string' ? payload.request_id : requestId,
    sources: Array.isArray(payload.sources) ? payload.sources : [],
    usage: payload.usage && typeof payload.usage === 'object' ? payload.usage : {},
    webSearchUsed: Boolean(payload.web_search_used),
  }
}

function delay(milliseconds) {
  return new Promise(function (resolve) {
    setTimeout(resolve, milliseconds)
  })
}

async function waitForAssistantMetadata(requestId, signal) {
  for (let attempt = 0; attempt < 3; attempt += 1) {
    const metadata = await fetchAssistantMetadata(requestId, signal).catch(function () {
      return null
    })

    if (metadata && (metadata.sources.length > 0 || metadata.webSearchUsed || metadata.model)) {
      return metadata
    }

    if (attempt < 2) {
      await delay(180)
    }
  }

  return {
    model: '',
    requestId: requestId,
    sources: [],
    usage: {},
    webSearchUsed: false,
  }
}

export async function streamAssistantResponse(options) {
  const message = (options.message || '').trim()
  const history = Array.isArray(options.history) ? options.history : []
  const requestId = options.requestId || createAssistantRequestId()
  const searchWeb = options.searchWeb === true
  const signal = options.signal
  const assistantContext = options.context && typeof options.context === 'object' ? options.context : null
  const onChunk = typeof options.onChunk === 'function' ? options.onChunk : function () {}
  const searchMaxResults = Number.isInteger(options.searchMaxResults)
    ? options.searchMaxResults
    : 5

  const response = await fetch(buildStreamPath(), {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      Accept: 'text/plain; charset=utf-8',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      message: message,
      history: history,
      request_id: requestId,
      search_web: searchWeb,
      search_max_results: searchMaxResults,
      assistant_context: assistantContext,
    }),
    signal: signal,
  })

  if (!response.ok) {
    const messageFromApi = await parseErrorResponse(response)
    throw new Error(messageFromApi || 'Le service assistant n’est pas disponible pour le moment.')
  }

  if (!response.body) {
    throw new Error('Le flux de réponse de l’assistant est indisponible.')
  }

  const reader = response.body.getReader()
  const decoder = new TextDecoder('utf-8')
  let text = ''

  while (true) {
    const result = await reader.read()
    if (result.done) {
      break
    }

    const chunk = decoder.decode(result.value, { stream: true })
    if (chunk) {
      text += chunk
      onChunk(chunk, sanitizeAssistantText(text))
    }
  }

  text += decoder.decode()
  const sanitizedText = sanitizeAssistantText(text)

  const metadata = await waitForAssistantMetadata(requestId, signal)

  return {
    model: metadata.model,
    requestId: requestId,
    sources: metadata.sources,
    text: sanitizedText,
    usage: metadata.usage,
    webSearchUsed: metadata.webSearchUsed,
  }
}
