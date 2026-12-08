import { useState } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, ConfirmButton, Stack, TextAreaField } from '../../../shared/ui'
import type { GroupTrip } from '../../group-trips/types'
import { useTripActions } from '../hooks/useOfficeGroupTrips'

/** Close or reopen registration, cancel the trip with a reason, or delete it. */
export function TripActions({ trip }: { trip: GroupTrip }) {
  const { setStatus, cancel, remove } = useTripActions(trip)
  const [reason, setReason] = useState('')
  const [cancelling, setCancelling] = useState(false)
  const error = setStatus.error ?? cancel.error ?? remove.error

  if (trip.status === 'cancelled') {
    return null
  }

  return (
    <Stack gap={3}>
      {error && <Alert tone="danger">{errorMessage(error)}</Alert>}
      <Stack direction="row" gap={2}>
        {!trip.has_started && (
          <Button variant="secondary" loading={setStatus.isPending} onClick={() => setStatus.mutate(trip.status === 'closed' ? 'open' : 'closed')}>
            {trip.status === 'closed' ? 'إعادة فتح التسجيل' : 'إغلاق التسجيل'}
          </Button>
        )}
        {!trip.has_started && (
          <Button variant="danger" onClick={() => setCancelling(!cancelling)}>
            إلغاء الرحلة
          </Button>
        )}
        <ConfirmButton loading={remove.isPending} message="حذف هذه الرحلة؟" onConfirm={() => remove.mutate()}>
          حذف الرحلة
        </ConfirmButton>
      </Stack>
      {cancelling && (
        <Stack gap={2}>
          <TextAreaField label="سبب الإلغاء" hint="يصل السبب إلى المسجلين في الرحلة. لا يمكن إلغاء رحلة لها حجوزات فعالة؛ أغلق التسجيل بدلاً من ذلك." value={reason} onChange={(event) => setReason(event.target.value)} />
          <div>
            <Button variant="danger" loading={cancel.isPending} disabled={reason.trim() === ''} onClick={() => cancel.mutate(reason.trim())}>
              تأكيد إلغاء الرحلة
            </Button>
          </div>
        </Stack>
      )}
    </Stack>
  )
}
