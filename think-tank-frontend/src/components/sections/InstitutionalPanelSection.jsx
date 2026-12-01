import { Link } from 'react-router-dom'
import {
  ArrowLongRightIcon,
  ChatBubbleLeftRightIcon,
  DocumentTextIcon,
  UserGroupIcon,
} from '@heroicons/react/24/outline'
import Button from '@/components/ui/Button'

const sectionVisual = '/images/think-tank/reading-room.png'

const pillarMeta = [
  {
    title: 'Publier',
    icon: DocumentTextIcon,
    accent: 'bg-[rgba(46,93,134,0.16)] text-[#dceaf5] border-white/12',
  },
  {
    title: 'Réunir',
    icon: ChatBubbleLeftRightIcon,
    accent: 'bg-[rgba(86,118,145,0.18)] text-[#dceaf5] border-white/12',
  },
  {
    title: 'Relier',
    icon: UserGroupIcon,
    accent: 'bg-[rgba(118,142,161,0.18)] text-[#dceaf5] border-white/12',
  },
]

function PillarCard({ item, meta }) {
  const Icon = meta.icon

  return (
    <article className="rounded-[1.15rem] border border-white/12 bg-[rgba(244,248,251,0.1)] p-4 shadow-[0_18px_40px_rgba(4,10,18,0.14)] backdrop-blur-xl">
      <div className="flex items-start gap-3">
        <div className={'flex h-10 w-10 items-center justify-center rounded-full border ' + meta.accent}>
          <Icon className="h-5 w-5" />
        </div>
        <div className="min-w-0 flex-1">
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/64">{meta.title}</p>
          <p className="mt-2 text-sm leading-7 text-white/82">{item}</p>
        </div>
      </div>
    </article>
  )
}

export default function InstitutionalPanelSection({ content }) {
  const pillars = content.points.slice(0, 3).map((item, index) => ({
    body: item,
    meta: pillarMeta[index % pillarMeta.length],
  }))

  return (
    <section className="section-shell home-section-auto border-b border-[#d7e2ec] py-0">
      <div className="premium-panel premium-panel-soft grid overflow-hidden rounded-none border-0 lg:grid-cols-[0.56fr_0.44fr]">
        <div className="relative min-h-[26rem] overflow-hidden bg-[#dce8f1] lg:min-h-[32rem]">
          <img alt="Salle de lecture et de travail" className="h-full w-full object-cover" src={sectionVisual} />
          <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(8,18,29,0.06)_0%,rgba(8,18,29,0.22)_45%,rgba(8,18,29,0.68)_100%)]" />
          <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(8,18,29,0.14)_0%,rgba(8,18,29,0.04)_56%,rgba(8,18,29,0.1)_100%)]" />

          <div className="absolute left-0 right-0 bottom-0 p-6 sm:p-8 lg:p-10">
            <div className="max-w-[27rem] rounded-[1.7rem] border border-white/20 bg-[rgba(255,250,245,0.86)] p-5 text-[#16324A] shadow-[0_26px_54px_rgba(18,43,67,0.16)] backdrop-blur-xl sm:p-6">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]">Repère institutionnel</p>
              <h3 className="mt-3 max-w-[17ch] font-serif text-[1.55rem] leading-[1.02] sm:text-[1.9rem]">
                Un cadre stable pour lire la région sans perdre le fil.
              </h3>
              <p className="mt-4 text-sm leading-7 text-[#4f6474] sm:text-[0.96rem]">
                Publications, experts et rendez-vous sont pensés comme un ensemble cohérent, pas comme une simple accumulation de contenus.
              </p>
            </div>
          </div>
        </div>

        <div className="flex h-full flex-col justify-between bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-6 py-6 text-white sm:px-8 sm:py-8 lg:px-10 lg:py-10">
          <div>
            <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">{content.eyebrow}</p>
            <h2 className="mt-4 max-w-[12ch] font-serif text-[2rem] leading-[0.98] text-white sm:text-[2.45rem]">
              {content.title}
            </h2>
            <p className="mt-5 max-w-[32rem] text-sm leading-7 text-[#d7e7f3] sm:text-[0.98rem]">
              {content.description}
            </p>

            <div className="mt-7 grid gap-3">
              {pillars.map(({ body, meta }) => (
                <PillarCard item={body} key={meta.title} meta={meta} />
              ))}
            </div>
          </div>

          <div className="mt-8 border-t border-white/10 pt-6">
            <p className="text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/60">Repères visibles</p>
            <div className="mt-4 grid gap-3 sm:grid-cols-3">
              {content.metrics.map((metric) => (
                <article key={metric.label} className="rounded-[1.15rem] border border-white/12 bg-[rgba(244,248,251,0.1)] px-4 py-4 shadow-[0_18px_40px_rgba(4,10,18,0.14)] backdrop-blur-xl">
                  <p className="text-[1.85rem] font-semibold tracking-tight text-white">{metric.value}</p>
                  <p className="mt-2 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/62">{metric.label}</p>
                </article>
              ))}
            </div>

            <div className="mt-6 flex flex-wrap items-center gap-3">
              <Button to="/about" variant="secondary">
                Découvrir l’institut
              </Button>
              <Link className="inline-flex items-center gap-2 text-sm font-semibold text-white transition hover:text-white/76" to="/reports">
                Voir les publications
                <ArrowLongRightIcon className="h-5 w-5" />
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}
