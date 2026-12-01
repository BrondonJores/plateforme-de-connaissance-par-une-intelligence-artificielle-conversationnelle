import { fetchJson } from '@/lib/apiClient'
import { normalizePaginatedResponse } from '@/features/shared/normalizePaginatedResponse'
import { normalizeMediaUrl } from '@/lib/media'

function getFormatLabel(item) {
  return item.file_attachment ? 'Rapport PDF' : 'Article'
}

export function mapPublicationSummary(item) {
  return {
    id: item.id,
    title: item.title,
    slug: item.slug,
    summary: item.abstract || item.ai_summary || 'Résumé indisponible.',
    category: item.category?.name ?? 'Publication',
    authorName: item.author?.full_name || item.author?.username || 'Think Tank',
    authorId: item.author?.id,
    publishedAt: item.publish_date || item.created_at,
    imageUrl: normalizeMediaUrl(item.cover_image),
    attachmentUrl: normalizeMediaUrl(item.file_attachment),
    formatLabel: getFormatLabel(item),
    tags: Array.isArray(item.tags) ? item.tags.map((tag) => ({ id: tag.id, name: tag.name })) : [],
    viewsCount: item.views_count ?? 0,
    commentsCount: item.comments_count ?? 0,
  }
}

function mapPublicationDetail(item) {
  return {
    ...mapPublicationSummary(item),
    content: item.content,
    aiSummary: item.ai_summary,
    aiKeywords: Array.isArray(item.ai_keywords) ? item.ai_keywords : [],
    categorySlug: item.category?.slug,
    coAuthors: Array.isArray(item.co_authors)
      ? item.co_authors.map((author) => ({
          id: author.id,
          fullName: author.full_name || author.username,
        }))
      : [],
  }
}

function mapCategory(item) {
  return {
    id: item.id,
    name: item.name,
    slug: item.slug,
    description: item.description,
    publicationsCount: item.publications_count ?? 0,
  }
}

function mapTag(item) {
  return {
    id: item.id,
    name: item.name,
    publicationsCount: item.publications_count ?? 0,
  }
}

export async function listPublications(params = {}, signal) {
  const payload = await fetchJson('/publications', {
    query: {
      page: params.page ?? 1,
      per_page: params.perPage ?? 9,
      search: params.search ?? undefined,
      category: params.category ?? undefined,
      tag: params.tag ?? undefined,
      format: params.format ?? undefined,
      sort_by: params.sortBy ?? 'publish_date',
      sort_order: params.sortOrder ?? 'desc',
    },
    signal,
  })

  return normalizePaginatedResponse(payload, mapPublicationSummary)
}

export async function getPublication(slug, signal) {
  const payload = await fetchJson(`/publications/${slug}`, { signal })

  return mapPublicationDetail(payload.publication)
}

export async function listCategories(signal) {
  const payload = await fetchJson('/categories', { signal })

  return Array.isArray(payload.categories) ? payload.categories.map(mapCategory) : []
}

export async function listPopularTags(signal, limit = 8) {
  const payload = await fetchJson('/tags/popular', {
    query: { limit },
    signal,
  })

  return Array.isArray(payload.tags) ? payload.tags.map(mapTag) : []
}