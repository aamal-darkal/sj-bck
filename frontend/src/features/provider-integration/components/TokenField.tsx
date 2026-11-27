import type { ComponentPropsWithRef } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, ConfirmButton, Stack, TextField } from '../../../shared/ui'

function PencilIcon() {
  return (
    <svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d="M12 20h9" />
      <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
    </svg>
  )
}

type TokenFieldProps = {
  hasToken: boolean
  isNew: boolean
  showsField: boolean
  error?: string
  input: ComponentPropsWithRef<'input'>
  onEdit: () => void
  onCancelEdit: () => void
  onRemove: () => void
  isRemoving: boolean
  removeError: unknown
}

/**
 * The saved token is never shown. A pencil opens an empty field to replace it, and a separate button removes it
 * after confirmation; leaving the field closed or empty keeps the saved token.
 */
export function TokenField({ hasToken, isNew, showsField, error, input, onEdit, onCancelEdit, onRemove, isRemoving, removeError }: TokenFieldProps) {
  return (
    <fieldset>
      <legend>رمز المصادقة</legend>
      <Stack gap={2}>
        {removeError ? <Alert tone="danger">{errorMessage(removeError)}</Alert> : null}
        {hasToken && (
          <Stack direction="row" gap={2} align="center">
            <Badge tone="success">الرمز محفوظ</Badge>
            {!showsField && (
              <Button variant="secondary" aria-label="تغيير رمز المصادقة" title="تغيير رمز المصادقة" onClick={onEdit}>
                <PencilIcon />
              </Button>
            )}
            <ConfirmButton
              loading={isRemoving}
              message="إزالة رمز المصادقة المحفوظ؟ سترسل المنصة طلبات الحجز دون رمز حتى تضيف رمزاً جديداً."
              onConfirm={() => onRemove()}
            >
              إزالة الرمز
            </ConfirmButton>
          </Stack>
        )}
        {!hasToken && !isNew && (
          <Alert tone="warning">
            لا يوجد رمز مصادقة محفوظ، لذلك تُرسل المنصة طلبات الحجز دون مصادقة. أضف رمزاً إن كان نظامك يطلبه، وشغّل «اختبار الاتصال» للتأكد من أنه يقبل الطلبات.
          </Alert>
        )}
        {showsField && (
          <Stack direction="row" gap={2} align="end">
            <TextField
              label={hasToken ? 'رمز جديد' : 'الرمز (اختياري)'}
              type="password"
              autoComplete="off"
              dir="ltr"
              hint={hasToken ? 'يحلّ محل الرمز المحفوظ عند الحفظ.' : 'يُرسل في ترويسة Authorization: Bearer، ويُحفظ مشفّراً ولا يُعرض مجدداً. اتركه فارغاً إن كان نظامك لا يطلب مصادقة.'}
              error={error}
              {...input}
            />
            {hasToken && (
              <Button variant="secondary" onClick={onCancelEdit}>
                إبقاء الرمز المحفوظ
              </Button>
            )}
          </Stack>
        )}
      </Stack>
    </fieldset>
  )
}
