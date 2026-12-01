export default function SignalStripSection({ items }) {
  return (
    <section className="section-shell py-6 sm:py-8">
      <div className="grid gap-4 xl:grid-cols-3">
        {items.map((item, index) => (
          <article
            key={item.title}
            className={`rounded-[1.75rem] border p-5 shadow-sm ${
              index === 0
                ? 'border-slate-900 bg-slate-900 text-white'
                : 'border-slate-200 bg-white/80 text-slate-900'
            }`}
          >
            <p className={`text-xs font-semibold uppercase tracking-[0.24em] ${index === 0 ? 'text-cyan-300' : 'text-slate-400'}`}>
              {item.label}
            </p>
            <p className={`mt-4 text-sm font-semibold uppercase tracking-[0.2em] ${index === 0 ? 'text-slate-300' : 'text-slate-500'}`}>
              {item.eyebrow}
            </p>
            <h2 className={`mt-2 font-serif text-2xl leading-tight ${index === 0 ? 'text-white' : 'text-slate-950'}`}>
              {item.title}
            </h2>
            <p className={`mt-4 text-sm leading-7 ${index === 0 ? 'text-slate-300' : 'text-slate-600'}`}>
              {item.description}
            </p>
          </article>
        ))}
      </div>
    </section>
  )
}
