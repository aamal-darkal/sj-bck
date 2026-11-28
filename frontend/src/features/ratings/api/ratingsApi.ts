import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import { targetPath, type OwnRating, type PublicRating, type RatingInput, type RatingTarget } from '../types'

export const ratingsApi = {
  async list(target: RatingTarget, page: number): Promise<Paginated<PublicRating>> {
    const { data } = await api.get<Paginated<PublicRating>>(`${targetPath(target)}/ratings`, { params: { page } })
    return data
  },
  async mine(target: RatingTarget): Promise<OwnRating | null> {
    const { data } = await api.get<Resource<OwnRating | null>>(`${targetPath(target)}/my-rating`)
    return data.data
  },
  async save(target: RatingTarget, input: RatingInput): Promise<OwnRating> {
    const { data } = await api.put<Resource<OwnRating>>(`${targetPath(target)}/my-rating`, input)
    return data.data
  },
  async remove(target: RatingTarget): Promise<void> {
    await api.delete(`${targetPath(target)}/my-rating`)
  },
}
