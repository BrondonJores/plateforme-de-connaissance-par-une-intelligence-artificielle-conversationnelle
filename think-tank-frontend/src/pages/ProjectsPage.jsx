import { useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PaginationControls from '@/components/ui/PaginationControls'
import PageState from '@/components/ui/PageState'
import { pickMedia } from '@/data/pageMedia'
import { listProjects } from '@/features/projects/projectService'
import useRemoteCollection from '@/features/shared/useRemoteCollection'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { formatDisplayDate } from '@/lib/formatters'

const projectImages = [
  '/images/think-tank/tangier-port.jpg',
  '/images/think-tank/server-room.jpg',
  '/images/think-tank/conference-hall.jpg',
  '/images/think-tank/rabat-city.jpg',
]

function formatProjectWindow(project) {
  if (project.startDate && project.endDate) {
    return formatDisplayDate(project.startDate) + ' - ' + formatDisplayDate(project.endDate)
  }

  if (project.startDate) {
    return 'Ouverture ' + formatDisplayDate(project.startDate)
  }

  if (project.endDate) {
    return 'Horizon ' + formatDisplayDate(project.endDate)
  }

  return 'Calendrier en cours de cadrage'
}

function StatusPill({ children, tone = 'light' }) {
  const classes = tone === 'dark'
    ? 'rounded-full border border-white/14 bg-white/10 px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/78'
    : 'rounded-full border border-[#c8d8e6] bg-[#f7fbfe] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#31536F]'

  return <span className={classes}>{children}</span>
}

function ProjectCard({ project }) {
  return (
    <article className="flex h-full flex-col justify-between rounded-[1.6rem] border border-[#dce6ee] bg-white p-6 shadow-[0_18px_40px_rgba(15,36,55,0.06)] sm:p-7">
      <div>
        <div className="flex flex-wrap items-center gap-2">
          <StatusPill>{project.statusLabel}</StatusPill>
          <StatusPill>{project.progress}%</StatusPill>
        </div>

        <h2 className="mt-5 max-w-[20ch] font-serif text-[1.95rem] leading-[0.98] text-[#16324A] sm:text-[2.2rem]">
          <Link className="transition hover:text-[#2E5D86]" to={'/projects/' + project.id}>
            {project.title}
          </Link>
        </h2>

        <p className="mt-4 text-[0.98rem] leading-8 text-[#4f6474]">{project.excerpt}</p>

        <dl className="mt-6 grid gap-3 sm:grid-cols-2">
          <div className="rounded-[1.2rem] bg-[#f7fafc] px-4 py-3">
            <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Coordination</dt>
            <dd className="mt-2 text-sm font-semibold leading-6 text-[#16324A]">{project.coordinatorName}</dd>
          </div>
          <div className="rounded-[1.2rem] bg-[#f7fafc] px-4 py-3">
            <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Avancement</dt>
            <dd className="mt-2 text-sm font-semibold leading-6 text-[#16324A]">{project.completedMilestonesCount}/{project.milestonesCount || 0} jalons livrés</dd>
          </div>
        </dl>
      </div>

      <div className="mt-7 flex items-center justify-between gap-4 border-t border-[#dce6ee] pt-6">
        <div>
          <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Horizon</p>
          <p className="mt-2 text-sm text-[#4f6474]">{formatProjectWindow(project)}</p>
        </div>
        <Link className="inline-flex items-center rounded-full border border-[#16324A] bg-[#16324A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#214A6C]" to={'/projects/' + project.id}>
          Voir le projet
        </Link>
      </div>
    </article>
  )
}

export default function ProjectsPage() {
  const [params, setParams] = useState({ page: 1, perPage: 7, status: 'all' })
  const { items, meta, isLoading, error } = useRemoteCollection(listProjects, params)

  useDocumentTitle('Think Tank Afrique · Méditerranée - Projets')

  const leadProject = items[0] ?? null
  const remainingProjects = items.slice(1)
  const filters = useMemo(
    () => [
      { label: 'Tous', value: 'all' },
      { label: 'En cours', value: 'active' },
      { label: 'En cadrage', value: 'planning' },
      { label: 'Terminés', value: 'completed' },
      { label: 'En pause', value: 'paused' },
    ],
    [],
  )

  function changeStatus(status) {
    setParams((current) => ({ ...current, page: 1, status }))
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        className="border-b-0"
        eyebrow="Projets"
        title="Chantiers, trajectoires et cadres de travail qui structurent l'institut."
        description="Les projets publics donnent à voir les priorités, les équipes, les jalons et l'état d'avancement des chantiers qui prolongent nos publications et nos rendez-vous."
        actions={[
          { label: 'Voir les publications', to: '/reports', variant: 'secondary' },
          { label: 'Ouvrir le forum', to: '/forum', variant: 'ghost' },
        ]}
        media={{
          type: 'image',
          src: '/images/think-tank/server-room.jpg',
          alt: 'Infrastructure de travail et coordination',
          caption: 'Une page projets doit montrer les trajectoires sans alourdir la lecture.',
        }}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="overflow-hidden border-y border-[#dce6ee] bg-white">
            <div className="flex flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
              <div>
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">État d'avancement</p>
                <div className="mt-3 flex flex-wrap gap-2">
                  {filters.map((option) => {
                    const isActive = params.status === option.value
                    return (
                      <button
                        className={isActive ? 'rounded-full bg-[#16324A] px-4 py-2 text-sm font-semibold text-white transition' : 'rounded-full border border-[#c7d8e8] bg-[#f7fafc] px-4 py-2 text-sm font-semibold text-[#31536F] transition hover:border-[#16324A] hover:bg-white hover:text-[#16324A]'}
                        key={option.value}
                        onClick={() => changeStatus(option.value)}
                        type="button"
                      >
                        {option.label}
                      </button>
                    )
                  })}
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-3 lg:justify-end">
                <Link className="inline-flex h-12 items-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white transition hover:bg-[#214A6C]" to="/search">
                  Explorer le corpus lié
                </Link>
                <Link className="inline-flex h-12 items-center rounded-full border border-[#bed0df] bg-white px-5 text-sm font-semibold text-[#16324A] transition hover:border-[#2E5D86] hover:bg-[#eef5fb]" to="/events">
                  Voir l'agenda public
                </Link>
              </div>
            </div>
          </div>

          {isLoading && items.length === 0 ? <PageState description="Nous préparons les chantiers publics et leurs jalons visibles." title="Chargement des projets..." /> : null}
          {error ? <PageState description={error} title="Impossible de charger les projets." tone="error" /> : null}
          {!isLoading && !error && items.length === 0 ? <PageState description="Aucun projet public ne correspond à ce filtre pour le moment." title="Pas de projet visible actuellement." /> : null}

          {!error && items.length > 0 ? (
            <>
              {leadProject ? (
                <article className="group relative min-h-[36rem] overflow-hidden border-y border-[#dce6ee] bg-[#10263a] text-white">
                  <img alt={leadProject.title} className="absolute inset-0 h-full w-full object-cover" src={pickMedia(projectImages, leadProject.id)} />
                  <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(11,24,38,0.28)_0%,rgba(11,24,38,0.9)_100%)]" />
                  <div className="relative flex h-full flex-col justify-end px-4 py-7 sm:px-6 sm:py-9 lg:px-8">
                    <div className="flex flex-wrap items-center gap-2">
                      <StatusPill tone="dark">{leadProject.statusLabel}</StatusPill>
                      <StatusPill tone="dark">{leadProject.progress}%</StatusPill>
                      <StatusPill tone="dark">{leadProject.membersCount} membre(s)</StatusPill>
                    </div>

                    <h1 className="mt-5 max-w-[15ch] font-serif text-[2.35rem] leading-[0.94] text-white sm:text-[3rem]">
                      <Link className="transition hover:text-white/84" to={'/projects/' + leadProject.id}>{leadProject.title}</Link>
                    </h1>

                    <p className="mt-5 max-w-[52rem] text-[1rem] leading-8 text-white/84">{leadProject.description}</p>
                    <p className="mt-4 max-w-[50rem] text-sm leading-7 text-white/70">{leadProject.objectives || 'Les objectifs publics n’ont pas encore été détaillés. La page met surtout en avant la trajectoire, la coordination et les jalons visibles.'}</p>

                    <dl className="mt-7 grid gap-3 sm:grid-cols-3">
                      <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                        <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Coordination</dt>
                        <dd className="mt-2 text-sm font-semibold leading-6 text-white">{leadProject.coordinatorName}</dd>
                      </div>
                      <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                        <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Horizon</dt>
                        <dd className="mt-2 text-sm font-semibold leading-6 text-white">{formatProjectWindow(leadProject)}</dd>
                      </div>
                      <div className="rounded-[1.3rem] border border-white/10 bg-white/8 px-4 py-4">
                        <dt className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/60">Jalons</dt>
                        <dd className="mt-2 text-sm font-semibold leading-6 text-white">{leadProject.completedMilestonesCount}/{leadProject.milestonesCount || 0} jalons livrés</dd>
                      </div>
                    </dl>

                    <div className="mt-7">
                      <Link className="inline-flex items-center rounded-full border border-white/16 bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/16" to={'/projects/' + leadProject.id}>
                        Voir le projet en détail
                      </Link>
                    </div>
                  </div>
                </article>
              ) : null}

              {remainingProjects.length ? <div className="grid gap-5 xl:grid-cols-2">{remainingProjects.map((project) => <ProjectCard key={project.id} project={project} />)}</div> : null}
              <PaginationControls meta={meta} onPageChange={(page) => setParams((current) => ({ ...current, page }))} />
            </>
          ) : null}
        </div>
      </section>
    </main>
  )
}
