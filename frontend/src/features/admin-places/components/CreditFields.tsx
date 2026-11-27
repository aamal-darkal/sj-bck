import type { FieldErrors, UseFormRegister } from 'react-hook-form'
import { Stack, TextField } from '../../../shared/ui'
import type { CreditsValues } from '../schemas'

type CreditFieldsProps = {
  register: UseFormRegister<CreditsValues>
  errors: FieldErrors<CreditsValues>
}

export function CreditFields({ register, errors }: CreditFieldsProps) {
  return (
    <Stack direction="row" gap={3} align="start">
      <TextField label="صاحب الصورة" hint="مثل: Smart Journey team" error={errors.author?.message} {...register('author')} />
      <TextField label="الترخيص" hint="مثل: CC BY 4.0" dir="ltr" error={errors.license?.message} {...register('license')} />
      <TextField label="رابط الترخيص (اختياري)" dir="ltr" error={errors.license_url?.message} {...register('license_url')} />
      <TextField label="رابط المصدر (اختياري)" dir="ltr" error={errors.source_url?.message} {...register('source_url')} />
    </Stack>
  )
}
