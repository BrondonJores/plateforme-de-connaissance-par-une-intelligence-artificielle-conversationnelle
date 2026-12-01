import { fetchJson } from '@/lib/apiClient'
import { normalizeMediaUrl } from '@/lib/media'

function mapComment(item) {
  return {
    id: item.id,
    content: item.content || '',
    createdAt: item.created_at,
    repliesCount: item.replies_count ?? 0,
    authorName: item.user?.full_name || item.user?.username || 'Lecteur',
    authorAvatarUrl: normalizeMediaUrl(item.user?.profile_picture),
    replies: Array.isArray(item.replies) ? item.replies.map(mapComment) : [],
  }
}

export async function listPublicationComments(publicationId, signal) {
  if (!publicationId) {
    return []
  }

  try {
    const payload = await fetchJson('/comments/publication/' + publicationId, { signal })
    return Array.isArray(payload.comments) ? payload.comments.map(mapComment) : []
  } catch (error) {
    if (error?.status === 401 || error?.status === 403) {
      return []
    }

    throw error
  }
}

export async function createPublicationComment({ publicationId, content, parentId }, signal) {
  const payload = await fetchJson('/comments', {
    method: 'POST',
    body: {
      publication_id: publicationId,
      contenu: content,
      parent_id: parentId ?? null,
    },
    signal,
  })

  return mapComment(payload.comment)
}
