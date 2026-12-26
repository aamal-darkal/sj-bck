import { useState } from 'react'
import { Alert, Card, InfoHeading, Stack } from '../../../shared/ui'
import type { GroupTrip } from '../../group-trips/types'
import { GalleryEditor } from '../../provider-profile/components/GalleryEditor'
import { imageProblem, uploadError } from '../../provider-profile/hooks/useProfileImages'
import { useTripImages } from '../hooks/useOfficeGroupTrips'

export function TripImages({ trip }: { trip: GroupTrip }) {
  const { add, remove, reorder } = useTripImages(trip.id)
  const [localProblem, setLocalProblem] = useState<string | null>(null)
  const failure = [add, remove, reorder].find((mutation) => mutation.isError)

  const upload = (files: File[]) => {
    const problem = files.map(imageProblem).find((message) => message !== null) ?? null
    setLocalProblem(problem)

    if (!problem) {
      add.mutate(files)
    }
  }

  return (
    <Card>
      <Stack gap={3}>
        <InfoHeading info="أول صورة تظهر على بطاقة الرحلة. حتى 10 صور بصيغة JPG أو PNG أو WebP، وكل صورة حتى 2 ميغابايت.">
          <h2>صور الرحلة</h2>
        </InfoHeading>
        {localProblem && <Alert tone="danger">{localProblem}</Alert>}
        {failure && <Alert tone="danger">{uploadError(failure.error)}</Alert>}
        <GalleryEditor
          label="صور الرحلة"
          images={trip.images ?? []}
          multiple
          isUploading={add.isPending}
          isReordering={reorder.isPending}
          onAdd={upload}
          onRemove={(id) => remove.mutate(id)}
          onReorder={(ids) => reorder.mutate(ids)}
        />
      </Stack>
    </Card>
  )
}
