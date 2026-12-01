import { listEvents } from '@/features/events/eventService'
import { listExperts } from '@/features/experts/expertService'
import { listCategories, listPopularTags, listPublications } from '@/features/publications/publicationService'

function toFeaturedStory(publication) {
  return {
    type: publication.formatLabel,
    title: publication.title,
    summary: publication.summary,
    date: publication.publishedAt,
    format: publication.category,
    slug: publication.slug,
  }
}

function toLatestWork(publication) {
  return {
    type: publication.category,
    title: publication.title,
    summary: publication.summary,
    date: publication.publishedAt,
    format: publication.formatLabel,
    slug: publication.slug,
  }
}

function buildExpertSummary(expert) {
  const bio = (expert.bio ?? '').trim()

  if (bio.length >= 48) {
    return bio
  }

  if (expert.specialization) {
    return 'Retrouvez ses sujets de travail, ses analyses et les débats auxquels cet expert contribue sur la plateforme.'
  }

  return 'Consultez cette fiche pour retrouver les thèmes suivis, les analyses et les prises de parole liées à cet expert.'
}

function toExpertVoice(expert) {
  return {
    eyebrow: 'Parole d’expert',
    title: 'Un expert à lire, écouter et retrouver dans nos travaux.',
    summary: buildExpertSummary(expert),
    name: expert.fullName,
    role: expert.specialization || 'Expert associé',
    programme: 'Annuaire public',
    note: 'Une fiche pour retrouver un parcours, des sujets de travail et des points d’entrée vers le reste de la plateforme.',
    expertId: expert.id,
    avatarUrl: expert.avatarUrl,
  }
}

function toHeroEventCard(event) {
  return {
    type: event.mode || 'À venir',
    title: event.title,
    summary: event.summary,
    cta: 'Consulter les événements',
  }
}

function toWatchList(categories) {
  return categories.slice(0, 4).map((category) => ({
    topic: category.name,
    note: category.description || `${category.publicationsCount} publication(s) publiques déjà rattachée(s) à cet axe.`,
  }))
}

function toProgrammes(categories, tags) {
  return categories.slice(0, 4).map((category, index) => ({
    title: category.name,
    summary: category.description || 'Cet axe éditorial relie publications, veille et interventions publiques.',
    links: tags.slice(index * 3, index * 3 + 3).map((tag) => tag.name),
  }))
}

export async function getHomeFeed(signal) {
  const [publications, events, experts, categories, tags] = await Promise.all([
    listPublications({ perPage: 8, page: 1 }, signal),
    listEvents({ perPage: 3, page: 1, filter: 'upcoming' }, signal),
    listExperts({ perPage: 4, page: 1 }, signal),
    listCategories(signal),
    listPopularTags(signal, 12),
  ])

  const featuredPublication = publications.items[0] ?? null
  const latestPublications = publications.items.slice(1, 5)

  return {
    featuredStories: featuredPublication ? [toFeaturedStory(featuredPublication)] : [],
    latestWork: latestPublications.map(toLatestWork),
    events: events.items,
    expertVoice: experts.items[0] ? toExpertVoice(experts.items[0]) : null,
    featuredPublication,
    heroEventCard: events.items[0] ? toHeroEventCard(events.items[0]) : null,
    watchList: categories.length > 0 ? toWatchList(categories) : null,
    programmes: categories.length > 0 ? toProgrammes(categories, tags) : null,
    metrics: {
      publications: publications.meta.total,
      upcomingEvents: events.meta.total,
      experts: experts.meta.total,
      categories: categories.length,
    },
  }
}
