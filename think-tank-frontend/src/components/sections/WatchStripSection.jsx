import { useCallback, useEffect, useRef, useState } from 'react'
import useEmblaCarousel from 'embla-carousel-react'
import Autoplay from 'embla-carousel-autoplay'
import { ArrowLongLeftIcon, ArrowLongRightIcon } from '@heroicons/react/24/outline'
import { PauseIcon, PlayIcon } from '@heroicons/react/24/solid'
import { resolveWatchMedia } from '@/data/pageMedia'

const themeDetails = {
  'Économie': {
    eyebrow: 'Investissement · Industrie · Commerce',
    summary:
      'Ce que nous suivons quand il est question d’investissement, d’industrie, de commerce et de décisions économiques.',
    signals: ['Politique industrielle', 'Commerce et logistique', 'Financement public'],
  },
  'Politique': {
    eyebrow: 'Institutions · Gouvernance · Pouvoir',
    summary:
      'Ce que nous regardons quand les institutions bougent, que le pouvoir se recompose et que la décision publique change de ton.',
    signals: ['Institutions publiques', 'Gouvernance', 'Débat stratégique'],
  },
  'Social': {
    eyebrow: 'Cohésion · Travail · Société',
    summary:
      'Ce que nous suivons quand le travail, l’école et la cohésion sociale deviennent des questions politiques à part entière.',
    signals: ['Cohésion sociale', 'Travail et formation', 'Questions de société'],
  },
  'Environnement': {
    eyebrow: 'Énergie · Eau · Transition',
    summary:
      'Ce que nous observons quand l’énergie, l’eau et la transition écologique redessinent les choix publics.',
    signals: ['Énergie et climat', 'Stress hydrique', 'Transition écologique'],
  },
}

function prefersReducedMotionDefault() {
  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
    return false
  }

  return window.matchMedia('(prefers-reduced-motion: reduce)').matches
}

export default function WatchStripSection({ items }) {
  const autoplayRef = useRef(
    Autoplay({
      delay: 7000,
      stopOnInteraction: false,
      stopOnMouseEnter: false,
      playOnInit: true,
    }),
  )
  const wrapperRef = useRef(null)
  const [prefersReducedMotion, setPrefersReducedMotion] = useState(prefersReducedMotionDefault)
  const [selectedIndex, setSelectedIndex] = useState(0)
  const [userPaused, setUserPaused] = useState(false)
  const [isPlaying, setIsPlaying] = useState(() => !prefersReducedMotionDefault())
  const plugins = prefersReducedMotion ? [] : [autoplayRef.current]
  const [emblaRef, emblaApi] = useEmblaCarousel(
    {
      align: 'start',
      loop: true,
      dragFree: false,
      skipSnaps: false,
    },
    plugins,
  )

  useEffect(() => {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
      return undefined
    }

    const mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)')
    const handleChange = (event) => {
      setPrefersReducedMotion(event.matches)
      if (event.matches) {
        setUserPaused(true)
        setIsPlaying(false)
      }
    }

    mediaQuery.addEventListener('change', handleChange)

    return () => {
      mediaQuery.removeEventListener('change', handleChange)
    }
  }, [])

  const syncSelectedIndex = useCallback(() => {
    if (!emblaApi) {
      return
    }

    setSelectedIndex(emblaApi.selectedScrollSnap())
  }, [emblaApi])

  useEffect(() => {
    if (!emblaApi) {
      return undefined
    }

    const handlePlay = () => setIsPlaying(true)
    const handleStop = () => setIsPlaying(false)

    emblaApi.on('select', syncSelectedIndex)
    emblaApi.on('reInit', syncSelectedIndex)
    emblaApi.on('autoplay:play', handlePlay)
    emblaApi.on('autoplay:stop', handleStop)

    return () => {
      emblaApi.off('select', syncSelectedIndex)
      emblaApi.off('reInit', syncSelectedIndex)
      emblaApi.off('autoplay:play', handlePlay)
      emblaApi.off('autoplay:stop', handleStop)
    }
  }, [emblaApi, syncSelectedIndex])

  if (!items.length) {
    return null
  }

  const autoplayApi = emblaApi?.plugins()?.autoplay

  const scrollPrev = () => {
    emblaApi?.scrollPrev()
    if (!userPaused) {
      autoplayApi?.play()
    }
  }

  const scrollNext = () => {
    emblaApi?.scrollNext()
    if (!userPaused) {
      autoplayApi?.play()
    }
  }

  const scrollTo = (index) => {
    emblaApi?.scrollTo(index)
    if (!userPaused) {
      autoplayApi?.play()
    }
  }

  const handleTemporaryPause = () => {
    if (prefersReducedMotion || userPaused) {
      return
    }

    autoplayApi?.stop()
  }

  const handleTemporaryResume = () => {
    if (prefersReducedMotion || userPaused) {
      return
    }

    autoplayApi?.play()
  }

  const handleBlur = (event) => {
    if (prefersReducedMotion || userPaused) {
      return
    }

    if (wrapperRef.current?.contains(event.relatedTarget)) {
      return
    }

    autoplayApi?.play()
  }

  const toggleAutoplay = () => {
    if (prefersReducedMotion || !autoplayApi) {
      return
    }

    if (userPaused || !isPlaying) {
      autoplayApi.play()
      setUserPaused(false)
      return
    }

    autoplayApi.stop()
    setUserPaused(true)
  }

  return (
    <section aria-labelledby="watch-strip-heading" className="section-shell soft-reveal border-b border-[#d7e2ec] py-0">
      <div
        className="premium-panel premium-panel-soft relative h-full overflow-hidden rounded-none border-0 p-0"
        onBlurCapture={handleBlur}
        onFocusCapture={handleTemporaryPause}
        onMouseEnter={handleTemporaryPause}
        onMouseLeave={handleTemporaryResume}
        ref={wrapperRef}
      >
        <div aria-roledescription="carousel" aria-label="Veille thématique" className="h-full overflow-hidden" ref={emblaRef}>
          <div className="flex h-full">
            {items.map((item, index) => {
              const details = themeDetails[item.topic] ?? themeDetails['Économie']
              const media = resolveWatchMedia(item.topic, index)

              return (
                <article className="relative min-w-0 flex-[0_0_100%]" key={item.topic}>
                  <div className="absolute inset-0 bg-[#dce8f1]">
                    {media?.type === 'video' ? (
                      <video autoPlay className="h-full w-full object-cover" loop muted playsInline poster={media.poster}>
                        <source src={media.src} />
                      </video>
                    ) : media?.src ? (
                      <img alt="" aria-hidden="true" className="h-full w-full object-cover" src={media.src} />
                    ) : null}
                  </div>

                  <div className="absolute inset-0 bg-[linear-gradient(180deg,rgba(6,15,25,0.14)_0%,rgba(6,15,25,0.58)_56%,rgba(6,15,25,0.78)_100%)]" />
                  <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(7,18,30,0.72)_0%,rgba(7,18,30,0.38)_36%,rgba(7,18,30,0.12)_58%,rgba(7,18,30,0.05)_100%)]" />

                  <div className="relative z-10 flex h-full flex-col justify-between px-6 py-6 sm:px-8 sm:py-8 lg:px-10 lg:py-10">
                    <div className="flex items-start justify-between gap-4">
                      <div className="rounded-full border border-white/18 bg-white/10 px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.24em] text-white/90 backdrop-blur-md">
                        Ce que nous suivons
                      </div>
                      <div className="rounded-full border border-white/14 bg-[rgba(7,18,30,0.38)] px-4 py-2 text-[0.72rem] font-semibold uppercase tracking-[0.22em] text-white/76 backdrop-blur-md">
                        {String(index + 1).padStart(2, '0')} / {String(items.length).padStart(2, '0')}
                      </div>
                    </div>

                    <div className="grid items-end gap-6 lg:grid-cols-[minmax(0,0.62fr)_minmax(0,0.38fr)] lg:gap-8">
                      <div className="max-w-[42rem] rounded-[2rem] border border-white/12 bg-[rgba(7,18,30,0.48)] p-6 text-white shadow-[0_30px_70px_rgba(4,10,18,0.28)] backdrop-blur-xl sm:p-8 lg:p-10">
                        <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/70">{details.eyebrow}</p>
                        <h2 className="mt-4 max-w-[8ch] font-serif text-[2.6rem] leading-[0.9] text-white sm:text-[3.3rem] lg:text-[4rem]" id="watch-strip-heading">
                          {item.topic}
                        </h2>
                        <p className="mt-5 max-w-[30rem] text-[1rem] leading-8 text-white/84 sm:text-[1.05rem]">{details.summary}</p>
                        <div className="mt-6 h-px w-full bg-white/12" />
                        <p className="mt-6 max-w-[28rem] text-sm leading-7 text-white/72 sm:text-[0.98rem]">{item.note}</p>
                      </div>

                      <div className="justify-self-start rounded-[1.8rem] border border-white/12 bg-[rgba(244,248,251,0.12)] p-5 text-white shadow-[0_22px_50px_rgba(4,10,18,0.22)] backdrop-blur-xl sm:max-w-[24rem] sm:p-6 lg:justify-self-end">
                        <p className="text-[0.72rem] font-semibold uppercase tracking-[0.24em] text-white/72">À surveiller</p>
                        <ul className="mt-4 grid gap-3">
                          {details.signals.map((signal) => (
                            <li className="rounded-[1rem] border border-white/12 bg-white/10 px-4 py-3 text-sm leading-6 text-white/90" key={signal}>
                              {signal}
                            </li>
                          ))}
                        </ul>
                      </div>
                    </div>
                  </div>
                </article>
              )
            })}
          </div>
        </div>

        <div className="pointer-events-none absolute bottom-0 left-0 right-0 z-20 px-4 pb-4 sm:px-6 sm:pb-6 lg:px-8 lg:pb-8">
          <div className="pointer-events-auto flex flex-col gap-4 rounded-[1.8rem] border border-white/12 bg-[rgba(7,18,30,0.38)] px-4 py-4 text-white shadow-[0_24px_50px_rgba(4,10,18,0.24)] backdrop-blur-xl sm:px-5 sm:py-5 lg:flex-row lg:items-center lg:justify-between">
            <div className="flex flex-1 flex-wrap gap-2 lg:max-w-[70%]">
              {items.map((item, index) => {
                const isActive = index === selectedIndex

                return (
                  <button
                    aria-pressed={isActive}
                    className={
                      isActive
                        ? 'rounded-full border border-white/0 bg-white px-4 py-2.5 text-sm font-semibold text-[#16324A]'
                        : 'rounded-full border border-white/14 bg-white/8 px-4 py-2.5 text-sm font-medium text-white/84 transition hover:bg-white/14'
                    }
                    key={item.topic}
                    onClick={() => scrollTo(index)}
                    type="button"
                  >
                    {item.topic}
                  </button>
                )
              })}
            </div>

            <div className="flex items-center justify-between gap-3 lg:justify-end">
              <button
                aria-label={isPlaying ? 'Mettre en pause le carrousel' : 'Relancer le carrousel'}
                className="flex h-11 w-11 items-center justify-center rounded-full border border-white/14 bg-white/8 text-white transition hover:bg-white/14 disabled:cursor-not-allowed disabled:opacity-40"
                disabled={prefersReducedMotion}
                onClick={toggleAutoplay}
                type="button"
              >
                {isPlaying ? <PauseIcon className="h-5 w-5" /> : <PlayIcon className="h-5 w-5" />}
              </button>
              <button
                aria-label="Sujet précédent"
                className="flex h-11 w-11 items-center justify-center rounded-full border border-white/14 bg-white/8 text-white transition hover:bg-white/14"
                onClick={scrollPrev}
                type="button"
              >
                <ArrowLongLeftIcon className="h-5 w-5" />
              </button>
              <button
                aria-label="Sujet suivant"
                className="flex h-11 w-11 items-center justify-center rounded-full border border-white/14 bg-white/8 text-white transition hover:bg-white/14"
                onClick={scrollNext}
                type="button"
              >
                <ArrowLongRightIcon className="h-5 w-5" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}