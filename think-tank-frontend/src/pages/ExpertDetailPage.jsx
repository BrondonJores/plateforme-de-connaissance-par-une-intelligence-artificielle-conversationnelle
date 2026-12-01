import { Link, useParams } from 'react-router-dom'
import AssistantContextCard from '@/features/assistant/components/AssistantContextCard'
import DetailStorySection from '@/components/ui/DetailStorySection'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import SidebarPanel from '@/components/ui/SidebarPanel'
import { getExpert } from '@/features/experts/expertService'
import useRemoteResource from '@/features/shared/useRemoteResource'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { formatDisplayDate } from '@/lib/formatters'

export default function ExpertDetailPage() {
  const { expertId } = useParams()
  const { item: expert, isLoading, error } = useRemoteResource(getExpert, expertId)

  useDocumentTitle(expert ? `Think Tank Afrique · Méditerranée - ${expert.fullName}` : 'Think Tank Afrique · Méditerranée - Expert')

  if (isLoading && !expert) {
    return (
      <section className="section-shell bg-white py-14 sm:py-18">
        <PageState description="Nous préparons le profil expert demandé." title="Chargement du profil expert..." />
      </section>
    )
  }

  if (error || !expert) {
    return (
      <section className="section-shell bg-white py-14 sm:py-18">
        <PageState description={error ?? 'Le profil expert demandé est introuvable.'} title="Impossible de charger ce profil expert." tone="error" />
      </section>
    )
  }

  const joinedAt = formatDisplayDate(expert.joinedAt)
  const biographyParagraphs = expert.bio
    .split(/\n+/)
    .map((paragraph) => paragraph.trim())
    .filter(Boolean)

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        eyebrow={expert.specialization}
        title={expert.fullName}
        description={expert.bio}
        actions={[
          { label: 'Retour à l’annuaire', to: '/experts', variant: 'secondary' },
          { label: 'Voir les publications', to: '/reports', variant: 'ghost' },
        ]}
      />

      <DetailStorySection
        introDescription="Sous le hero, la fiche rend visibles le domaine de travail, la place dans cet institut et la meilleure manière de prolonger la lecture."
        introEyebrow="Profil"
        introItems={[
          { label: 'Nom', value: expert.fullName },
          { label: 'Spécialisation', value: expert.specialization },
          { label: 'Depuis', value: joinedAt },
        ]}
        introTitle="Les repères essentiels avant de parcourir ce profil."
        aside={
          <>
            <AssistantContextCard
              ctaLabel="Interroger ce profil"
              description="Demander un portrait synthétique, repérer les thèmes de travail ou identifier les lectures à poursuivre."
              seed={{ kind: 'expert', resourceId: expert.id, intent: 'brief' }}
              title="Explorer ce profil avec Nora"
            />

            <SidebarPanel eyebrow="Profil" title="Repères essentiels" tone="blue">
              <div className="grid gap-3">
                <div className="rounded-[1rem] bg-white/72 px-4 py-3">
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Nom</p>
                  <p className="mt-2 text-sm font-semibold text-[#16324A]">{expert.fullName}</p>
                </div>
                <div className="rounded-[1rem] bg-white/72 px-4 py-3">
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Spécialisation</p>
                  <p className="mt-2 text-sm font-semibold text-[#16324A]">{expert.specialization}</p>
                </div>
                <div className="rounded-[1rem] bg-white/72 px-4 py-3">
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Membre depuis</p>
                  <p className="mt-2 text-sm font-semibold text-[#16324A]">{joinedAt}</p>
                </div>
              </div>
            </SidebarPanel>

            <SidebarPanel eyebrow="Navigation" title="Poursuivre depuis ce profil">
              <div className="space-y-3">
                <p>
                  <Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/experts">
                    Retour à l’annuaire
                  </Link>
                </p>
                <p>
                  <Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/reports">
                    Voir les publications
                  </Link>
                </p>
                <p>
                  <Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/events">
                    Consulter l’agenda
                  </Link>
                </p>
              </div>
            </SidebarPanel>
          </>
        }
      >
        <div className="grid gap-6 xl:grid-cols-[300px_minmax(0,1fr)]">
          {expert.avatarUrl ? (
            <div className="premium-panel overflow-hidden bg-white">
              <div className="aspect-[4/5] overflow-hidden bg-[#dbe5ee]">
                <img alt={expert.fullName} className="h-full w-full object-cover" src={expert.avatarUrl} />
              </div>
              <div className="space-y-4 px-6 py-6">
                <div className="rounded-[1rem] bg-[#f6f9fc] px-4 py-3">
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Domaine</p>
                  <p className="mt-2 text-sm font-semibold leading-6 text-[#16324A]">{expert.specialization}</p>
                </div>
                <div className="rounded-[1rem] bg-[#f6f9fc] px-4 py-3">
                  <p className="text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-[#2E5D86]">Repère chronologique</p>
                  <p className="mt-2 text-sm font-semibold leading-6 text-[#16324A]">Présent sur la plateforme depuis {joinedAt}.</p>
                </div>
              </div>
            </div>
          ) : null}

          <div className="premium-panel overflow-hidden bg-white">
            <div className="border-b border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(255,255,255,0.86),rgba(242,247,251,0.96))] px-6 py-6 sm:px-8">
              <p className="kicker">Biographie</p>
              <h2 className="mt-3 font-serif text-[1.7rem] leading-[1.02] text-[#16324A] sm:text-[2rem]">Une trajectoire de travail lisible.</h2>
            </div>
            <div className="space-y-5 px-6 py-7 text-base leading-8 text-[#4f6474] sm:px-8 sm:py-8">
              {(biographyParagraphs.length ? biographyParagraphs : [expert.bio]).map((paragraph, index) => (
                <p key={expert.id + "-bio-" + index}>{paragraph}</p>
              ))}
            </div>
          </div>
        </div>
      </DetailStorySection>
    </main>
  )
}
