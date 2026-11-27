import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { Button, Pagination, QueryState, TextField } from '.'
import { ApiError } from '../api/ApiError'

describe('shared ui', () => {
  it('links a field error to its input', () => {
    render(<TextField label="البريد الإلكتروني" error="حقل البريد الإلكتروني مطلوب." />)

    const input = screen.getByLabelText('البريد الإلكتروني')
    expect(input).toHaveAttribute('aria-invalid', 'true')
    expect(input).toHaveAccessibleDescription('حقل البريد الإلكتروني مطلوب.')
  })

  it('disables a loading button', () => {
    render(<Button loading>حفظ</Button>)

    expect(screen.getByRole('button')).toBeDisabled()
  })

  it('moves between pages', async () => {
    const onPageChange = vi.fn()
    render(<Pagination meta={{ current_page: 1, last_page: 3, per_page: 20, total: 50 }} onPageChange={onPageChange} />)

    expect(screen.getByRole('button', { name: 'السابق' })).toBeDisabled()
    await userEvent.click(screen.getByRole('button', { name: 'التالي' }))

    expect(onPageChange).toHaveBeenCalledWith(2)
  })

  it('shows the error message of a failed query', () => {
    render(
      <QueryState isPending={false} error={new ApiError('ليست لديك صلاحية لهذا الإجراء.', 403)}>
        المحتوى
      </QueryState>,
    )

    expect(screen.getByRole('alert')).toHaveTextContent('ليست لديك صلاحية لهذا الإجراء.')
    expect(screen.queryByText('المحتوى')).not.toBeInTheDocument()
  })
})
