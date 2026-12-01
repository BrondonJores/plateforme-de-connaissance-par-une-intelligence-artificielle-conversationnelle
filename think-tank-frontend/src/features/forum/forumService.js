import { fetchJson } from '@/lib/apiClient'
import { normalizePaginatedResponse } from '@/features/shared/normalizePaginatedResponse'

function excerpt(text, fallback) {
  const value = typeof text === 'string' ? text.trim() : ''

  if (!value) {
    return fallback
  }

  return value.length > 180 ? value.slice(0, 177) + '...' : value
}

function mapReply(item) {
  return {
    id: item.id,
    content: item.content || '',
    excerpt: excerpt(item.content, 'Réponse sans contenu visible.'),
    authorName: item.user?.full_name || item.user?.username || 'Participant',
    createdAt: item.created_at,
    updatedAt: item.updated_at,
    canUpdate: Boolean(item.can?.update),
    canDelete: Boolean(item.can?.delete),
  }
}

function mapTopic(item) {
  return {
    id: item.id,
    title: item.title,
    description: item.description || 'Présentation indisponible.',
    excerpt: excerpt(item.description, 'Présentation indisponible.'),
    isPinned: Boolean(item.is_pinned),
    viewsCount: item.views_count ?? 0,
    repliesCount: item.replies_count ?? 0,
    creatorName: item.creator?.full_name || item.creator?.username || 'Think Tank Afrique · Méditerranée',
    categoryName: item.category?.name || 'Forum public',
    createdAt: item.created_at,
    updatedAt: item.updated_at,
    lastReply: item.last_reply ? mapReply(item.last_reply) : null,
    replies: Array.isArray(item.replies) ? item.replies.map(mapReply) : [],
    canUpdate: Boolean(item.can?.update),
    canDelete: Boolean(item.can?.delete),
    canPin: Boolean(item.can?.pin),
  }
}

export async function listForumTopics(params = {}, signal) {
  const payload = await fetchJson('/forum/topics', {
    query: {
      page: params.page ?? 1,
      per_page: params.perPage ?? 9,
      search: params.search ?? undefined,
      category: params.category ?? undefined,
    },
    signal,
  })

  return normalizePaginatedResponse(payload, mapTopic)
}

export async function getForumTopic(id, signal) {
  const payload = await fetchJson('/forum/topics/' + id, { signal })

  return mapTopic(payload.topic)
}

export async function listForumReplies(topicId, signal) {
  const payload = await fetchJson('/forum/topics/' + topicId + '/replies', { signal })

  return Array.isArray(payload.replies) ? payload.replies.map(mapReply) : []
}

export async function createForumTopic(input) {
  const payload = await fetchJson('/forum/topics', {
    method: 'POST',
    body: {
      title: input.title,
      description: input.description,
      category_id: input.categoryId || undefined,
    },
  })

  return mapTopic(payload.topic)
}

export async function createForumReply(input) {
  const payload = await fetchJson('/forum/replies', {
    method: 'POST',
    body: {
      topic_id: input.topicId,
      content: input.content,
    },
  })

  return mapReply(payload.reply)
}

export async function updateForumTopic(topicId, input) {
  const payload = await fetchJson('/forum/topics/' + topicId, {
    method: 'PUT',
    body: {
      title: input.title,
      description: input.description,
      category_id: input.categoryId || undefined,
    },
  })

  return mapTopic(payload.topic)
}

export async function deleteForumTopic(topicId) {
  await fetchJson('/forum/topics/' + topicId, {
    method: 'DELETE',
  })
}

export async function toggleForumTopicPin(topicId) {
  const payload = await fetchJson('/forum/topics/' + topicId + '/pin', {
    method: 'POST',
  })

  return mapTopic(payload.topic)
}

export async function updateForumReply(replyId, input) {
  const payload = await fetchJson('/forum/replies/' + replyId, {
    method: 'PUT',
    body: {
      content: input.content,
    },
  })

  return mapReply(payload.reply)
}

export async function deleteForumReply(replyId) {
  await fetchJson('/forum/replies/' + replyId, {
    method: 'DELETE',
  })
}
