import { useState } from 'react'
import type { PaginationMeta } from '../../../shared/api/types'

/** Splits a list the API returns whole into pages; a newly added record opens its own page. */
export function usePagedList<T extends { id: number }>(items: T[], perPage = 10) {
  const [page, setPage] = useState(1)
  const [known, setKnown] = useState(items)

  if (known !== items) {
    setKnown(items)
    const knownIds = new Set(known.map((item) => item.id))
    const added = items.filter((item) => !knownIds.has(item.id))

    if (known.length > 0 && added.length === 1 && items.length === known.length + 1) {
      setPage(Math.floor(items.indexOf(added[0]) / perPage) + 1)
    }
  }

  const lastPage = Math.max(1, Math.ceil(items.length / perPage))
  const currentPage = Math.min(page, lastPage)
  const meta: PaginationMeta = { current_page: currentPage, last_page: lastPage, per_page: perPage, total: items.length }

  return { rows: items.slice((currentPage - 1) * perPage, currentPage * perPage), meta, goToPage: setPage }
}
