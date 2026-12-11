import { useState } from 'react'
import { Link } from 'react-router'
import { Alert, Button, Card, Stack } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import type { ComplaintSubject } from '../types'
import { ComplaintForm } from './ComplaintForm'

/** The complaint button and form of a public page, for verified tourists. */
export function ComplaintSection({ service, provider }: { service?: ComplaintSubject; provider?: ComplaintSubject }) {
  const { user } = useAuth()
  const [state, setState] = useState<'closed' | 'open' | 'sent'>('closed')

  if (user?.role !== 'tourist' || !user.email_verified) {
    return null
  }

  return (
    <Card>
      {state === 'open' ? (
        <ComplaintForm service={service} provider={provider} onFiled={() => setState('sent')} onCancel={() => setState('closed')} />
      ) : (
        <Stack gap={3}>
          {state === 'sent' && (
            <Alert tone="success">
              وصلت شكواك إلى إدارة المنصة. تابع ردّها في <Link to="/complaints">شكاواي</Link>.
            </Alert>
          )}
          <Stack direction="row">
            <Button variant="secondary" onClick={() => setState('open')}>
              تقديم شكوى
            </Button>
          </Stack>
        </Stack>
      )}
    </Card>
  )
}
