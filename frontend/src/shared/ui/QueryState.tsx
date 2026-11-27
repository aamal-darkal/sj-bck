import type { ReactNode } from 'react'
import { errorMessage } from '../api/ApiError'
import { Alert } from './Alert'

type QueryStateProps = {
  isPending: boolean
  error: unknown
  isEmpty?: boolean
  emptyMessage?: string
  children: ReactNode
}

/** Shows loading, error or empty states for a query, otherwise its content. */
export function QueryState({ isPending, error, isEmpty = false, emptyMessage = 'لا توجد بيانات.', children }: QueryStateProps) {
  if (isPending) {
    return <p role="status">جارٍ التحميل…</p>
  }

  if (error) {
    return <Alert tone="danger">{errorMessage(error)}</Alert>
  }

  if (isEmpty) {
    return <Alert>{emptyMessage}</Alert>
  }

  return <>{children}</>
}
