import type { UseMutationResult, UseQueryResult } from '@tanstack/react-query'
import { useState, type ReactNode } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, Card, ConfirmButton, QueryState, Stack, Table, type Column } from '../../../shared/ui'

type CrudSectionProps<T extends { id: number }> = {
  query: UseQueryResult<T[]>
  columns: Column<T>[]
  emptyMessage: string
  /** Renders the create form (item null) or the edit form; call done() after saving or to cancel editing. */
  renderForm: (item: T | null, done: () => void) => ReactNode
  remove?: UseMutationResult<void, Error, T>
}

/** A catalog list with one form on top that creates a record, or edits the selected one. */
export function CrudSection<T extends { id: number }>({ query, columns, emptyMessage, renderForm, remove }: CrudSectionProps<T>) {
  const [editing, setEditing] = useState<T | null>(null)
  const items = query.data ?? []

  const actions: Column<T> = {
    header: 'الإجراءات',
    cell: (item) => (
      <Stack direction="row" gap={2}>
        <Button variant="secondary" onClick={() => setEditing(item)}>
          تعديل
        </Button>
        {remove && (
          <ConfirmButton
            loading={remove.isPending && remove.variables?.id === item.id}
            message="هل تريد الحذف؟"
            onConfirm={() => remove.mutate(item)}
          >
            حذف
          </ConfirmButton>
        )}
      </Stack>
    ),
  }

  return (
    <Stack>
      <Card>
        <div key={editing?.id ?? 'new'}>{renderForm(editing, () => setEditing(null))}</div>
      </Card>
      {remove?.isError && <Alert tone="danger">{errorMessage(remove.error)}</Alert>}
      <QueryState isPending={query.isPending} error={query.error} isEmpty={items.length === 0} emptyMessage={emptyMessage}>
        <Table columns={[...columns, actions]} rows={items} rowKey={(item) => item.id} />
      </QueryState>
    </Stack>
  )
}
