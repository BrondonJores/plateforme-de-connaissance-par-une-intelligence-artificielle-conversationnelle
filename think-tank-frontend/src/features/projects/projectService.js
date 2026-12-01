import { fetchJson } from '@/lib/apiClient'
import { normalizePaginatedResponse } from '@/features/shared/normalizePaginatedResponse'

function excerpt(text, fallback) {
  const value = typeof text === 'string' ? text.trim() : ''
  if (!value) return fallback
  return value.length > 180 ? value.slice(0, 177) + '...' : value
}

export function getProjectStatusLabel(status) {
  switch (status) {
    case 'active': return 'En cours'
    case 'completed': return 'Termine'
    case 'paused': return 'En pause'
    default: return 'En cadrage'
  }
}

export function getMilestoneStatusLabel(status) {
  switch (status) {
    case 'completed': return 'Livre'
    case 'in_progress': return 'En cours'
    case 'delayed': return 'A surveiller'
    default: return 'A venir'
  }
}

function mapMilestone(item) {
  return {
    id: item?.id,
    title: item?.title || 'Jalon sans titre',
    description: item?.description || '',
    dueDate: item?.due_date || null,
    status: item?.status || 'pending',
    statusLabel: getMilestoneStatusLabel(item?.status || 'pending'),
    isOverdue: Boolean(item?.is_overdue),
  }
}

function mapProject(item) {
  const milestones = Array.isArray(item?.milestones) ? item.milestones.map(mapMilestone) : []
  const members = Array.isArray(item?.members) ? item.members : []

  return {
    id: item?.id,
    title: item?.title || 'Projet sans titre',
    description: item?.description || 'Présentation indisponible.',
    excerpt: excerpt(item?.description || item?.objectives, 'Présentation indisponible.'),
    objectives: item?.objectives || '',
    status: item?.status || 'planning',
    statusLabel: getProjectStatusLabel(item?.status || 'planning'),
    startDate: item?.start_date || null,
    endDate: item?.end_date || null,
    progress: Number(item?.progress ?? 0),
    coordinatorName: item?.coordinator?.full_name || item?.coordinator?.username || 'Coordination non visible',
    membersCount: item?.members_count ?? members.length,
    milestones,
    milestonesCount: milestones.length,
    completedMilestonesCount: milestones.filter((milestone) => milestone.status === 'completed').length,
    createdAt: item?.created_at || null,
  }
}

export async function listProjects(params = {}, signal) {
  const payload = await fetchJson('/projects', {
    query: {
      page: params.page ?? 1,
      per_page: params.perPage ?? 8,
      status: params.status && params.status !== 'all' ? params.status : undefined,
    },
    signal,
  })

  return normalizePaginatedResponse(payload, mapProject)
}

export async function getProject(id, signal) {
  const payload = await fetchJson('/projects/' + id, { signal })
  return mapProject(payload.project)
}
