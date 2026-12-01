const assistantSeedState = { seed: { kind: 'publications', intent: 'discovery' } }

export const primaryHeaderLinks = [
  { label: 'Accueil', to: '/' },
  { label: 'Nora', to: '/assistant', state: assistantSeedState },
  { label: 'Institut', to: '/about' },
]

export const headerMenuGroups = [
  {
    label: 'Explorer',
    items: [
      { label: 'Publications', description: 'Analyses, notes et rapports', to: '/reports' },
      { label: 'Experts', description: 'Chercheurs, specialites et profils', to: '/experts' },
      { label: '\u00C9v\u00E9nements', description: 'Agenda public et rendez-vous', to: '/events' },
    ],
  },
  {
    label: 'Participer',
    items: [
      { label: 'Projets', description: 'Chantiers suivis et trajectoires', to: '/projects' },
      { label: 'Sondages', description: 'Questions ouvertes et resultats', to: '/polls' },
      { label: 'Forum', description: 'Fils publics et discussions', to: '/forum' },
    ],
  },
]

export const footerQuickLinks = [
  { label: 'Recherche globale', to: '/search' },
  { label: 'Nora éditoriale', to: '/assistant', state: assistantSeedState },
]

export const footerColumns = [
  {
    title: 'Explorer',
    links: [
      { label: 'Publications', to: '/reports' },
      { label: 'Experts', to: '/experts' },
      { label: '\u00C9v\u00E9nements', to: '/events' },
    ],
  },
  {
    title: 'Participer',
    links: [
      { label: 'Projets', to: '/projects' },
      { label: 'Sondages', to: '/polls' },
      { label: 'Forum', to: '/forum' },
    ],
  },
  {
    title: 'Acces',
    links: [
      { label: 'Nora éditoriale', to: '/assistant', state: assistantSeedState },
      { label: 'Recherche globale', to: '/search' },
      { label: 'Institut', to: '/about' },
    ],
  },
]
