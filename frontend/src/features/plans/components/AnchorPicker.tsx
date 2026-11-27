import { useState } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, SelectField, Stack, TextField } from '../../../shared/ui'
import { useAnchorServices, useRemoveAnchor, useSetAnchor } from '../hooks/usePlans'
import type { Plan } from '../types'

export function AnchorPicker({ plan, onBook }: { plan: Plan; onBook: () => void }) {
  const [search, setSearch] = useState('')
  const [serviceId, setServiceId] = useState('')
  const services = useAnchorServices(plan, search)
  const setAnchor = useSetAnchor(plan)
  const removeAnchor = useRemoveAnchor(plan)
  const anchor = plan.anchor_service
  const error = setAnchor.error ?? removeAnchor.error

  return (
    <section aria-label="الخدمة الأساسية">
      <Stack gap={3}>
        <h2>الخدمة الأساسية</h2>
        <p>{plan.trip_type === 'medical' ? 'اختر المشفى أو المركز الذي تُبنى عليه الرحلة؛ تُضاف مواعيده إلى الأيام.' : 'اختر الجهة التعليمية التي تُبنى عليها الرحلة؛ تُضاف فترات الدراسة إلى الأيام.'}</p>
        {anchor ? (
          <Stack direction="row" gap={2} align="center">
            <strong>
              {anchor.name} — {anchor.provider_name}
            </strong>
            {anchor.bookable && <Button onClick={onBook}>احجز الخدمة الأساسية</Button>}
            <Button variant="danger" loading={removeAnchor.isPending} onClick={() => window.confirm('إزالة الخدمة الأساسية ومواعيدها من الخطة؟') && removeAnchor.mutate()}>
              إزالة
            </Button>
          </Stack>
        ) : (
          <p>لم تُختر خدمة أساسية بعد.</p>
        )}
        {error && <Alert tone="danger">{errorMessage(error)}</Alert>}
        <Stack direction="row" gap={3} align="end">
          <TextField label="ابحث عن خدمة أساسية" type="search" value={search} onChange={(event) => setSearch(event.target.value)} />
          <SelectField
            label="الخدمة الأساسية"
            placeholder="اختر"
            value={serviceId}
            onChange={(event) => setServiceId(event.target.value)}
            options={(services.data ?? []).map((service) => ({ value: service.id, label: `${service.name} — ${service.provider_name ?? ''}` }))}
          />
          <Button disabled={!serviceId} loading={setAnchor.isPending} onClick={() => setAnchor.mutate(Number(serviceId), { onSuccess: () => setServiceId('') })}>
            {anchor ? 'تغيير' : 'اختيار'}
          </Button>
        </Stack>
      </Stack>
    </section>
  )
}
