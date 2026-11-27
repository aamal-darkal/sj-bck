import { useState } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, Card, ConfirmButton, Page, QueryState, Stack } from '../../../shared/ui'
import { IntegrationForm } from '../components/IntegrationForm'
import { useDeleteIntegration, useIntegration, useTestConnection } from '../hooks/useIntegration'

export function IntegrationPage() {
  const integration = useIntegration()
  const test = useTestConnection()
  const remove = useDeleteIntegration()
  const saved = integration.data ?? null
  const [notice, setNotice] = useState<{ warning: string | null } | null>(null)

  return (
    <Page title="ربط الحجز">
      <Stack gap={4}>
        <p>اربط خدماتك بنظام الحجز لديك: ترسل المنصة طلبات الحجز إليه، وتستعلم عن حالتها، وترسل طلبات الإلغاء. تؤكّد الحجوزات أو ترفضها في نظامك.</p>
        <QueryState isPending={integration.isPending} error={integration.error}>
          <Card>
            <Stack gap={3}>
              {notice && <Alert tone="success">تم حفظ إعدادات ربط الحجز.</Alert>}
              {notice?.warning && <Alert tone="warning">{notice.warning}</Alert>}
              <IntegrationForm key={saved?.updated_at ?? 'new'} integration={saved} onSaved={(warning) => setNotice({ warning })} />
            </Stack>
          </Card>
          {saved && (
            <Card>
              <Stack gap={3}>
                <h2>اختبار الاتصال وإزالة الربط</h2>
                {test.data && <Alert tone={test.data.ok ? 'success' : 'danger'}>{test.data.message}</Alert>}
                {test.isError && <Alert tone="danger">{errorMessage(test.error)}</Alert>}
                {remove.isError && <Alert tone="danger">{errorMessage(remove.error)}</Alert>}
                <Stack direction="row" gap={2}>
                  <Button variant="secondary" loading={test.isPending} onClick={() => test.mutate()}>
                    اختبار الاتصال
                  </Button>
                  <ConfirmButton
                    loading={remove.isPending}
                    message="إزالة ربط الحجز؟ لن يتمكن السياح من حجز خدماتك عبر المنصة."
                    onConfirm={() => remove.mutate()}
                  >
                    إزالة الربط
                  </ConfirmButton>
                </Stack>
              </Stack>
            </Card>
          )}
        </QueryState>
      </Stack>
    </Page>
  )
}
