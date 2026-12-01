import { Link, useLocation } from 'react-router-dom'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import { pageMedia } from '@/data/pageMedia'
import AssistantWorkspace from '@/features/assistant/components/AssistantWorkspace'
import useAssistantConversation from '@/features/assistant/useAssistantConversation'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

export default function AssistantPage() {
  const location = useLocation()
  const initialSeed = location.state && typeof location.state === 'object' ? location.state.assistantSeed || null : null
  const conversation = useAssistantConversation({
    initialSeed: initialSeed,
  })

  useDocumentTitle('Think Tank Afrique · Méditerranée - Nora')

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        className="border-b-0"
        eyebrow="Nora"
        title="Un espace de recherche guidée à travers les travaux de l’institut."
        description="Nora permet d’interroger les publications, de préparer une lecture, de repérer un expert ou de dégager les thèmes d’un événement depuis une interface dédiée."
        actions={[
          { label: 'Explorer le corpus', to: '/reports', variant: 'secondary' },
          { label: 'Voir les experts', to: '/experts', variant: 'ghost' },
        ]}
        media={pageMedia.assistant.hero}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <div className="overflow-hidden border-y border-[#dce6ee] bg-white">
            <div className="grid gap-4 px-4 py-5 sm:px-6 sm:py-5 lg:grid-cols-[minmax(0,1fr)_auto_auto] lg:items-end lg:px-8">
              <div>
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#31536F]">Recherche assistée</p>
                <h2 className="mt-4 max-w-[18ch] font-serif text-[2rem] leading-[0.96] text-[#16324A] sm:text-[2.45rem]">
                  Parler au corpus comme à une salle de rédaction.
                </h2>
                <p className="mt-4 max-w-[54rem] text-[1rem] leading-8 text-[#4f6474]">
                  Pose une question libre, prépare une lecture, compare des thèmes ou repère le bon expert sans quitter le fil éditorial du site.
                </p>
              </div>

              <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white transition hover:bg-[#214A6C]" to="/reports">
                Explorer le corpus
              </Link>

              <Link className="inline-flex h-12 items-center justify-center rounded-full border border-[#16324A] bg-[#0f2437] px-5 text-sm font-semibold text-white transition hover:bg-[#16324A]" to="/events">
                Voir l’agenda
              </Link>
            </div>
          </div>

          <AssistantWorkspace
            className="rounded-none border-x-0 border-y border-[#dce6ee] bg-white shadow-none backdrop-blur-0"
            conversation={conversation}
            description="Pose une question libre ou lance une recherche à partir d’un contenu du site."
            eyebrow="Conversation"
            title="Nora éditoriale"
          />
        </div>
      </section>
    </main>
  )
}
