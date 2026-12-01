import { useEffect, useState } from 'react'
import { Link, useLocation, useParams } from 'react-router-dom'
import { ClockIcon, MapPinIcon, UserIcon } from '@heroicons/react/24/outline'
import AssistantContextCard from '@/features/assistant/components/AssistantContextCard'
import DetailStorySection from '@/components/ui/DetailStorySection'
import EditorialPageHero from '@/components/ui/EditorialPageHero'
import PageState from '@/components/ui/PageState'
import SidebarPanel from '@/components/ui/SidebarPanel'
import { useAuth } from '@/features/auth/useAuth'
import { pageMedia } from '@/data/pageMedia'
import { getEvent, registerForEvent, unregisterFromEvent } from '@/features/events/eventService'
import useRemoteResource from '@/features/shared/useRemoteResource'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { formatDisplayDate, formatDisplayTime } from '@/lib/formatters'

export default function EventDetailPage() {
  const auth = useAuth()
  const location = useLocation()
  const { eventId } = useParams()
  const resourceParams = eventId ? {
    eventId,
    viewerKey: auth.token ? 'auth:' + auth.token : auth.status,
  } : null
  const { item: event, isLoading, error } = useRemoteResource(getEvent, resourceParams)
  const [eventState, setEventState] = useState(null)
  const [actionError, setActionError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  useEffect(() => {
    setEventState(event)
  }, [event])

  const displayedEvent = eventState ?? event

  useDocumentTitle(displayedEvent ? 'Think Tank Afrique · Méditerranée - ' + displayedEvent.title : 'Think Tank Afrique · Méditerranée - Événement')

  if (isLoading && !displayedEvent) {
    return (
      <section className="section-shell bg-white py-14 sm:py-18">
        <PageState description="Nous préparons l'événement demandé." title="Chargement de l'événement..." />
      </section>
    )
  }

  if (error || !displayedEvent) {
    return (
      <section className="section-shell bg-white py-14 sm:py-18">
        <PageState description={error ?? "L'événement demandé est introuvable."} title="Impossible de charger cet événement." tone="error" />
      </section>
    )
  }

  const eventDate = formatDisplayDate(displayedEvent.startDateTime)
  const eventTime = formatDisplayTime(displayedEvent.startDateTime)
  const availabilityLabel = displayedEvent.isFull
    ? 'Complet'
    : displayedEvent.availableSpots != null
      ? String(displayedEvent.availableSpots) + ' places disponibles'
      : 'Capacité non communiquée'

  async function handleRegistrationToggle() {
    if (!displayedEvent) {
      return
    }

    setActionError('')
    setIsSubmitting(true)

    try {
      if (displayedEvent.isRegistered) {
        await unregisterFromEvent(displayedEvent.id)
        setEventState((current) => current ? {
          ...current,
          isRegistered: false,
          canRegister: true,
          isFull: false,
          participantsCount: Math.max(0, (current.participantsCount ?? 0) - 1),
          availableSpots: current.availableSpots != null ? current.availableSpots + 1 : current.availableSpots,
        } : current)
      } else {
        const nextEvent = await registerForEvent(displayedEvent.id)
        setEventState(nextEvent)
      }
    } catch (requestError) {
      setActionError(requestError.message ?? 'Impossible de mettre à jour l’inscription pour le moment.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        eyebrow={displayedEvent.mode}
        title={displayedEvent.title}
        description={displayedEvent.description}
        actions={[{ label: 'Retour à l’agenda', to: '/events', variant: 'secondary' }]}
        media={{
          type: 'image',
          src: pageMedia.events.detail.src,
          alt: pageMedia.events.detail.alt,
          caption: 'Une page événement doit permettre de comprendre puis d’agir sans friction.',
        }}
      />

      <DetailStorySection
        introDescription="Sous le hero, la fiche doit d'abord rendre visibles le format, le moment et le sens du rendez-vous avant de descendre vers les informations pratiques."
        introEyebrow="Rendez-vous"
        introItems={[
          { label: 'Date', value: eventDate },
          { label: 'Heure', value: eventTime },
          { label: 'Format', value: displayedEvent.mode },
        ]}
        introTitle="Les repères essentiels avant de préparer ce rendez-vous."
        aside={
          <>
            <AssistantContextCard
              ctaLabel="Préparer cet événement"
              description="Demander un résumé, repérer les enjeux ou voir à qui cette rencontre peut être utile."
              seed={{ kind: 'event', resourceId: displayedEvent.id, intent: 'brief' }}
              title="Explorer ce rendez-vous avec Nora"
            />

            <SidebarPanel eyebrow="Inscription" title="Participation publique" tone="blue">
              <div className="space-y-3">
                {!auth.isAuthenticated ? (
                  <>
                    <p>Connectez-vous pour vous inscrire ou annuler votre participation à cet événement.</p>
                    <div className="flex flex-wrap gap-3">
                      <Link className="inline-flex h-11 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white" state={{ from: location.pathname }} to="/login">
                        Se connecter
                      </Link>
                      <Link className="inline-flex h-11 items-center justify-center rounded-full border border-[#c7d8e8] px-5 text-sm font-semibold text-[#16324A]" state={{ from: location.pathname }} to="/register">
                        Créer un compte
                      </Link>
                    </div>
                  </>
                ) : (
                  <>
                    <p>
                      {displayedEvent.isRegistered
                        ? 'Votre inscription est enregistrée pour ce rendez-vous.'
                        : displayedEvent.canRegister
                          ? 'Vous pouvez maintenant confirmer directement votre participation.'
                          : displayedEvent.isFull
                            ? 'L’événement est complet pour le moment.'
                            : 'L’inscription n’est pas disponible pour ce rendez-vous dans l’état actuel.'}
                    </p>
                    <button
                      className="inline-flex h-11 items-center justify-center rounded-full border border-[#16324A] bg-[#16324A] px-5 text-sm font-semibold text-white disabled:opacity-60"
                      disabled={isSubmitting || (!displayedEvent.isRegistered && !displayedEvent.canRegister)}
                      onClick={handleRegistrationToggle}
                      type="button"
                    >
                      {isSubmitting ? 'Mise à jour...' : displayedEvent.isRegistered ? 'Se désinscrire' : 'S’inscrire'}
                    </button>
                  </>
                )}
                {actionError ? <p className="rounded-[1rem] border border-[#efc9c9] bg-[#fff8f8] px-4 py-3 text-sm text-[#8b4040]">{actionError}</p> : null}
              </div>
            </SidebarPanel>

            <SidebarPanel eyebrow="Informations pratiques" title="Repères essentiels" tone="blue">
              <div className="grid gap-3">
                <div className="rounded-[1rem] bg-white/72 px-4 py-3">
                  <p className="inline-flex items-center gap-2 text-sm font-semibold text-[#16324A]"><ClockIcon className="h-4 w-4" /> {eventDate} à {eventTime}</p>
                </div>
                <div className="rounded-[1rem] bg-white/72 px-4 py-3">
                  <p className="inline-flex items-center gap-2 text-sm font-semibold text-[#16324A]"><MapPinIcon className="h-4 w-4" /> {displayedEvent.location}</p>
                </div>
                <div className="rounded-[1rem] bg-white/72 px-4 py-3">
                  <p className="inline-flex items-center gap-2 text-sm font-semibold text-[#16324A]"><UserIcon className="h-4 w-4" /> {displayedEvent.organizerName}</p>
                </div>
                <div className="rounded-[1rem] bg-white/72 px-4 py-3">
                  <p className="text-sm font-semibold text-[#16324A]">{availabilityLabel}</p>
                </div>
              </div>
            </SidebarPanel>

            {displayedEvent.meetingLink ? (
              <SidebarPanel eyebrow="Participation" title="Lien d’accès">
                <p>
                  <a className="font-semibold text-[#16324A] underline underline-offset-4" href={displayedEvent.meetingLink} rel="noreferrer" target="_blank">
                    Ouvrir le lien de l’événement
                  </a>
                </p>
              </SidebarPanel>
            ) : null}

            <SidebarPanel eyebrow="Navigation" title="Poursuivre depuis ce rendez-vous">
              <div className="space-y-3">
                <p>
                  <Link className="font-semibold text-[#16324A] underline underline-offset-4" to="/events">
                    Retour à l’agenda
                  </Link>
                </p>
                {displayedEvent.organizerId ? (
                  <p>
                    <Link className="font-semibold text-[#16324A] underline underline-offset-4" to={'/experts/' + displayedEvent.organizerId}>
                      Voir l’organisateur
                    </Link>
                  </p>
                ) : null}
              </div>
            </SidebarPanel>
          </>
        }
      >
        <div className="premium-panel overflow-hidden bg-white">
          <div className="border-b border-[#d7e2ec] bg-[linear-gradient(180deg,rgba(255,255,255,0.86),rgba(242,247,251,0.96))] px-6 py-6 sm:px-8">
            <h2 className="font-serif text-3xl text-[#16324A]">Présentation</h2>
          </div>
          <p className="px-6 py-7 text-base leading-8 text-[#4f6474] sm:px-8 sm:py-8">{displayedEvent.description}</p>
        </div>
      </DetailStorySection>
    </main>
  )
}
