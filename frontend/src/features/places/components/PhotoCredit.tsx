import styles from './PhotoCredit.module.css'

type Credit = { author: string | null; license: string | null; license_url: string | null; source_url: string | null }

/** The author and license of a photo, as its license requires. */
export function PhotoCredit({ author, license, license_url, source_url }: Credit) {
  return (
    <figcaption className={styles.credit}>
      الصورة: {source_url ? <a href={source_url}>{author}</a> : author} — {license_url ? <a href={license_url}>{license}</a> : license}
    </figcaption>
  )
}
