export function buildAssistantLink(seed) {
  return {
    to: '/assistant',
    state: {
      assistantSeed: seed && typeof seed === 'object' ? seed : null,
    },
  }
}
