import { Card, Stack } from '../../../shared/ui'
import { OpeningHours } from '../../places/components/OpeningHours'
import { contactTypeLabels } from '../../provider-profile/types'
import type { ProviderContact, PublicProvider } from '../types'
import styles from './ProviderDetails.module.css'

function contactHref({ type, value }: ProviderContact): string | null {
  switch (type) {
    case 'phone':
      return `tel:${value.replace(/[^+0-9]/g, '')}`
    case 'whatsapp':
      return `https://wa.me/${value.replace(/[^0-9]/g, '')}`
    case 'telegram':
      return value.startsWith('@') ? `https://t.me/${value.slice(1)}` : value.startsWith('https://t.me/') ? value : null
    case 'website':
      return /^https?:\/\//i.test(value) ? value : null
  }
}

/** What the provider publishes about itself: public contacts, working hours and images. */
export function ProviderDetails({ provider, title = provider.business_name }: { provider: PublicProvider; title?: string }) {
  const images = [...(provider.main_image_url ? [provider.main_image_url] : []), ...provider.images.map((image) => image.url)]

  return (
    <section aria-label="مزود الخدمة">
      <Card>
        <Stack gap={3}>
          <h2>{title}</h2>
          {provider.contacts.length > 0 && (
            <ul className={styles.contacts} aria-label="وسائل التواصل">
              {provider.contacts.map((contact) => {
                const href = contactHref(contact)

                return (
                  <li key={`${contact.type}-${contact.value}`}>
                    {contactTypeLabels[contact.type]}:{' '}
                    {href ? (
                      <a href={href} dir="ltr" rel="noreferrer">
                        {contact.value}
                      </a>
                    ) : (
                      <span dir="ltr">{contact.value}</span>
                    )}
                  </li>
                )
              })}
            </ul>
          )}
          {provider.working_hours.length > 0 && <OpeningHours label="ساعات العمل" hours={provider.working_hours} isAlwaysOpen={false} />}
          {images.length > 0 && (
            <ul className={styles.gallery} aria-label="صور المزود">
              {images.map((url, index) => (
                <li key={url}>
                  <img src={url} alt={`${provider.business_name} — صورة ${index + 1}`} className={styles.image} loading="lazy" />
                </li>
              ))}
            </ul>
          )}
        </Stack>
      </Card>
    </section>
  )
}
