import { Link } from 'react-router'
import { Card, Pagination, QueryState, Stack } from '../../../shared/ui'
import { formatDate } from '../../../shared/utils/formatDate'
import { formatRating } from '../../../shared/utils/formatRating'
import { useAuth } from '../../auth/hooks/AuthContext'
import { useRatings } from '../hooks/useRatings'
import type { PublicRating, RatingTarget } from '../types'
import { MyRatingForm } from './MyRatingForm'

type RatingsSectionProps = {
  target: RatingTarget
  average: string | null
  count: number
}

/** The average, the tourist's own rating and what other visitors said. */
export function RatingsSection({ target, average, count }: RatingsSectionProps) {
  const { user } = useAuth()
  const { query, goToPage } = useRatings(target)
  const ratings = query.data?.data ?? []

  return (
    <section aria-label="التقييمات">
      <Stack gap={4}>
        <h2>التقييمات</h2>
        <p>{formatRating(average, count)}</p>
        {user?.role === 'tourist' && user.email_verified && <MyRatingForm target={target} />}
        {user?.role === 'tourist' && !user.email_verified && (
          <p>
            <Link to="/verify-email">أكّد بريدك الإلكتروني</Link> لتضيف تقييمك.
          </p>
        )}
        {!user && (
          <p>
            <Link to="/login">سجّل الدخول</Link> لتضيف تقييمك.
          </p>
        )}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={ratings.length === 0} emptyMessage="لا توجد تقييمات بعد.">
          <Stack gap={3}>
            {ratings.map((rating) => (
              <RatingCard key={rating.id} rating={rating} />
            ))}
          </Stack>
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </section>
  )
}

function RatingCard({ rating }: { rating: PublicRating }) {
  return (
    <Card>
      <article aria-label={`تقييم ${rating.author_first_name}`}>
        <Stack gap={2}>
          <Stack direction="row" gap={3} align="center">
            <span aria-label={`${rating.stars} من 5`}>{'★'.repeat(rating.stars)}</span>
            <strong>{rating.author_first_name}</strong>
            <span>{formatDate(rating.created_at.slice(0, 10))}</span>
          </Stack>
          {rating.comment_hidden ? <p>أخفى المدير هذا التعليق.</p> : rating.comment && <p>{rating.comment}</p>}
        </Stack>
      </article>
    </Card>
  )
}
