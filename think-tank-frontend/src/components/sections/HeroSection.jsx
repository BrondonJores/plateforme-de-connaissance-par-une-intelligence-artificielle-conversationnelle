import Button from '@/components/ui/Button'

const heroVideo = '/images/think-tank/home/watch-city.webm'
const heroPoster = '/images/think-tank/rabat-city.jpg'

export default function HeroSection({ content }) {
  const shortTitle = 'Recherche indépendante'
  const shortDescription = 'Des travaux clairs pour comprendre les transformations qui comptent et nourrir la décision publique.'

  return (
    <section
      className="relative isolate min-h-screen overflow-hidden border-b border-[#d7e2ec] bg-[#08131f] bg-cover bg-center"
      style={{ backgroundImage: `url(${heroPoster})` }}
    >
      <video autoPlay className="hero-video absolute inset-0 h-full w-full object-cover" loop muted playsInline poster={heroPoster}>
        <source src={heroVideo} />
      </video>

      <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(6,14,24,0.94)_0%,rgba(6,14,24,0.84)_30%,rgba(6,14,24,0.52)_58%,rgba(6,14,24,0.24)_100%)]" />
      <div className="absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(255,255,255,0.07),transparent_18%),radial-gradient(circle_at_bottom_right,rgba(22,50,74,0.14),transparent_28%)]" />

      <div className="section-shell relative flex min-h-screen items-center pt-24 pb-12 sm:pt-28 sm:pb-14 lg:pt-32 lg:pb-16">
        <div className="max-w-[32rem] rounded-[2rem] border border-white/10 bg-[rgba(5,12,21,0.72)] px-6 py-7 text-white shadow-[0_28px_80px_rgba(5,12,21,0.42)] backdrop-blur-xl sm:px-8 sm:py-8">
          <p className="text-[0.72rem] font-semibold uppercase tracking-[0.28em] text-white/64">{content.eyebrow}</p>
          <h1 className="headline-balance mt-4 max-w-[8ch] font-serif text-[clamp(2.35rem,4.4vw,4rem)] leading-[0.92] text-white [text-shadow:0_10px_28px_rgba(0,0,0,0.35)]">
            {shortTitle}
          </h1>
          <p className="mt-4 max-w-md text-[0.98rem] leading-7 text-white/80 sm:text-[1.02rem]">
            {shortDescription}
          </p>

          <div className="mt-7 flex flex-wrap gap-3">
            <Button to={content.primaryAction.to}>{content.primaryAction.label}</Button>
            <Button to={content.secondaryAction.to} variant="secondary">
              {content.secondaryAction.label}
            </Button>
          </div>
        </div>
      </div>
    </section>
  )
}