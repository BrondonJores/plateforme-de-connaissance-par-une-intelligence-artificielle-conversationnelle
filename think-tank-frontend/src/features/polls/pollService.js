import { fetchJson } from '@/lib/apiClient'
import { normalizePaginatedResponse } from '@/features/shared/normalizePaginatedResponse'

function mapPollOption(item) {
  return {
    id: item.id,
    label: item.option_text || 'Option',
    votesCount: item.votes_count ?? 0,
    percentage: Number(item.percentage ?? 0),
  }
}

function mapPoll(item) {
  return {
    id: item.id,
    title: item.title,
    description: item.description || 'Description indisponible.',
    startDate: item.start_date,
    endDate: item.end_date,
    isActive: Boolean(item.is_active),
    totalVotes: item.total_votes ?? 0,
    creatorName: item.creator?.full_name || item.creator?.username || 'Think Tank Afrique · Méditerranée',
    hasVoted: Boolean(item.has_voted),
    canVote: Boolean(item.can?.vote),
    createdAt: item.created_at,
    options: Array.isArray(item.options) ? item.options.map(mapPollOption) : [],
  }
}

export async function listPolls(params = {}, signal) {
  const payload = await fetchJson('/polls', {
    query: {
      page: params.page ?? 1,
      per_page: params.perPage ?? 7,
      filter: params.filter === 'active' ? 'active' : undefined,
    },
    signal,
  })

  return normalizePaginatedResponse(payload, mapPoll)
}

export async function getPoll(id, signal) {
  const payload = await fetchJson('/polls/' + id, { signal })

  return mapPoll(payload.poll)
}

export async function voteInPoll(pollId, optionId, signal) {
  const payload = await fetchJson(`/polls/${pollId}/vote`, {
    method: 'POST',
    body: { option_id: optionId },
    signal,
  })

  return mapPoll(payload.poll)
}
