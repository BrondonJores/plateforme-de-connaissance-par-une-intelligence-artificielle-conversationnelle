import { ArrowUpRightIcon, ClockIcon, UserIcon } from '@heroicons/react/24/outline'
import { Link } from 'react-router-dom'
import { formatDisplayDate, formatDisplayTime } from '@/lib/formatters'
import ContentMeta from '@/components/ui/ContentMeta'
import AssistantInlinePromptLink from '@/features/assistant/components/AssistantInlinePromptLink'

const toneClasses = {
  'En ligne': 'bg-[#E5F3F5] text-[#0F5D68] ring-[#BEE2E5]',
  Conférence: 'bg-[#EEF2F8] text-[#31536F] ring-[#C8D7E6]',
  Atelier: 'bg-[#EAF2FB] text-[#1D4B73] ring-[#C9DAEC]',
  Débat: 'bg-[#F4EFE8] text-[#6A4C2C] ring-[#E4D8C8]',
  Événement: 'bg-[#EEF2F8] text-[#31536F] ring-[#C8D7E6]',
}

export default function EventListItem({ event }) {
  const badgeClass = toneClasses[event.mode] ?? toneClasses.Événement

  return (
    <article className="premium-panel premium-panel-soft grid gap-6 overflow-hidden p-5 sm:p-6 md:grid-cols-[0.35fr_0.65fr]">
      <div className="rounded-[1.75rem] border border-white/65 bg-[linear-gradient(180deg,#f7fbfe_0%,#eaf2f9_100%)] p-5 shadow-[inset_0_1px_0_rgba(255,255,255,0.82)]">
        <ContentMeta date={formatDisplayDate(event.startDateTime)} format={event.mode} type="Agenda" />
        <p className="mt-4 inline-flex items-center gap-2 text-sm text-[#4f6474]">
          <ClockIcon className="h-4 w-4" />
          {formatDisplayTime(event.startDateTime)}
        </p>
        <p className="mt-2 inline-flex items-center gap-2 text-sm text-[#4f6474]">
          <UserIcon className="h-4 w-4" />
          {event.organizerName}
        </p>
        <p className={'mt-4 inline-flex rounded-full px-3 py-1 text-[0.72rem] font-semibold ring-1 ring-inset ' + badgeClass}>
          {event.mode}
        </p>
        <p className="mt-4 text-sm text-[#4f6474]">{event.location}</p>
      </div>
      <div>
        <h3 className="w-full font-serif text-[1.78rem] leading-[1.04] text-[#16324A] sm:text-[2.02rem]">
          <Link className="transition hover:text-[#2E5D86]" to={`/events/${event.id}`}>
            {event.title}
          </Link>
        </h3>
        <p className="mt-4 w-full text-[0.98rem] leading-8 text-[#4f6474]">{event.summary}</p>
        <div className="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-[#5f6b76]">
          <span>{event.isFull ? 'Complet' : `${event.availableSpots ?? '—'} places restantes`}</span>
          <span>•</span>
          <span>{event.location}</span>
        </div>
        <div className="mt-5">
          <AssistantInlinePromptLink
            label="Interroger cet événement"
            seed={{ kind: 'event', resourceId: event.id, intent: 'brief' }}
          />
        </div>
        <p className="mt-6 text-sm font-semibold text-[#16324A]">
          <Link className="inline-flex items-center gap-2 transition hover:text-[#2E5D86]" to={`/events/${event.id}`}>
            Voir l’événement
            <ArrowUpRightIcon className="h-4 w-4" />
          </Link>
        </p>
      </div>
    </article>
  )
}
