import { fetchJson } from '@/lib/apiClient'
import { normalizePaginatedResponse } from '@/features/shared/normalizePaginatedResponse'

const eventTypeLabels = {
  conference: 'Conférence',
  workshop: 'Atelier',
  debate: 'Débat',
  webinar: 'En ligne',
}

export function mapEvent(item) {
  const rawType = (item.event_type ?? '').toString().toLowerCase()

  return {
    id: item.id,
    title: item.title,
    summary: item.description,
    description: item.description,
    mode: eventTypeLabels[rawType] ?? 'Événement',
    type: rawType,
    location: item.location || 'Lieu à confirmer',
    startDateTime: item.start_datetime,
    endDateTime: item.end_datetime,
    availableSpots: item.available_spots,
    participantsCount: item.participants_count ?? 0,
    isFull: Boolean(item.is_full),
    isRegistered: Boolean(item.is_registered),
    canRegister: Boolean(item.can?.register),
    meetingLink: item.meeting_link,
    organizerName: item.organizer?.full_name || item.organizer?.username || 'Think Tank',
    organizerId: item.organizer?.id,
  }
}

export async function listEvents(params = {}, signal) {
  const payload = await fetchJson('/events', {
    query: {
      page: params.page ?? 1,
      per_page: params.perPage ?? 9,
      type: params.type ?? undefined,
      filter: params.filter ?? undefined,
      search: params.search ?? undefined,
    },
    signal,
  })

  return normalizePaginatedResponse(payload, mapEvent)
}

export async function getEvent(input, signal) {
  const id = typeof input === 'object' && input !== null ? input.eventId ?? input.id : input
  const payload = await fetchJson('/events/' + id, { signal })

  return mapEvent(payload.event)
}

export async function registerForEvent(id, signal) {
  const payload = await fetchJson('/events/' + id + '/register', {
    method: 'POST',
    signal,
  })

  return payload?.event ? mapEvent(payload.event) : payload
}

export async function unregisterFromEvent(id, signal) {
  return fetchJson('/events/' + id + '/unregister', {
    method: 'DELETE',
    signal,
  })
}