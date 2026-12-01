import ByTheNumbersSection from '@/components/sections/ByTheNumbersSection'
import EventsSection from '@/components/sections/EventsSection'
import FeaturedReportsSection from '@/components/sections/FeaturedReportsSection'
import FocusAreasSection from '@/components/sections/FocusAreasSection'
import HeroSection from '@/components/sections/HeroSection'
import LatestWorkSection from '@/components/sections/LatestWorkSection'
import NewsletterSection from '@/components/sections/NewsletterSection'
import WatchStripSection from '@/components/sections/WatchStripSection'
import PageState from '@/components/ui/PageState'
import { homePageContent } from '@/data/siteContent'
import useHomeFeed from '@/features/home/useHomeFeed'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

export default function HomePage() {
  const { data, error } = useHomeFeed()

  useDocumentTitle('Think Tank Afrique · Méditerranée - Accueil')

  const dynamicFeaturedPublication = data?.featuredPublication
  const heroContent = dynamicFeaturedPublication
    ? {
        ...homePageContent.hero,
        featuredCard: {
          type: dynamicFeaturedPublication.formatLabel,
          title: dynamicFeaturedPublication.title,
          summary: dynamicFeaturedPublication.summary,
          date: dynamicFeaturedPublication.publishedAt,
          format: dynamicFeaturedPublication.category,
          slug: dynamicFeaturedPublication.slug,
        },
        eventCard: data?.heroEventCard ?? homePageContent.hero.eventCard,
      }
    : {
        ...homePageContent.hero,
        eventCard: data?.heroEventCard ?? homePageContent.hero.eventCard,
      }

  const featuredStories = data?.featuredStories?.length ? data.featuredStories : homePageContent.featuredStories
  const latestWork = data?.latestWork?.length ? data.latestWork : homePageContent.latestWork
  const events = data?.events?.length ? data.events : homePageContent.events
  const watchList = homePageContent.watchList
  const programmes = homePageContent.programmes

  const metricsContent = data?.metrics
    ? {
        ...homePageContent.byTheNumbers,
        items: homePageContent.byTheNumbers.items.map((item, index) => {
          if (index === 0) {
            return {
              ...item,
              value: String(data.metrics.experts).padStart(2, '0'),
              detail: 'Profils experts publics disponibles dans l’annuaire.',
            }
          }

          if (index === 1) {
            return {
              ...item,
              value: String(data.metrics.upcomingEvents).padStart(2, '0'),
              detail: 'Événements à venir suivis dans l’agenda public de l’institut.',
            }
          }

          if (index === 2) {
            return {
              ...item,
              value: String(data.metrics.publications).padStart(2, '0'),
              detail: 'Publications publiques diffusées dans le corpus éditorial.',
            }
          }

          return item
        }),
      }
    : homePageContent.byTheNumbers

  return (
    <main className="home-storyflow">
      <HeroSection content={heroContent} />
      <WatchStripSection items={watchList} />
      {error ? (
        <section className="section-shell home-section-auto py-6">
          <PageState
            description="Une sélection éditoriale reste affichée pendant que les dernières mises à jour du corpus sont temporairement indisponibles."
            title="Les contenus dynamiques de la page d’accueil n’ont pas pu être chargés."
            tone="error"
          />
        </section>
      ) : null}
      <FeaturedReportsSection items={featuredStories} />
      <LatestWorkSection items={latestWork} />
      <ByTheNumbersSection content={metricsContent} />
      <FocusAreasSection items={programmes} />
      <EventsSection items={events} />
      <NewsletterSection content={homePageContent.newsletter} />
    </main>
  )
}

