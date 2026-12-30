import { Button, LinkButton, Stack } from '../../../shared/ui'

/** The optional second step of a new medical or educational plan. */
export function PlacesStep({ onAdd }: { onAdd: () => void }) {
  return (
    <section aria-label="الخطوة 2 من 2">
      <Stack gap={3}>
        <h2>الخطوة 2 من 2: الأماكن السياحية (اختياري)</h2>
        <p>هل تريد إضافة أماكن سياحية أو خدمات أخرى إلى رحلتك؟ يمكنك إضافتها لاحقاً أيضاً.</p>
        <Stack direction="row" gap={2}>
          <Button onClick={onAdd}>إضافة أماكن سياحية</Button>
          <LinkButton to="/plans" variant="secondary">
            إنهاء
          </LinkButton>
        </Stack>
      </Stack>
    </section>
  )
}
