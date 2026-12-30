import { useState, type ReactNode } from 'react'
import { Button, type ButtonProps } from './Button'
import styles from './ConfirmButton.module.css'
import { Stack } from './layout'

type ConfirmButtonProps = Omit<ButtonProps, 'onClick'> & {
  message: string
  onConfirm: () => void
}

type ConfirmDialogProps = {
  message: string
  onConfirm: () => void
  onClose: () => void
  confirmLabel?: string
  variant?: ButtonProps['variant']
  children?: ReactNode
}

function openModal(dialog: HTMLDialogElement | null) {
  dialog?.showModal()
}

/** A question to answer before going on, with optional extra content under the message. */
export function ConfirmDialog({ message, onConfirm, onClose, confirmLabel = 'تأكيد', variant = 'primary', children }: ConfirmDialogProps) {
  return (
    <dialog ref={openModal} className={styles.dialog} aria-label={message} onClose={onClose}>
      <p className={styles.message}>{message}</p>
      <Stack gap={3}>
        {children}
        <Stack direction="row" gap={2}>
          <Button
            variant={variant}
            onClick={(event) => {
              event.currentTarget.closest('dialog')?.close()
              onConfirm()
            }}
          >
            {confirmLabel}
          </Button>
          <Button variant="secondary" onClick={(event) => event.currentTarget.closest('dialog')?.close()}>
            تراجع
          </Button>
        </Stack>
      </Stack>
    </dialog>
  )
}

/** A button that asks before it acts, in a dialog of the site's own design. */
export function ConfirmButton({ message, onConfirm, variant = 'danger', ...props }: ConfirmButtonProps) {
  const [isOpen, setIsOpen] = useState(false)

  return (
    <>
      <Button variant={variant} {...props} onClick={() => setIsOpen(true)} />
      {isOpen && <ConfirmDialog message={message} variant={variant === 'danger' ? 'danger' : 'primary'} onConfirm={onConfirm} onClose={() => setIsOpen(false)} />}
    </>
  )
}
