const defaultMeta = {
  total: 0,
  perPage: 0,
  currentPage: 1,
  lastPage: 1,
}

export function normalizePaginatedResponse(payload, mapItem) {
  return {
    items: Array.isArray(payload?.data) ? payload.data.map(mapItem) : [],
    meta: {
      total: payload?.meta?.total ?? defaultMeta.total,
      perPage: payload?.meta?.per_page ?? defaultMeta.perPage,
      currentPage: payload?.meta?.current_page ?? defaultMeta.currentPage,
      lastPage: payload?.meta?.last_page ?? defaultMeta.lastPage,
    },
  }
}