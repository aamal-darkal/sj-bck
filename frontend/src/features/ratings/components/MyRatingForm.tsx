import { errorMessage } from '../../../shared/api/ApiError'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, SelectField, Stack, TextAreaField } from '../../../shared/ui'
import { useDeleteMyRating, useMyRating, useMyRatingForm } from '../hooks/useRatings'
import type { OwnRating, RatingTarget } from '../types'

const starOptions = [5, 4, 3, 2, 1].map((stars) => ({ value: String(stars), label: `${'★'.repeat(stars)} (${stars})` }))

/** The tourist's own rating: add it, edit it or delete it. */
export function MyRatingForm({ target }: { target: RatingTarget }) {
  const mine = useMyRating(target)

  if (mine.isPending) {
    return null
  }

  return <RatingForm target={target} current={mine.data ?? null} />
}

function RatingForm({ target, current }: { target: RatingTarget; current: OwnRating | null }) {
  const { form, submit, isPending } = useMyRatingForm(target, current)
  const remove = useDeleteMyRating(target)
  const { errors } = form.formState

  return (
    <Card>
      <form onSubmit={submit} noValidate aria-label="تقييمك">
        <Stack gap={3}>
          <h3>تقييمك</h3>
          {current?.hidden_by_admin && (
            <Alert tone="warning">أخفى المدير تعليقك، فلا يظهر لغيرك. يبقى مخفياً حتى لو عدّلته، إلى أن يراجعه المدير.</Alert>
          )}
          <FormRootError errors={errors} />
          {remove.isError && <Alert tone="danger">{errorMessage(remove.error)}</Alert>}
          <SelectField label="عدد النجوم" placeholder="اختر" options={starOptions} error={errors.stars?.message} {...form.register('stars')} />
          <TextAreaField label="تعليقك (اختياري)" rows={3} maxLength={1000} error={errors.comment?.message} {...form.register('comment')} />
          <Stack direction="row" gap={2}>
            <Button type="submit" loading={isPending}>
              {current ? 'حفظ التعديل' : 'إرسال التقييم'}
            </Button>
            {current && (
              <Button variant="danger" loading={remove.isPending} onClick={() => window.confirm('حذف تقييمك؟') && remove.mutate()}>
                حذف تقييمي
              </Button>
            )}
          </Stack>
        </Stack>
      </form>
    </Card>
  )
}
