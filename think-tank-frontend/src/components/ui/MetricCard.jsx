const toneStyles = {
  ink: {
    wash: 'bg-[linear-gradient(180deg,rgba(8,18,29,0.12)_0%,rgba(8,18,29,0.5)_58%,rgba(8,18,29,0.82)_100%)]',
    side: 'bg-[linear-gradient(90deg,rgba(8,18,29,0.68)_0%,rgba(8,18,29,0.26)_46%,rgba(8,18,29,0.08)_100%)]',
    panel: 'border-white/12 bg-[rgba(8,18,29,0.54)]',
    eyebrow: 'text-[#d9ebf8]',
  },
  slate: {
    wash: 'bg-[linear-gradient(180deg,rgba(14,31,46,0.12)_0%,rgba(14,31,46,0.46)_58%,rgba(14,31,46,0.8)_100%)]',
    side: 'bg-[linear-gradient(90deg,rgba(21,49,73,0.64)_0%,rgba(21,49,73,0.26)_46%,rgba(21,49,73,0.08)_100%)]',
    panel: 'border-white/12 bg-[rgba(20,49,73,0.52)]',
    eyebrow: 'text-[#dbeaf5]',
  },
  sand: {
    wash: 'bg-[linear-gradient(180deg,rgba(42,30,12,0.12)_0%,rgba(42,30,12,0.42)_58%,rgba(42,30,12,0.76)_100%)]',
    side: 'bg-[linear-gradient(90deg,rgba(73,50,20,0.62)_0%,rgba(73,50,20,0.24)_46%,rgba(73,50,20,0.08)_100%)]',
    panel: 'border-white/14 bg-[rgba(71,50,22,0.54)]',
    eyebrow: 'text-[#f3e1bc]',
  },
  petrol: {
    wash: 'bg-[linear-gradient(180deg,rgba(6,36,38,0.12)_0%,rgba(6,36,38,0.42)_58%,rgba(6,36,38,0.78)_100%)]',
    side: 'bg-[linear-gradient(90deg,rgba(8,60,65,0.64)_0%,rgba(8,60,65,0.24)_46%,rgba(8,60,65,0.08)_100%)]',
    panel: 'border-white/12 bg-[rgba(8,60,65,0.5)]',
    eyebrow: 'text-[#c6efe8]',
  },
}

export default function MetricCard({ value, label, detail, bars = [], backgroundSrc, eyebrow, tone = 'ink' }) {
  const style = toneStyles[tone] ?? toneStyles.ink

  return (
    <article className="group relative h-full overflow-hidden bg-[#dce8f1]">
      {backgroundSrc ? <img alt="" aria-hidden="true" className="absolute inset-0 h-full w-full object-cover" src={backgroundSrc} /> : null}
      <div className={'absolute inset-0 ' + style.wash} />
      <div className={'absolute inset-0 ' + style.side} />

      <div className="relative z-10 flex h-full items-end p-5 sm:p-6 lg:p-7">
        <div className={'w-full max-w-[24rem] rounded-[1.6rem] border p-5 text-white shadow-[0_24px_54px_rgba(4,10,18,0.24)] backdrop-blur-xl sm:p-6 ' + style.panel}>
          <p className={'text-[0.68rem] font-semibold uppercase tracking-[0.24em] ' + style.eyebrow}>{eyebrow ?? 'Repère'}</p>
          <p className="mt-4 text-4xl font-semibold tracking-tight text-white sm:text-5xl">{value}</p>
          <p className="mt-3 text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/88">{label}</p>
          <p className="mt-4 max-w-[20rem] text-sm leading-7 text-white/78">{detail}</p>

          {bars.length ? (
            <div className="mt-6 flex h-12 items-end gap-1.5">
              {bars.map((height, index) => (
                <span
                  key={label + '-' + index}
                  className="w-3 rounded-t-sm bg-white/82 transition-transform duration-200 group-hover:translate-y-[-1px]"
                  style={{ height: height + '%' }}
                />
              ))}
            </div>
          ) : null}
        </div>
      </div>
    </article>
  )
}