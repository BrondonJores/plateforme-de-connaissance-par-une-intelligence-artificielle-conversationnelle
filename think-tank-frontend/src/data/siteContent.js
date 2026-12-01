export const navigationItems = [
  { label: 'Accueil', to: '/' },
  { label: 'Publications', to: '/reports' },
  { label: 'Experts', to: '/experts' },
  { label: 'Événements', to: '/events' },
  { label: 'Institut', to: '/about' },
]

export const homePageContent = {
  hero: {
    eyebrow: 'Think Tank Afrique • Méditerranée',
    title: 'Recherche indépendante, analyse stratégique et débats publics pour les décideurs.',
    description:
      'Nos travaux portent sur l’économie politique, les transitions énergétiques, la gouvernance publique et les recompositions régionales en Afrique et en Méditerranée.',
    primaryAction: { label: 'Explorer les publications', to: '/reports' },
    secondaryAction: { label: 'Voir l’agenda', to: '/events' },
    visualCaption: 'Salle de briefing, veille stratégique et circulation de notes.',
    featuredCard: {
      type: 'Note stratégique',
      title: 'Transition industrielle et souveraineté économique : quelles priorités pour le Maroc à l’horizon 2030 ?',
      summary:
        'Cette note examine les choix industriels, budgétaires et institutionnels qui conditionneront la souveraineté économique du Maroc à l’horizon 2030.',
      date: '21 mars 2026',
      format: 'Lecture 12 min',
    },
    eventCard: {
      type: 'À venir',
      title: 'Cycle de rencontres sur l’énergie, l’industrie et la gouvernance technologique',
      summary:
        'Un cycle de rencontres pour confronter analyses, retours d’expérience et recommandations de politique publique.',
      cta: 'Consulter les événements',
    },
    trendingTopics: ['Politique industrielle', 'Énergie et climat', 'Gouvernance de l’IA', 'Russie et Eurasie'],
  },
  watchList: [
    {
      topic: 'Économie',
      note: 'Articles et recherches sur l’économie',
    },
    {
      topic: 'Politique',
      note: 'Analyses politiques et gouvernance',
    },
    {
      topic: 'Social',
      note: 'Questions sociales et société',
    },
    {
      topic: 'Environnement',
      note: 'Développement durable et environnement',
    },
  ],
  featuredStories: [
    {
      type: 'Rapport',
      title: 'Repenser la séquence d’investissement public pour renforcer la résilience industrielle.',
      summary:
        'Une analyse des instruments publics mobilisés pour renforcer la résilience industrielle sans disperser les priorités d’investissement.',
      date: '18 mars 2026',
      format: 'Lecture 14 min',
    },
    {
      type: 'Commentaire d’expert',
      title: 'Pourquoi la logistique régionale devient un sujet central de compétitivité.',
      summary: 'Un commentaire sur les goulets logistiques, les corridors régionaux et leurs effets sur la compétitivité.',
      date: '17 mars 2026',
      format: 'Lecture 4 min',
    },
    {
      type: 'Entretien',
      title: 'Comment parler d’incertitude stratégique dans un cycle politique plus instable.',
      summary: 'Un entretien sur la manière d’exposer l’incertitude stratégique sans perdre en clarté pour la décision publique.',
      date: '16 mars 2026',
      format: 'Écoute 28 min',
    },
    {
      type: 'Enregistrement',
      title: 'Corridors commerciaux, ports et politique industrielle en Afrique du Nord.',
      summary: 'Un enregistrement consacré aux ports, aux corridors commerciaux et aux arbitrages industriels qui reconfigurent la région.',
      date: '14 mars 2026',
      format: 'Voir l’enregistrement',
    },
  ],
  latestWork: [
    {
      type: 'Commentaire',
      title: 'La transition énergétique doit désormais parler le langage de la compétitivité.',
      summary:
        'Analyse des arbitrages industriels que suppose une transition énergétique compatible avec l’emploi et la souveraineté productive.',
      date: '20 mars 2026',
      format: 'Lecture 4 min',
    },
    {
      type: 'Synthèse',
      title: 'Quels indicateurs industriels les ministères devraient-ils suivre chaque trimestre ?',
      summary: 'Une synthèse des indicateurs à suivre pour piloter l’investissement, la productivité et les chaînes de valeur.',
      date: '19 mars 2026',
      format: 'Lecture 6 min',
    },
    {
      type: 'Audio',
      title: 'Comment évaluer la préparation administrative face à la montée des capacités de l’IA ?',
      summary: 'Un échange consacré à la préparation administrative face à l’essor des usages publics de l’intelligence artificielle.',
      date: '18 mars 2026',
      format: 'Écoute 24 min',
    },
    {
      type: 'Actualité',
      title: 'Lancement d’un nouveau programme sur la gouvernance technologique et la capacité publique.',
      summary: 'Annonce d’un programme dédié aux capacités publiques, à la régulation technologique et aux politiques numériques.',
      date: '17 mars 2026',
      format: 'Lecture 2 min',
    },
    {
      type: 'Analyse',
      title: 'La Russie après les sanctions : adaptation industrielle, pression budgétaire et effets régionaux.',
      summary: 'Analyse des ajustements industriels et budgétaires russes dans un contexte de sanctions prolongées.',
      date: '16 mars 2026',
      format: 'Lecture 8 min',
    },
  ],
  byTheNumbers: {
    eyebrow: 'En chiffres',
    title: 'En quelques repères, voir l’étendue du travail mené par l’institut.',
    description:
      'Experts, rendez-vous, formats et programmes : un aperçu simple de ce qui fait vivre la plateforme.',
    items: [
      {
        value: '28',
        label: 'Experts associés',
        detail: 'Chercheurs, fellows et praticiens liés aux programmes.',
        bars: [52, 64, 78, 72, 86],
      },
      {
        value: '12',
        label: 'Événements à venir',
        detail: 'Briefings, tables rondes et rencontres publiques déjà planifiés.',
        bars: [24, 44, 68, 76, 90],
      },
      {
        value: '06',
        label: 'Formats éditoriaux',
        detail: 'Rapports, commentaires, synthèses, vidéos, audio et événements.',
        bars: [34, 48, 62, 70, 82],
      },
      {
        value: '04',
        label: 'Programmes structurants',
        detail: 'Quatre portes d’entrée claires vers l’ensemble du travail de l’institut.',
        bars: [40, 46, 60, 78, 92],
      },
    ],
  },
  programmes: [
    {
      title: 'Économie, industrie et financement',
      summary: 'Des travaux pour comprendre la transformation productive, la compétitivité et les choix d’investissement.',
      links: ['Commerce et compétitivité', 'Politique industrielle', 'Financement du développement'],
    },
    {
      title: 'Énergie, climat et ressources',
      summary: 'Des analyses sur l’énergie, l’eau, l’adaptation et les choix publics liés à la transition.',
      links: ['Systèmes énergétiques', 'Stress hydrique', 'Régulation climatique'],
    },
    {
      title: 'Technologie et gouvernance publique',
      summary: 'Des recherches sur l’IA, les plateformes, les données et la capacité de l’État à agir.',
      links: ['Intelligence artificielle', 'État numérique', 'Cybergouvernance'],
    },
    {
      title: 'Géopolitique et ordre régional',
      summary: 'Des lectures de long terme pour éclairer les recompositions régionales et internationales.',
      links: ['Afrique et Europe', 'Russie et Eurasie', 'Sécurité méditerranéenne'],
    },
  ],
  expertVoice: {
    eyebrow: 'Parole d’expert',
    title: 'Une voix d’expert pour éclairer un débat qui compte.',
    quote:
      'La politique industrielle ne peut plus être pensée séparément de l’énergie, de la logistique et des capacités publiques.',
    name: 'Sarah Mansouri',
    role: 'Directrice du programme Économie et transformation productive',
    programme: 'Économie, industrie et financement',
    note:
      'Une parole qui aide à relier les enjeux au lieu de les isoler.',
  },
  events: [
    {
      date: '14 avril 2026',
      time: '09:30',
      mode: 'Hybride',
      location: 'Casablanca',
      title: 'Forum sur la gouvernance technologique et la capacité publique',
      summary: 'Une rencontre consacrée aux conditions institutionnelles d’une gouvernance technologique crédible.',
    },
    {
      date: '22 avril 2026',
      time: '18:00',
      mode: 'Présentiel',
      location: 'Rabat',
      title: 'Briefing fermé sur la politique industrielle verte',
      summary: 'Un briefing réservé aux décideurs sur les arbitrages industriels, énergétiques et fiscaux.',
    },
    {
      date: '07 mai 2026',
      time: '11:00',
      mode: 'En ligne',
      location: 'Tanger / diffusion web',
      title: 'Corridors commerciaux, ports et logistique décarbonée',
      summary: 'Une discussion sur les ports, les chaînes logistiques et la décarbonation des échanges.',
    },
  ],
  institutionalPanel: {
    eyebrow: 'L’institut',
    title: 'Une architecture éditoriale pensée pour relier recherche, débat et circulation des idées.',
    description:
      'L’institut publie, réunit et explique pour rendre les grands sujets plus lisibles dans la durée.',
    points: [
      'Des publications de fond, des formats plus courts et des rencontres publiques qui se répondent.',
      'Des experts identifiés, des programmes lisibles et des sujets suivis dans la durée.',
      'Une manière claire de lire les enjeux économiques, énergétiques, technologiques et géopolitiques du moment.',
    ],
    metrics: [
      { label: 'Programmes', value: '04' },
      { label: 'Formats éditoriaux', value: '06' },
      { label: 'Experts associés', value: '28' },
    ],
  },
  newsletter: {
    title: 'Rester au contact de nos travaux, sans surcharge.',
    description:
      'Une lettre courte pour recevoir les nouvelles publications et les prochains rendez-vous quand ils comptent vraiment.',
  },
}

export const secondaryPages = {
  about: {
    eyebrow: 'Institut',
    title: 'Un institut de recherche indépendant ancré dans le débat public.',
    description:
      'Nous produisons des analyses, organisons des rencontres et faisons circuler des idées sur les grandes transformations économiques, énergétiques et géopolitiques.',
    actions: [
      { label: 'Explorer les publications', to: '/reports', variant: 'secondary' },
      { label: 'Voir les experts', to: '/experts', variant: 'ghost' },
    ],
    stats: [
      { label: 'Programmes', value: '04', note: 'Axes structurants du travail' },
      { label: 'Formats', value: '06', note: 'Publications, audio, événements et plus' },
      { label: 'Positionnement', value: 'Public', note: 'Travail tourné vers le débat public' },
    ],
    asideTitle: 'Notre méthode',
    asideText:
      'Nous cherchons à produire des travaux rigoureux, lisibles et utiles aux décideurs, aux journalistes, aux chercheurs et aux acteurs civiques.',
    cards: [
      {
        eyebrow: 'Mission',
        title: 'Produire des analyses robustes et accessibles',
        description:
          'Nos publications visent à éclairer la décision publique sans diluer la complexité des enjeux économiques, énergétiques et géopolitiques.',
      },
      {
        eyebrow: 'Méthode',
        title: 'Articuler recherche, débat et circulation des idées',
        description:
          'Notre travail articule publications, rencontres, expertises et veille afin de relier recherche et débat public.',
      },
      {
        eyebrow: 'Engagement',
        title: 'Créer un espace de référence dans le débat public',
        description:
          'Nous voulons un institut identifiable, utile, lisible et crédible, capable de lier expertise et engagement civique sans tomber dans le militantisme brouillon.',
      },
    ],
    sidePanels: [
      {
        eyebrow: 'Standards',
        title: 'Ce qui nous distingue',
        tone: 'blue',
        items: [
          'Une voix indépendante, lisible et ancrée dans le débat public.',
          'Des travaux reliés aux auteurs, aux thèmes et aux rendez-vous publics.',
          'Une lecture claire des travaux, des personnes et des rendez-vous.',
        ],
      },
      {
        eyebrow: 'Suite',
        title: 'Repères institutionnels',
        items: [
          'Une gouvernance lisible et des principes d’indépendance affirmés.',
          'Une présentation plus détaillée des programmes, des équipes et de la méthode.',
          'Un lien constant entre analyse, débat public et circulation des idées.',
        ],
      },
    ],
  },
}













