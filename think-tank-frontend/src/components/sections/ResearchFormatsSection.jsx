import { DocumentTextIcon, PlayCircleIcon, RectangleGroupIcon } from '@heroicons/react/24/outline'
import SectionIntro from '@/components/ui/SectionIntro'

const icons = [RectangleGroupIcon, DocumentTextIcon, PlayCircleIcon]

export default function ResearchFormatsSection({ items, experts }) {
  return (
    <section className="section-shell py-14 sm:py-18">
      <div className="grid gap-6 xl:grid-cols-[1fr_0.95fr]">
        <div>
          <SectionIntro
            eyebrow="Formats"
            title="Des formats éditoriaux complémentaires pour lire, écouter et prolonger la recherche."
            description="Notes de fond, analyses courtes, entretiens et formats audio permettent d’entrer dans les travaux selon le temps disponible."
          />

          <div className="mt-8 grid gap-4 md:grid-cols-3">
            {items.map((item, index) => {
              const Icon = icons[index] ?? RectangleGroupIcon

              return (
                <article key={item.name} className="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                  <span className="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-[#f3eadf] text-slate-900">
                    <Icon className="h-5 w-5" />
                  </span>
                  <h3 className="mt-5 font-semibold text-slate-950">{item.name}</h3>
                  <p className="mt-3 text-sm leading-7 text-slate-600">{item.description}</p>
                </article>
              )
            })}
          </div>
        </div>

        <div className="rounded-[2rem] border border-slate-200 bg-slate-950 p-6 text-white shadow-[0_30px_90px_rgba(15,29,43,0.18)] sm:p-8">
          <p className="kicker text-white/60">Experts</p>
          <h3 className="mt-3 max-w-lg font-serif text-3xl leading-tight text-white sm:text-4xl">
            Des experts identifiés, présents dans le débat et reliés à leurs travaux.
          </h3>

          <div className="mt-8 space-y-4">
            {experts.map((expert, index) => (
              <article key={expert.name} className="rounded-[1.5rem] border border-white/10 bg-white/8 p-4 backdrop-blur-sm">
                <div className="flex items-start gap-4">
                  <div className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 text-sm font-semibold text-white">
                    {expert.name
                      .split(' ')
                      .map((part) => part[0])
                      .join('')}
                  </div>
                  <div>
                    <div className="flex flex-wrap items-center gap-2">
                      <h4 className="text-lg font-semibold text-white">{expert.name}</h4>
                      <span className={`inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold ${index === 0 ? 'bg-cyan-300/15 text-cyan-200' : index === 1 ? 'bg-amber-300/15 text-amber-200' : 'bg-emerald-300/15 text-emerald-200'}`}>
                        {expert.role}
                      </span>
                    </div>
                    <p className="mt-3 text-sm leading-7 text-slate-300">{expert.note}</p>
                  </div>
                </div>
              </article>
            ))}
          </div>
        </div>
      </div>
    </section>
  )
}
