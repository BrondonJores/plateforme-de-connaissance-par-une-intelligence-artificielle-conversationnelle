export default function DetailSectionIntro({ eyebrow = 'Repères', title, description, items = [] }) {
  return (
    <section className="overflow-hidden rounded-[2rem] border border-[#234864] bg-[linear-gradient(180deg,#10263a_0%,#16324A_100%)] text-white shadow-[0_26px_60px_rgba(9,25,38,0.18)]">
      <div className="border-b border-white/10 px-6 py-6 sm:px-8">
        <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/60">{eyebrow}</p>
        <h2 className="mt-3 max-w-[18ch] font-serif text-[2rem] leading-[1.02] text-white sm:text-[2.35rem]">
          {title}
        </h2>
        {description ? <p className="mt-4 max-w-3xl text-sm leading-7 text-white/78 sm:text-[0.98rem]">{description}</p> : null}
      </div>

      {items.length ? (
        <div className="grid gap-px bg-white/10 sm:grid-cols-3">
          {items.map((item) => (
            <div className="bg-white/6 px-6 py-5 sm:px-7" key={item.label}>
              <p className="text-[0.68rem] font-semibold uppercase tracking-[0.22em] text-white/56">{item.label}</p>
              <p className="mt-3 text-sm font-semibold leading-6 text-white">{item.value}</p>
            </div>
          ))}
        </div>
      ) : null}
    </section>
  )
}
