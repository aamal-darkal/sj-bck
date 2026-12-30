import { useState } from 'react'
import { CheckboxField, ConfirmDialog } from '../../../shared/ui'
import { hideAnchorNotice } from '../anchorNotice'

type AnchorNoticeDialogProps = {
  planId: number
  message: string
  onContinue: () => void
  onClose: () => void
}

/** Advises booking the chosen entity first; the tourist can always go on. */
export function AnchorNoticeDialog({ planId, message, onContinue, onClose }: AnchorNoticeDialogProps) {
  const [isHidden, setIsHidden] = useState(false)

  function handleContinue() {
    if (isHidden) {
      hideAnchorNotice(planId)
    }

    onContinue()
  }

  return (
    <ConfirmDialog message={message} confirmLabel="متابعة" onConfirm={handleContinue} onClose={onClose}>
      <CheckboxField label="لا تذكّرني مجدداً في هذه الخطة" checked={isHidden} onChange={(event) => setIsHidden(event.target.checked)} />
    </ConfirmDialog>
  )
}
