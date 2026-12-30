import type { Plan, PlanItem } from './types'

const storageKey = (planId: number) => `anchor-notice-hidden-${planId}`

/** Storage may be unavailable (private mode); the notice then simply shows again. */
function isHidden(planId: number): boolean {
  try {
    return localStorage.getItem(storageKey(planId)) !== null
  } catch {
    return false
  }
}

export function hideAnchorNotice(planId: number) {
  try {
    localStorage.setItem(storageKey(planId), '1')
  } catch {
    // The choice is not remembered.
  }
}

/** The advice shown before the plan's first booking when it is not its chosen entity; null when there is nothing to say. */
export function anchorNotice(plan: Plan, item: PlanItem): string | null {
  const anchor = plan.anchor_service

  if (plan.trip_type === 'tourism' || !anchor || plan.has_booked_service || item.service?.id === anchor.id || isHidden(plan.id)) {
    return null
  }

  return anchor.bookable
    ? `ننصحك بحجز الخدمة الأساسية «${anchor.name}» وانتظار تأكيدها قبل حجز بقية خدمات الرحلة. هل تريد المتابعة؟`
    : `الخدمة الأساسية «${anchor.name}» لا تُحجز عبر المنصة. ننصحك بحجزها لدى المزوّد مباشرة قبل بقية خدمات الرحلة. هل تريد المتابعة؟`
}
