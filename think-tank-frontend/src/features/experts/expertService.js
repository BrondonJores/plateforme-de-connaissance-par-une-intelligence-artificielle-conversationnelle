import { fetchJson } from '@/lib/apiClient'
import { normalizePaginatedResponse } from '@/features/shared/normalizePaginatedResponse'
import { normalizeMediaUrl } from '@/lib/media'

export function mapExpert(item) {
  return {
    id: item.id,
    fullName: item.full_name || item.username || 'Expert',
    specialization: item.specialization || 'Chercheur associé',
    bio: item.bio || 'Biographie en cours de publication.',
    avatarUrl: normalizeMediaUrl(item.profile_picture),
    username: item.username,
    joinedAt: item.created_at,
  }
}

export async function listExperts(params = {}, signal) {
  const payload = await fetchJson('/experts', {
    query: {
      page: params.page ?? 1,
      per_page: params.perPage ?? 12,
      search: params.search ?? undefined,
      specialization: params.specialization ?? undefined,
    },
    signal,
  })

  return normalizePaginatedResponse(payload, mapExpert)
}

export async function listExpertSpecializations(signal) {
  const payload = await fetchJson('/experts/filters', { signal })

  return Array.isArray(payload.specializations) ? payload.specializations : []
}

export async function getExpert(id, signal) {
  const payload = await fetchJson(`/experts/${id}`, { signal })

  return mapExpert(payload.user)
}