import { Page, Pagination, QueryState, SelectField, Stack, Table, type Column } from '../../../shared/ui'
import { useRecords } from '../hooks/useRecords'

type Filter = { name: string; label: string; options: Record<string, string> }

type RecordsPageProps<T> = {
  title: string
  resource: Parameters<typeof useRecords>[0]
  filters: Filter[]
  columns: Column<T>[]
}

/** The shared layout of the admin lists: filters beside the title, then the table. */
export function RecordsPage<T extends { id: number }>({ title, resource, filters, columns }: RecordsPageProps<T>) {
  const { query, filters: values, filterBy, goToPage } = useRecords<T>(resource)
  const rows = query.data?.data ?? []

  return (
    <Page
      title={title}
      actions={
        <Stack direction="row" gap={3}>
          {filters.map(({ name, label, options }) => (
            <SelectField
              key={name}
              label={label}
              inlineLabel
              placeholder="الكل"
              value={values[name] ?? ''}
              onChange={(event) => filterBy(name, event.target.value)}
              options={Object.entries(options).map(([value, text]) => ({ value, label: text }))}
            />
          ))}
        </Stack>
      }
    >
      <QueryState isPending={query.isPending} error={query.error} isEmpty={rows.length === 0} emptyMessage="لا توجد نتائج.">
        <Table columns={columns} rows={rows} rowKey={(row) => row.id} />
        {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
      </QueryState>
    </Page>
  )
}
