import { Button, Stack } from '../../../shared/ui'

type FormActionsProps = {
  isEditing: boolean
  isPending: boolean
  onCancel?: () => void
}

export function FormActions({ isEditing, isPending, onCancel }: FormActionsProps) {
  return (
    <Stack direction="row" gap={2}>
      <Button type="submit" loading={isPending}>
        {isEditing ? 'حفظ التعديل' : 'إضافة'}
      </Button>
      {isEditing && onCancel && (
        <Button variant="secondary" onClick={onCancel}>
          إلغاء
        </Button>
      )}
    </Stack>
  )
}
