import { useState } from 'react'
import { TreatmentPhases } from '../../../shared/activity/TreatmentPhases'
import { errorMessage, isApiError } from '../../../shared/api/ApiError'
import { Alert, Button, ConfirmButton, SelectField, Stack, TextField } from '../../../shared/ui'
import { useAnchorServices, useRemoveAnchor, useSetAnchor } from '../hooks/usePlans'
import { needsAnchor, type Plan } from '../types'

export function AnchorPicker({ plan, onBook }: { plan: Plan; onBook: () => void }) {
  const [search, setSearch] = useState('')
  const [serviceId, setServiceId] = useState('')
  const [treatmentDay, setTreatmentDay] = useState(plan.treatment_day ? String(plan.treatment_day) : '')
  const services = useAnchorServices(plan, search)
  const setAnchor = useSetAnchor(plan)
  const removeAnchor = useRemoveAnchor(plan)
  const anchor = plan.anchor_service
  const isMedical = plan.trip_type === 'medical'
  const days = Array.from({ length: plan.duration_days }, (_, index) => ({ value: index + 1, label: `اليوم ${index + 1}` }))
  // Changing only the treatment day keeps the chosen service.
  const chosenId = Number(serviceId) || (isMedical ? anchor?.id : undefined)
  // The treatment of the service being chosen, otherwise of the current one.
  const treatment = (serviceId ? services.data?.find((service) => service.id === chosenId) : anchor)?.treatment_phases ?? []
  const error = setAnchor.error ?? removeAnchor.error
  const fieldErrors = isApiError(setAnchor.error) ? setAnchor.error.fieldErrors : {}

  function handleChoose() {
    if (chosenId) {
      setAnchor.mutate({ service_id: chosenId, treatment_day: isMedical ? Number(treatmentDay) : null }, { onSuccess: () => setServiceId('') })
    }
  }

  return (
    <section aria-label="الخدمة الأساسية">
      <Stack gap={3}>
        <h2>{needsAnchor(plan) ? 'الخطوة 1 من 2: الخدمة الأساسية' : 'الخدمة الأساسية'}</h2>
        <p>{isMedical ? 'اختر المشفى أو المركز الذي تُبنى عليه الرحلة، واليوم الذي يبدأ فيه العلاج؛ يُضاف موعده إلى ذلك اليوم.' : 'اختر الجهة التعليمية التي تُبنى عليها الرحلة؛ تُضاف فترات الدراسة إلى الأيام.'}</p>
        {anchor ? (
          <Stack direction="row" gap={2} align="center">
            <strong>
              {anchor.name} — {anchor.provider_name}
            </strong>
            {isMedical && plan.treatment_day && <span>يبدأ العلاج في اليوم {plan.treatment_day}</span>}
            {anchor.bookable && <Button onClick={onBook}>احجز الخدمة الأساسية</Button>}
            <ConfirmButton loading={removeAnchor.isPending} message="إزالة الخدمة الأساسية ومواعيدها من الخطة؟" onConfirm={() => removeAnchor.mutate()}>
              إزالة
            </ConfirmButton>
          </Stack>
        ) : (
          <p>لم تُختر خدمة أساسية بعد. بعد اختيارها يمكنك إضافة أماكن سياحية إن أردت.</p>
        )}
        {error && <Alert tone="danger">{errorMessage(error)}</Alert>}
        <Stack direction="row" gap={3} align="end">
          <TextField label="ابحث عن خدمة أساسية" type="search" value={search} onChange={(event) => setSearch(event.target.value)} />
          <SelectField
            label="الخدمة الأساسية"
            placeholder="اختر"
            error={fieldErrors.service_id}
            value={serviceId}
            onChange={(event) => setServiceId(event.target.value)}
            options={(services.data ?? []).map((service) => ({ value: service.id, label: `${service.name} — ${service.provider_name ?? ''}` }))}
          />
          {isMedical && (
            <SelectField
              label="يوم بدء العلاج"
              placeholder="اختر اليوم"
              error={fieldErrors.treatment_day}
              value={treatmentDay}
              onChange={(event) => setTreatmentDay(event.target.value)}
              options={days}
            />
          )}
          <Button disabled={!chosenId || (isMedical && !treatmentDay)} loading={setAnchor.isPending} onClick={handleChoose}>
            {anchor ? 'تغيير' : 'اختيار'}
          </Button>
        </Stack>
        {isMedical && treatment.length > 0 && (
          <Stack gap={2}>
            <h3>النشاط المسموح خلال العلاج</h3>
            <TreatmentPhases phases={treatment} />
            <p>ننبّهك إذا أضفت إلى خطتك ما يتجاوز النشاط المسموح، ويبقى القرار لك.</p>
          </Stack>
        )}
      </Stack>
    </section>
  )
}
