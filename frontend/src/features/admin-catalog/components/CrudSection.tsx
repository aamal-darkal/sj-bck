import type { UseMutationResult, UseQueryResult } from '@tanstack/react-query'
import { useRef, useState, type ReactNode } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, ConfirmButton, Pagination, QueryState, Stack, Table, type Column } from '../../../shared/ui'
import { usePagedList } from '../hooks/usePagedList'
import { TableWithForm } from './TableWithForm'

type CrudSectionProps<T extends { id: number }> = {
  query: UseQueryResult<T[]>
  columns: Column<T>[]
  emptyMessage: string
  /** Renders the create form (item null) or the edit form; call done() after saving or to cancel editing. */
  renderForm: (item: T | null, done: () => void) => ReactNode
  remove?: UseMutationResult<void, Error, T>
}

const noItems: never[] = []

/** A catalog table with one small form that creates a record, or edits the selected one. */
export function CrudSection<T extends { id: number }>({ query, columns, emptyMessage, renderForm, remove }: CrudSectionProps<T>) {
  const [editing, setEditing] = useState<T | null>(null)
  const formRef = useRef<HTMLDivElement>(null)
  const { rows, meta, goToPage } = usePagedList(query.data ?? noItems)

  const showForm = (item: T | null) => {
    setEditing(item)
    formRef.current?.scrollIntoView?.({ block: 'nearest' })
  }

  const actions: Column<T> = {
    header: 'الإجراءات',
    cell: (item) => (
      <Stack direction="row" gap={2}>
        <Button variant="secondary" onClick={() => showForm(item)}>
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
    <TableWithForm
      formRef={formRef}
      isEditing={editing !== null}
      onAdd={() => showForm(null)}
      form={<div key={editing?.id ?? 'new'}>{renderForm(editing, () => setEditing(null))}</div>}
    >
      {remove?.isError && <Alert tone="danger">{errorMessage(remove.error)}</Alert>}
      <QueryState isPending={query.isPending} error={query.error} isEmpty={meta.total === 0} emptyMessage={emptyMessage}>
        <Table columns={[...columns, actions]} rows={rows} rowKey={(item) => item.id} />
        <Pagination meta={meta} onPageChange={goToPage} />
      </QueryState>
    </TableWithForm>
  )
}
