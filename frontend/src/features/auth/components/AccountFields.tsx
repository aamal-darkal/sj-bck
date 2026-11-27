import type { FieldErrors, FieldValues, Path, UseFormRegister } from 'react-hook-form'
import { TextField } from '../../../shared/ui'

export type AccountFieldValues = {
  name: string
  email: string
  password: string
  password_confirmation: string
}

type AccountFieldsProps<T extends FieldValues> = {
  register: UseFormRegister<T>
  errors: FieldErrors<AccountFieldValues>
}

/** Name, email and password fields shared by the tourist and provider sign-up forms. */
export function AccountFields<T extends AccountFieldValues>({ register, errors }: AccountFieldsProps<T>) {
  const field = (name: keyof AccountFieldValues) => register(name as Path<T>)

  return (
    <>
      <TextField label="الاسم" autoComplete="name" error={errors.name?.message} {...field('name')} />
      <TextField label="البريد الإلكتروني" type="email" autoComplete="email" error={errors.email?.message} {...field('email')} />
      <TextField
        label="كلمة المرور"
        type="password"
        autoComplete="new-password"
        hint="8 أحرف على الأقل، تتضمن حروفاً وأرقاماً."
        error={errors.password?.message}
        {...field('password')}
      />
      <TextField
        label="تأكيد كلمة المرور"
        type="password"
        autoComplete="new-password"
        error={errors.password_confirmation?.message}
        {...field('password_confirmation')}
      />
    </>
  )
}
