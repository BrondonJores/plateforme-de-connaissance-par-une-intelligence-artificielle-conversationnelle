import { CalendarDaysIcon, ClockIcon, MapPinIcon } from '@heroicons/react/24/outline'
import { Link } from 'react-router-dom'
import Button from '@/components/ui/Button'
import { pageMedia } from '@/data/pageMedia'
import { formatDisplayDate, formatDisplayTime } from '@/lib/formatters'

const modeClasses = {
  'En ligne': 'bg-[#E5F3F5] text-[#0F5D68] ring-[#BEE2E5]',
  'Hybride': 'bg-[#EEF2F8] text-[#31536F] ring-[#C8D7E6]',
  'Présentiel': 'bg-[#EAF2FB] text-[#1D4B73] ring-[#C9DAEC]',
}

const eventVisuals = pageMedia.home.events

function EventMeta({ item }) {
  return (
    <div className="mt-3 flex flex-wrap gap-x-3 gap-y-1.5 text-[0.72rem] text-white/74">
      <p className="inline-flex items-center gap-2">
        <ClockIcon className="h-4 w-4" />
        {formatDisplayTime(item.startDateTime ?? item.date, item.time ?? 'Heure à confirmer')}
      </p>
      <p className="inline-flex items-center gap-2">
        <MapPinIcon className="h-4 w-4" />
        {item.location}
      </p>
    </div>
  )
}

function EventCard({ item, visual, compact = false }) {
  const badgeClasses = modeClasses[item.mode] || modeClasses['Présentiel']
  const eventTarget = item.id ? `/events/${item.id}` : '/events'

  return (
    <article className="group relative h-full overflow-hidden bg-[#dce8f1]">
      <img alt={item.title} className="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-[1.02]" src={visual} />
      <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(6,16,28,0.08)_0%,rgba(6,16,28,0.3)_42%,rgba(6,16,28,0.84)_100%)]" />
      <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(7,18,30,0.44)_0%,rgba(7,18,30,0.16)_50%,rgba(7,18,30,0.06)_100%)]" />

      <div className="relative z-10 flex h-full flex-col justify-between p-3 text-white sm:p-4 lg:p-4">
        <div className="flex items-start justify-between gap-4">
          <div className={'inline-flex items-center rounded-full px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.18em] ring-1 backdrop-blur-md ' + badgeClasses}>
            {item.mode}
          </div>
          <div className="rounded-full border border-white/14 bg-[rgba(255,255,255,0.1)] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/82 backdrop-blur-md">
            {formatDisplayDate(item.startDateTime ?? item.date)}
          </div>
        </div>

        <div className={compact ? 'w-[min(19rem,calc(100%-1rem))] max-w-[19rem] rounded-[1.1rem] border border-white/12 bg-[rgba(7,18,30,0.4)] p-3 shadow-[0_14px_28px_rgba(4,10,18,0.16)] backdrop-blur-xl' : 'w-[min(20rem,calc(100%-1rem))] max-w-[20rem] rounded-[1.15rem] border border-white/12 bg-[rgba(7,18,30,0.42)] p-3 shadow-[0_14px_30px_rgba(4,10,18,0.16)] backdrop-blur-xl sm:p-4'}>
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/66">Rendez-vous</p>
          <h3 className={compact ? 'mt-3 w-full text-pretty font-serif text-[0.98rem] leading-[1.08] text-white sm:text-[1.12rem]' : 'mt-3 w-full text-pretty font-serif text-[1.02rem] leading-[1.08] text-white sm:text-[1.18rem]'}>
            <Link className="transition hover:text-white/76" to={eventTarget}>
              {item.title}
            </Link>
          </h3>
          <p className={compact ? 'mt-2.5 w-full text-[0.76rem] leading-[1.4] text-white/76 text-pretty line-clamp-2' : 'mt-3 w-full text-[0.78rem] leading-[1.4] text-white/78 text-pretty line-clamp-2'}>{item.summary}</p>
          <EventMeta item={item} />
          <p className="mt-3 inline-flex items-center gap-1.5 text-[0.8rem] font-semibold text-white">
            <CalendarDaysIcon className="h-5 w-5" />
            <Link className="transition hover:text-white/76" to={eventTarget}>
              Voir le rendez-vous
            </Link>
          </p>
        </div>
      </div>
    </article>
  )
}

export default function EventsSection({ items }) {
  if (!items?.length) {
    return null
  }

  const visibleItems = items.slice(0, 3)
  const leadEvent = visibleItems[0]
  const remainingEvents = visibleItems.slice(1)

  return (
    <>
      <section className="section-shell home-section-auto soft-reveal border-b border-[#d7e2ec] py-0">
        <div className="premium-panel premium-panel-soft grid h-full overflow-hidden rounded-none border-0 p-0 lg:grid-cols-[0.38fr_0.62fr]">
          <div className="flex h-full flex-col justify-between bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-6 py-6 text-white sm:px-8 sm:py-8 lg:px-10 lg:py-10">
            <div>
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">Événements</p>
              <h2 className="mt-4 max-w-[11ch] font-serif text-[2rem] leading-[0.98] text-white sm:text-[2.4rem]">
                Des rencontres pour mettre les idées à l’épreuve du débat.
              </h2>
              <p className="mt-5 max-w-sm text-sm leading-7 text-[#d7e7f3] sm:text-[0.98rem]">
                Tables rondes, briefings et conversations publiques pour relier les analyses, les experts et les questions du moment.
              </p>
            </div>

            <div className="rounded-[1.6rem] border border-white/12 bg-[rgba(244,248,251,0.1)] p-5 text-white shadow-[0_22px_50px_rgba(4,10,18,0.2)] backdrop-blur-xl sm:p-6">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">Agenda vivant</p>
              <p className="mt-4 text-base leading-8 text-white/86">
                L’agenda donne un rythme au travail de l’institut : il prolonge les publications, ouvre la discussion et donne un lieu aux désaccords utiles.
              </p>
              <div className="mt-6">
                <Button to="/events" variant="secondary">
                  Voir l’agenda complet
                </Button>
              </div>
            </div>
          </div>

          <div className="relative h-full overflow-hidden bg-[#dce8f1]">
            <EventCard item={leadEvent} visual={eventVisuals[0] ?? eventVisuals[eventVisuals.length - 1]} />
          </div>
        </div>
      </section>

      <section className="section-shell home-section-auto soft-reveal border-b border-[#d7e2ec] py-0">
        <div className="premium-panel premium-panel-soft h-full overflow-hidden rounded-none border-0 bg-[#d7e2ec] p-0">
          {remainingEvents.length <= 0 ? (
            <div className="h-full">
              <EventCard item={leadEvent} visual={eventVisuals[0] ?? eventVisuals[eventVisuals.length - 1]} compact />
            </div>
          ) : remainingEvents.length === 1 ? (
            <div className="grid h-full md:grid-cols-2">
              <EventCard item={leadEvent} visual={eventVisuals[1] ?? eventVisuals[0]} compact />
              <EventCard item={remainingEvents[0]} visual={eventVisuals[2] ?? eventVisuals[0]} compact />
            </div>
          ) : (
            <div className="grid h-full lg:grid-cols-[1.12fr_0.88fr]">
              <EventCard item={remainingEvents[0]} visual={eventVisuals[1] ?? eventVisuals[0]} compact />
              <div className="grid h-full grid-rows-2">
                <EventCard item={remainingEvents[1]} visual={eventVisuals[2] ?? eventVisuals[0]} compact />
                <EventCard item={leadEvent} visual={eventVisuals[0] ?? eventVisuals[eventVisuals.length - 1]} compact />
              </div>
            </div>
          )}
        </div>
      </section>
    </>
  )
}
