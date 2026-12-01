function hashSeed(seed = '') {
  return String(seed)
    .split('')
    .reduce((total, character) => total + character.charCodeAt(0), 0)
}

export function pickMedia(list, seed) {
  if (!Array.isArray(list) || list.length === 0) {
    return null
  }

  const index = typeof seed === 'number' ? seed : hashSeed(seed)
  return list[index % list.length]
}

export const pageMedia = {
  home: {
    watch: {
      economy: {
        type: 'video',
        src: '/images/think-tank/home/watch-city.webm',
        poster: '/images/think-tank/rabat-city.jpg',
        alt: 'City activity and economic life',
      },
      politics: {
        type: 'image',
        src: '/images/think-tank/briefing-room.jpg',
        alt: 'Public policy discussion and institutional briefing',
      },
      social: {
        type: 'image',
        src: '/images/think-tank/experts/business-man.jpg',
        alt: 'Social issues and civic actors',
      },
      environment: {
        type: 'image',
        src: '/images/think-tank/tarfaya-wind-farm.jpg',
        alt: 'Environmental transition and wind power',
      },
    },
    latest: {
      feature: '/images/think-tank/briefing-room.jpg',
      list: [
        '/images/think-tank/tangier-port.jpg',
        '/images/think-tank/server-room.jpg',
        '/images/think-tank/rabat-city.jpg',
        '/images/think-tank/experts/man-speaking.jpg',
        '/images/think-tank/briefing-room.jpg',
      ],
    },
    events: [
      '/images/think-tank/briefing-room.jpg',
      '/images/think-tank/events/auditorium.jpg',
      '/images/think-tank/rabat-city.jpg',
    ],
  },
  reports: {
    hero: {
      type: 'video',
      src: '/images/think-tank/videos/reports-hero.mp4',
      poster: '/images/think-tank/reports/main-reading-room.jpg',
      alt: 'Main reading room',
      caption: 'A calm editorial frame for reports and analysis.',
    },
    list: [
      '/images/think-tank/reports/reading-room.jpg',
      '/images/think-tank/reports/congressional-reading-room.jpg',
      '/images/think-tank/reports/wellcome-reading-room.jpg',
      '/images/think-tank/reports/main-reading-room.jpg',
    ],
  },
  events: {
    hero: {
      type: 'video',
      src: '/images/think-tank/videos/events-hero.mp4',
      poster: '/images/think-tank/briefing-room.jpg',
      alt: 'Briefing room',
      caption: 'The agenda should feel like a real public encounter.',
    },
    list: [
      '/images/think-tank/events/auditorium.jpg',
      '/images/think-tank/rabat-city.jpg',
      '/images/think-tank/briefing-room.jpg',
    ],
    detail: {
      src: '/images/think-tank/events/auditorium.jpg',
      alt: 'Auditorium and public event',
      caption: 'An event page should feel anchored in exchange and public discussion.',
    },
  },
  experts: {
    hero: {
      type: 'video',
      src: '/images/think-tank/videos/experts-hero.mp4',
      poster: '/images/think-tank/expert-roundtable.jpg',
      alt: 'Expert portrait',
      caption: 'Profiles should feel embodied, not abstract.',
    },
    list: [
      '/images/think-tank/experts/expert-entrepreneur-lagos.jpg',
      '/images/think-tank/experts/expert-speaking-stage-man.jpg',
      '/images/think-tank/experts/expert-speaking-stage-woman.jpg',
      '/images/think-tank/expert-roundtable.jpg',
      '/images/think-tank/briefing-room.jpg',
      '/images/think-tank/conference-hall.jpg',
    ],
  },
  assistant: {
    hero: {
      type: 'video',
      src: '/images/think-tank/videos/assistant-hero.mp4',
      poster: '/images/think-tank/server-room.jpg',
      alt: 'Data center hallway',
      caption: 'A technological backdrop for guided research.',
    },
  },
  search: {
    hero: {
      type: 'video',
      src: '/images/think-tank/videos/assistant-hero.mp4',
      poster: '/images/think-tank/server-room.jpg',
      alt: 'Data center hallway',
      caption: 'A transversal entry point across the site corpus.',
    },
  },
}

const watchAliases = {
  economie: 'economy',
  politique: 'politics',
  social: 'social',
  environnement: 'environment',
}

export function resolveWatchMedia(topic, index = 0) {
  const normalizedTopic = String(topic).trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
  const normalized = watchAliases[normalizedTopic] ?? null

  if (normalized && pageMedia.home.watch[normalized]) {
    return pageMedia.home.watch[normalized]
  }

  return pickMedia(Object.values(pageMedia.home.watch), index)
}
