import EditorialPageHero from '@/components/ui/EditorialPageHero'
import { secondaryPages } from '@/data/siteContent'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

export default function SimpleContentPage({ pageKey }) {
  const page = secondaryPages[pageKey]

  useDocumentTitle(`Think Tank Afrique · Méditerranée - ${page.title}`)

  return (
    <main className="page-storyflow bg-white">
      <EditorialPageHero
        className="border-b-0"
        eyebrow={page.eyebrow}
        title={page.title}
        description={page.description}
        actions={page.actions ?? [{ label: 'Retour à l’accueil', to: '/', variant: 'secondary' }]}
      />

      <section className="bg-white pb-14 pt-4 sm:pb-16 sm:pt-5 lg:pb-20">
        <div className="w-full space-y-6 px-2 sm:px-3 lg:px-4">
          <article className="overflow-hidden border-y border-[#dce6ee] bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)]">
            <div className="grid gap-6 px-4 py-7 text-white sm:px-6 sm:py-8 lg:px-8 lg:py-10 xl:grid-cols-[minmax(0,1fr)_360px] xl:items-end">
              <div>
                <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/68">{page.asideTitle ?? 'Repères'}</p>
                <h2 className="mt-4 max-w-[14ch] font-serif text-[2rem] leading-[0.96] text-white sm:text-[2.5rem]">
                  {page.cards[0]?.title ?? page.title}
                </h2>
                <p className="mt-5 max-w-[52rem] text-[1rem] leading-8 text-white/84">
                  {page.asideText ?? page.description}
                </p>
              </div>

              {page.stats?.length ? (
                <div className="grid gap-3 sm:grid-cols-3 xl:grid-cols-1">
                  {page.stats.map((stat) => (
                    <div className="rounded-[1.5rem] border border-white/10 bg-white/10 px-5 py-4 backdrop-blur-sm" key={stat.label}>
                      <p className="text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-white/62">{stat.label}</p>
                      <p className="mt-3 font-serif text-[2rem] leading-none text-white">{stat.value}</p>
                      <p className="mt-2 text-sm leading-6 text-white/72">{stat.note}</p>
                    </div>
                  ))}
                </div>
              ) : null}
            </div>
          </article>

          <div className="grid gap-5 lg:grid-cols-3">
            {page.cards.map((card, index) => (
              <article
                className={index === 0
                  ? 'overflow-hidden border-y border-[#dce6ee] bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] px-4 py-6 text-white sm:px-6 sm:py-7 lg:px-8 lg:col-span-3'
                  : 'premium-panel premium-panel-soft overflow-hidden px-5 py-6 sm:px-6 sm:py-7'}
                key={card.title}
              >
                <p className={index === 0 ? 'text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/68' : 'text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-[#2E5D86]'}>
                  {card.eyebrow}
                </p>
                <h3 className={index === 0 ? 'mt-3 max-w-[16ch] font-serif text-[2rem] leading-[0.96] text-white sm:text-[2.35rem]' : 'mt-3 font-serif text-[1.6rem] leading-[1.04] text-[#16324A]'}>
                  {card.title}
                </h3>
                <p className={index === 0 ? 'mt-4 max-w-[58rem] text-[1rem] leading-8 text-white/84' : 'mt-4 text-[0.98rem] leading-8 text-[#4f6474]'}>
                  {card.description}
                </p>
              </article>
            ))}
          </div>
        </div>
      </section>
    </main>
  )
}
