export type Resource<T> = {
  data: T
}

export type PaginationMeta = {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export type Paginated<T> = {
  data: T[]
  meta: PaginationMeta
}
