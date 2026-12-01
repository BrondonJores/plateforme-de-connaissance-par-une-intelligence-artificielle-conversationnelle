import { Link } from 'react-router-dom'
import {
  ArrowLongRightIcon,
  ChatBubbleLeftRightIcon,
  DocumentTextIcon,
  UserCircleIcon,
} from '@heroicons/react/24/outline'
import ContentMeta from '@/components/ui/ContentMeta'
import Button from '@/components/ui/Button'
import { formatDisplayDate } from '@/lib/formatters'

const leadVisual = '/images/think-tank/tangier-port.jpg'
const relatedVisuals = [
  '/images/think-tank/reports/congressional-reading-room.jpg',
  '/images/think-tank/events/panel-discussion.jpg',
  '/images/think-tank/experts/man-speaking.jpg',
]

const relatedMeta = [
  { label: 'Lecture de fond', icon: DocumentTextIcon },
  { label: 'Débat associé', icon: ChatBubbleLeftRightIcon },
  { label: 'Voix experte', icon: UserCircleIcon },
]

function buildTarget(item) {
  return item?.slug ? '/reports/' + item.slug : '/reports'
}

function RelatedCard({ item, visual, meta }) {
  if (!item) {
    return null
  }

  const Icon = meta.icon
  const target = buildTarget(item)

  return (
    <article className="grid overflow-hidden bg-white lg:grid-cols-[0.42fr_0.58fr]">
      <div className="relative min-h-[16rem] overflow-hidden bg-[#dce8f1] lg:min-h-0">
        <img alt={item.title} className="h-full w-full object-cover" src={visual} />
        <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(9,18,29,0.06)_0%,rgba(9,18,29,0.2)_100%)]" />
      </div>

      <div className="flex h-full flex-col justify-between px-6 py-5 sm:px-7 sm:py-6 lg:px-8">
        <div>
          <div className="inline-flex items-center gap-2 rounded-full border border-[#d7e2ec] bg-[#eef5fb] px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">
            <Icon className="h-4 w-4" />
            {meta.label}
          </div>
          <div className="mt-4">
            <ContentMeta date={formatDisplayDate(item.date)} format={item.format} type={item.type} />
          </div>
          <h3 className="mt-4 max-w-[22ch] font-serif text-[1.45rem] leading-[1.02] text-[#16324A] sm:text-[1.7rem]">
            <Link className="transition hover:text-[#2E5D86]" to={target}>
              {item.title}
            </Link>
          </h3>
          <p className="mt-3 text-sm leading-7 text-[#4f6474] sm:text-[0.96rem]">{item.summary}</p>
        </div>

        <div className="mt-5 border-t border-[#d7e2ec] pt-4">
          <Link className="inline-flex items-center gap-2 text-sm font-semibold text-[#16324A] transition hover:text-[#2E5D86]" to={target}>
            Ouvrir
            <ArrowLongRightIcon className="h-5 w-5" />
          </Link>
        </div>
      </div>
    </article>
  )
}

export default function FeaturedReportsSection({ items }) {
  if (!items?.length) {
    return null
  }

  const [lead, ...secondaryItems] = items
  const related = secondaryItems.slice(0, 3)
  const leadTarget = buildTarget(lead)

  return (
    <>
      <section className="section-shell home-section-auto soft-reveal border-b border-[#d7e2ec] py-0">
        <div className="premium-panel premium-panel-soft grid overflow-hidden rounded-none border-0 lg:grid-cols-[0.56fr_0.44fr]">
          <div className="relative min-h-[28rem] overflow-hidden bg-[#dce8f1] lg:min-h-[35rem]">
            <img alt={lead.title} className="h-full w-full object-cover" src={leadVisual} />
            <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(9,18,29,0.16)_0%,rgba(9,18,29,0.3)_48%,rgba(9,18,29,0.76)_100%)]" />
            <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(9,18,29,0.16)_0%,rgba(9,18,29,0.04)_56%,rgba(9,18,29,0.12)_100%)]" />

            <div className="absolute left-0 right-0 bottom-0 p-6 sm:p-8 lg:p-10">
              <div className="max-w-[28rem] rounded-[1.7rem] border border-white/20 bg-[rgba(255,250,245,0.86)] p-5 text-[#16324A] shadow-[0_26px_54px_rgba(18,43,67,0.16)] backdrop-blur-xl sm:p-6">
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">À la une</p>
                <h3 className="mt-3 max-w-[16ch] font-serif text-[1.55rem] leading-[1.02] sm:text-[1.9rem]">
                  Un sujet principal, puis des lectures pour l’élargir sans le diluer.
                </h3>
                <p className="mt-4 text-sm leading-7 text-[#4f6474] sm:text-[0.96rem]">
                  Ce bloc met en avant une publication forte, puis ouvre vers les textes, débats et voix qui prolongent réellement le sujet.
                </p>
              </div>
            </div>
          </div>

          <div className="flex h-full flex-col justify-between bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-6 py-6 text-white sm:px-8 sm:py-8 lg:px-10 lg:py-10">
            <div>
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">Publication mise en avant</p>
              <div className="mt-4">
                <ContentMeta date={formatDisplayDate(lead.date)} format={lead.format} tone="inverse" type={lead.type} />
              </div>
              <h2 className="mt-5 max-w-[12ch] font-serif text-[2rem] leading-[0.98] text-white sm:text-[2.45rem]">
                <Link className="transition hover:text-white/84" to={leadTarget}>
                  {lead.title}
                </Link>
              </h2>
              <p className="mt-5 max-w-[34rem] text-sm leading-7 text-[#d7e7f3] sm:text-[0.98rem]">
                {lead.summary}
              </p>
            </div>

            <div className="mt-8 border-t border-white/10 pt-6">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/60">Pourquoi commencer ici</p>
              <ul className="mt-4 grid gap-3 text-sm leading-7 text-white/82">
                <li className="rounded-[1rem] border border-white/10 bg-[rgba(244,248,251,0.1)] px-4 py-3">Une entrée claire pour prendre de la hauteur sur le débat du moment.</li>
                <li className="rounded-[1rem] border border-white/10 bg-[rgba(244,248,251,0.1)] px-4 py-3">Un point de départ utile avant d’ouvrir les autres analyses de l’institut.</li>
              </ul>
              <div className="mt-6 flex flex-wrap items-center gap-3">
                <Button to={leadTarget} variant="secondary">
                  Lire cette publication
                </Button>
                <Link className="inline-flex items-center gap-2 text-sm font-semibold text-white transition hover:text-white/76" to="/reports">
                  Parcourir toutes les publications
                  <ArrowLongRightIcon className="h-5 w-5" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      </section>

      {related.length ? (
        <section className="section-shell home-section-auto soft-reveal border-b border-[#d7e2ec] py-0">
          <div className="premium-panel premium-panel-soft overflow-hidden rounded-none border-0 bg-[#d7e2ec] p-0">
            <div className="grid gap-px bg-[#d7e2ec] lg:grid-cols-3">
              {related.map((item, index) => (
                <RelatedCard
                  item={item}
                  key={item.title}
                  meta={relatedMeta[index % relatedMeta.length]}
                  visual={relatedVisuals[index % relatedVisuals.length]}
                />
              ))}
            </div>
          </div>
        </section>
      ) : null}
    </>
  )
}
