const galleryItems = [
  {
    image: '/images/think-tank/reading-room.png',
    title: 'Salles de lecture et de travail',
    description: 'Des espaces calmes pour la lecture, la recherche et la production de notes.',
  },
  {
    image: '/images/think-tank/tangier-port.jpg',
    title: 'Ports et corridors',
    description: 'Infrastructure, commerce, logistique et compétitivité régionale.',
  },
  {
    image: '/images/think-tank/tarfaya-wind-farm.jpg',
    title: 'Énergie et transition',
    description: 'Production électrique, arbitrages industriels et politiques climatiques.',
  },
  {
    image: '/images/think-tank/server-room.jpg',
    title: 'Technologie publique',
    description: 'Données, capacités numériques et gouvernance technologique.',
  },
  {
    image: '/images/think-tank/conference-hall.jpg',
    title: 'Délibération publique',
    description: 'Conférences, débats, enregistrements et circulation des idées.',
  },
  {
    image: '/images/think-tank/rabat-city.jpg',
    title: 'Ancrage institutionnel',
    description: 'Une lecture des villes, des institutions et des transformations régionales.',
  },
]

export default function VisualBriefingSection() {
  const [lead, ...items] = galleryItems

  return (
    <section className="section-shell soft-reveal border-b border-[#d7e2ec] py-12 sm:py-14">
      <div className="mb-8 max-w-3xl">
        <p className="kicker">Repères visuels</p>
        <h2 className="mt-3 font-serif text-3xl leading-tight text-[#16324A] sm:text-4xl">
          Quelques images pour situer les terrains, les formats et les enjeux que nous couvrons.
        </h2>
        <p className="mt-4 text-base leading-8 text-[#4f6474]">
          Cette matière visuelle accompagne les publications et les programmes sans prendre le dessus sur le fond.
        </p>
      </div>

      <div className="grid gap-4 xl:grid-cols-[1.2fr_0.8fr]">
        <article className="depth-card depth-card--strong overflow-hidden p-0">
          <img alt={lead.title} className="h-[28rem] w-full object-cover" src={lead.image} />
          <div className="border-t border-[#d7e2ec] bg-white px-6 py-5">
            <h3 className="font-serif text-2xl text-[#16324A]">{lead.title}</h3>
            <p className="mt-2 text-sm leading-7 text-[#4f6474]">{lead.description}</p>
          </div>
        </article>

        <div className="grid gap-4 sm:grid-cols-2">
          {items.map((item) => (
            <article key={item.title} className="depth-card overflow-hidden p-0">
              <img alt={item.title} className="h-44 w-full object-cover" src={item.image} />
              <div className="border-t border-[#d7e2ec] bg-white px-5 py-4">
                <h3 className="font-serif text-xl text-[#16324A]">{item.title}</h3>
                <p className="mt-2 text-sm leading-7 text-[#4f6474]">{item.description}</p>
              </div>
            </article>
          ))}
        </div>
      </div>
    </section>
  )
}
