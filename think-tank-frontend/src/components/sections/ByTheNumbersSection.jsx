import MetricCard from '@/components/ui/MetricCard'

const sectionVisual = '/images/think-tank/kpis/kpi-section-map.jpg'
const cardMedia = [
  '/images/think-tank/kpis/kpi-experts-audience.jpg',
  '/images/think-tank/kpis/kpi-events-auditorium.jpg',
  '/images/think-tank/kpis/kpi-formats-archives.jpg',
  '/images/think-tank/kpis/kpi-programmes-newsroom.jpg',
]

const cardEyebrows = ['Annuaire public', 'Agenda', 'Corpus', 'Structure']
const cardTones = ['ink', 'slate', 'sand', 'petrol']

export default function ByTheNumbersSection({ content }) {
  const items = content.items.map((item, index) => ({
    ...item,
    backgroundSrc: cardMedia[index] ?? cardMedia[cardMedia.length - 1],
    eyebrow: cardEyebrows[index] ?? 'Repère',
    tone: cardTones[index] ?? 'ink',
  }))

  return (
    <>
      <section className="section-shell soft-reveal border-b border-[#d7e2ec] py-0">
        <div className="premium-panel premium-panel-soft grid h-full overflow-hidden rounded-none border-0 p-0 lg:grid-cols-[0.38fr_0.62fr]">
          <div className="flex h-full flex-col justify-between bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-6 py-6 text-white sm:px-8 sm:py-8 lg:px-10 lg:py-10">
            <div>
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">{content.eyebrow}</p>
              <h2 className="mt-4 max-w-[10ch] font-serif text-[2.35rem] leading-[0.94] text-white sm:text-[2.95rem]">
                Quelques repères pour lire l’institut.
              </h2>
              <p className="mt-5 max-w-sm text-sm leading-7 text-[#d7e7f3] sm:text-[0.98rem]">{content.description}</p>
            </div>

            <div className="rounded-[1.6rem] border border-white/12 bg-[rgba(244,248,251,0.1)] p-5 text-white shadow-[0_22px_50px_rgba(4,10,18,0.2)] backdrop-blur-xl sm:p-6">
              <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">En un regard</p>
              <p className="mt-4 text-base leading-8 text-white/86">
                Des experts, des formats, des rendez-vous et des programmes qui se répondent. Ces chiffres servent de repères, pas de vitrine.
              </p>
            </div>
          </div>

          <div className="relative h-full overflow-hidden bg-[#dce8f1]">
            <img alt="Carte et espace méditerranéen" className="h-full w-full object-cover" src={sectionVisual} />
            <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(9,18,29,0.06)_0%,rgba(9,18,29,0.18)_100%)]" />
            <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(8,18,29,0.08)_0%,rgba(8,18,29,0.16)_38%,rgba(8,18,29,0.02)_100%)]" />
            <div className="absolute bottom-0 left-0 right-0 p-6 sm:p-8 lg:p-10">
              <div className="max-w-[30rem] rounded-[1.8rem] border border-white/22 bg-[rgba(255,250,245,0.86)] p-6 text-[#16324A] shadow-[0_24px_54px_rgba(18,43,67,0.16)] backdrop-blur-xl sm:p-7 lg:p-8">
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-[#2E5D86]">Horizon commun</p>
                <h3 className="mt-4 max-w-[15ch] font-serif text-[1.9rem] leading-[1.02] sm:text-[2.35rem]">
                  Afrique, Méditerranée et Europe comme un même espace de circulation des idées.
                </h3>
                <p className="mt-4 text-sm leading-7 text-[#4f6474]">
                  Nos travaux relient les transformations économiques, politiques et sociales d’un espace où les enjeux se répondent en permanence.
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="section-shell soft-reveal border-b border-[#d7e2ec] py-0">
        <div className="premium-panel premium-panel-soft grid h-full overflow-hidden rounded-none border-0 bg-[#d7e2ec] p-0 md:grid-cols-2 md:grid-rows-2">
          {items.map((item) => (
            <MetricCard key={item.label} {...item} />
          ))}
        </div>
      </section>
    </>
  )
}