import { mapEvent } from '@/features/events/eventService'
import { mapExpert } from '@/features/experts/expertService'
import { mapPublicationSummary } from '@/features/publications/publicationService'
import { fetchJson } from '@/lib/apiClient'

function normalizeSection(section, mapItem) {
  return {
    items: Array.isArray(section?.data) ? section.data.map(mapItem) : [],
    total: section?.meta?.total ?? 0,
  }
}

export async function searchEverything(query, signal) {
  const normalizedQuery = (query ?? '').toString().trim()

  if (normalizedQuery === '') {
    return {
      query: '',
      publications: [],
      publicationsTotal: 0,
      experts: [],
      expertsTotal: 0,
      events: [],
      eventsTotal: 0,
      total: 0,
    }
  }

  const payload = await fetchJson('/search/global', {
    query: {
      q: normalizedQuery,
      publications_per_page: 6,
      experts_per_page: 6,
      events_per_page: 6,
    },
    signal,
  })

  const publications = normalizeSection(payload.publications, mapPublicationSummary)
  const experts = normalizeSection(payload.experts, mapExpert)
  const events = normalizeSection(payload.events, mapEvent)

  return {
    query: payload.query ?? normalizedQuery,
    publications: publications.items,
    publicationsTotal: publications.total,
    experts: experts.items,
    expertsTotal: experts.total,
    events: events.items,
    eventsTotal: events.total,
    total: payload.total ?? publications.total + experts.total + events.total,
  }
}