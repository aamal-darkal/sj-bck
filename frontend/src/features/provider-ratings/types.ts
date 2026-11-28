export type ServiceRatingSummary = {
  service_id: number
  service_name: string
  avg_rating: string | null
  ratings_count: number
  stars_distribution: { stars: number; count: number }[]
}
