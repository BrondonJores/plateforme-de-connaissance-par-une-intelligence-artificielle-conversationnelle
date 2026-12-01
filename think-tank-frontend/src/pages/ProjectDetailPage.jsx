import { Link, useParams } from 'react-router-dom'
import DetailStorySection from '@/components/ui/DetailStorySection'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import SidebarPanel from '@/components/ui/SidebarPanel'
import { pickMedia } from '@/data/pageMedia'
import { getProject } from '@/features/projects/projectService'
import useRemoteResource from '@/features/shared/useRemoteResource'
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

function MilestoneCard({ milestone }) {
  return (
    <article className="rounded-[1.4rem] border border-[#dce6ee] bg-white px-5 py-5 shadow-[0_16px_34px_rgba(15,36,55,0.05)] sm:px-6 sm:py-6">
      <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[#dce6ee] pb-4">
        <div>
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">Jalon</p>
          <p className="mt-2 text-sm font-semibold text-[#16324A]">{milestone.title}</p>
        </div>
        <div className="text-right">
          <p className="text-sm font-semibold text-[#16324A]">{milestone.statusLabel}</p>
          <p className="mt-1 text-sm text-[#5f6b76]">{milestone.dueDate ? formatDisplayDate(milestone.dueDate) : 'Échéance à confirmer'}</p>
        </div>
      </div>
      <p className="mt-5 text-[0.98rem] leading-8 text-[#4f6474]">{milestone.description || 'Aucune description publique n’est visible pour ce jalon.'}</p>
      {milestone.isOverdue ? <p className="mt-4 text-sm font-semibold text-[#8E3E2F]">Jalon à surveiller.</p> : null}
    </article>
  )
}

export default function ProjectDetailPage() {
  const { projectId } = useParams()
  const { item: project, isLoading, error } = useRemoteResource(getProject, projectId)

  useDocumentTitle(project ? 'Think Tank Afrique · Méditerranée - ' + project.title : 'Think Tank Afrique · Méditerranée - Projets')

  if (isLoading && !project) {
    return (
      <section className="section-shell py-14 sm:py-18">
        <PageState description="Nous préparons le chantier et ses jalons visibles." title="Chargement du projet..." />
      </section>
    )
  }

  if (error || !project) {
    return (
      <section className="section-shell py-14 sm:py-18">
        <PageState description={error ?? 'Le projet demandé est introuvable.'} title="Impossible de charger ce projet." tone="error" />
      </section>
    )
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        eyebrow={project.statusLabel}
        title={project.title}
        description={project.description}
        actions={[
          { label: 'Retour aux projets', to: '/projects', variant: 'secondary' },
          { label: 'Voir les publications', to: '/reports', variant: 'ghost' },
        ]}
        media={{
          type: 'image',
          src: pickMedia(projectImages, project.id),
          alt: project.title,
          caption: 'Une page projet doit montrer un cap clair, des jalons et un état d’avancement lisible.',
        }}
      />

      <DetailStorySection
        introEyebrow="Projet public"
        introTitle="Les repères essentiels avant d’entrer dans le détail du chantier."
        introDescription="La lecture doit rendre visibles d’un coup d’œil l’état d’avancement, l’horizon temporel et la manière dont les jalons se structurent autour de la coordination du projet."
        introItems={[
          { label: 'Statut', value: project.statusLabel },
          { label: 'Progression', value: project.progress + '%' },
          { label: 'Equipe', value: project.membersCount + ' membre(s)' },
        ]}
        aside={
          <>
            <SidebarPanel eyebrow="Pilotage" title="Repère de lecture">
              <div className="space-y-3 text-sm leading-7 text-[#4f6474]">
                <p><span className="font-semibold text-[#16324A]">Coordination :</span> {project.coordinatorName}</p>
                <p><span className="font-semibold text-[#16324A]">Horizon :</span> {formatProjectWindow(project)}</p>
                <p><span className="font-semibold text-[#16324A]">Jalons :</span> {project.completedMilestonesCount}/{project.milestonesCount || 0} jalons livrés</p>
                <p><span className="font-semibold text-[#16324A]">Création :</span> {formatDisplayDate(project.createdAt)}</p>
              </div>
            </SidebarPanel>

            <SidebarPanel eyebrow="Navigation" title="Poursuivre">
              <div className="space-y-3">
                <p><Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/projects">Revenir à la liste des projets</Link></p>
                <p><Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/forum">Ouvrir le forum public</Link></p>
                <p><Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/search">Revenir à la recherche</Link></p>
              </div>
            </SidebarPanel>
          </>
        }
      >
        <div className="premium-panel overflow-hidden bg-white">
          <div className="border-b border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(255,255,255,0.86),rgba(242,247,251,0.96))] px-6 py-6 sm:px-8">
            <div className="flex flex-wrap items-center gap-2">
              <span className="rounded-full border border-[#c8d8e6] bg-[#f7fbfe] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#31536F]">{project.statusLabel}</span>
              <span className="rounded-full border border-[#c8d8e6] bg-[#f7fbfe] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#31536F]">{project.progress}%</span>
              <span className="rounded-full border border-[#c8d8e6] bg-[#f7fbfe] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#31536F]">{project.membersCount} membre(s)</span>
            </div>
            <p className="mt-5 text-[1rem] leading-8 text-[#4f6474]">{project.objectives || 'Aucun objectif détaillé n’est visible publiquement pour ce projet. La page met surtout en avant la trajectoire, la coordination et les jalons déjà annoncés.'}</p>
          </div>
          <div className="px-6 py-7 sm:px-8 sm:py-8">
            <div className="grid gap-5 xl:grid-cols-2">
              {project.milestones.length ? project.milestones.map((milestone) => <MilestoneCard key={milestone.id} milestone={milestone} />) : <PageState description="Aucun jalon public n’est visible sur ce projet pour le moment." title="Pas encore de jalon public." />}
            </div>
          </div>
        </div>
      </DetailStorySection>
    </main>
  )
}
