import type { ReactNode } from 'react'
import styles from './Table.module.css'

export type Column<T> = {
  header: string
  cell: (row: T) => ReactNode
  /** Keeps the value on one line, e.g. a date; the table scrolls inside its box when it gets too wide. */
  nowrap?: boolean
}

type TableProps<T> = {
  columns: Column<T>[]
  rows: T[]
  rowKey: (row: T) => string | number
  caption?: string
}

/** A plain data table; it scrolls inside its own box on narrow screens so the page never scrolls sideways. */
export function Table<T>({ columns, rows, rowKey, caption }: TableProps<T>) {
  return (
    <div className={styles.wrapper}>
      <table className={styles.table}>
        {caption && <caption className={styles.caption}>{caption}</caption>}
        <thead>
          <tr>
            {columns.map((column) => (
              <th key={column.header} scope="col">
                {column.header}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((row) => (
            <tr key={rowKey(row)}>
              {columns.map((column) => (
                <td key={column.header} className={column.nowrap ? styles.nowrap : undefined}>{column.cell(row)}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
