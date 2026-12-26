import { useState } from 'react'
import { PhotoCredit } from '../../places/components/PhotoCredit'
import type { GroupTripImage } from '../types'
import styles from './TripGallery.module.css'

/** One large photo with the others below it to choose from. */
export function TripGallery({ images, title }: { images: GroupTripImage[]; title: string }) {
  const [selectedId, setSelectedId] = useState<number | null>(null)
  const index = Math.max(images.findIndex((image) => image.id === selectedId), 0)
  const current = images[index]

  return (
    <section className={styles.gallery} aria-label="صور الرحلة">
      <figure className={styles.figure}>
        <img src={current.url} alt={`${title} — صورة ${index + 1}`} className={styles.main} />
        {current.author && <PhotoCredit {...current} />}
      </figure>
      {images.length > 1 && (
        <div className={styles.thumbs}>
          {images.map((image, position) => (
            <button
              key={image.id}
              type="button"
              className={styles.thumb}
              aria-label={`عرض الصورة ${position + 1}`}
              aria-pressed={position === index}
              onClick={() => setSelectedId(image.id)}
            >
              <img src={image.url} alt="" loading="lazy" />
            </button>
          ))}
        </div>
      )}
    </section>
  )
}
