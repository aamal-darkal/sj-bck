import { useState } from 'react'
import { Button, type ButtonProps } from './Button'
import styles from './ConfirmButton.module.css'
import { Stack } from './layout'

type ConfirmButtonProps = Omit<ButtonProps, 'onClick'> & {
  message: string
  onConfirm: () => void
}

function openModal(dialog: HTMLDialogElement | null) {
  dialog?.showModal()
}

/** A button that asks before it acts, in a dialog of the site's own design. */
export function ConfirmButton({ message, onConfirm, variant = 'danger', ...props }: ConfirmButtonProps) {
  const [isOpen, setIsOpen] = useState(false)

  return (
    <>
      <Button variant={variant} {...props} onClick={() => setIsOpen(true)} />
      {isOpen && (
        <dialog ref={openModal} className={styles.dialog} aria-label={message} onClose={() => setIsOpen(false)}>
          <p className={styles.message}>{message}</p>
          <Stack direction="row" gap={2}>
            <Button
              variant={variant === 'danger' ? 'danger' : 'primary'}
              onClick={(event) => {
                event.currentTarget.closest('dialog')?.close()
                onConfirm()
              }}
            >
              تأكيد
            </Button>
            <Button variant="secondary" onClick={(event) => event.currentTarget.closest('dialog')?.close()}>
              تراجع
            </Button>
          </Stack>
        </dialog>
      )}
    </>
  )
}
