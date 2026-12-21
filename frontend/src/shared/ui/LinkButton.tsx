import { Link, type LinkProps } from 'react-router'
import styles from './Button.module.css'

type LinkButtonProps = LinkProps & { variant?: 'primary' | 'secondary' }

/** A link that looks like a button, for navigation that sits next to real buttons. */
export function LinkButton({ variant = 'primary', className, ...props }: LinkButtonProps) {
  return <Link className={[styles.button, styles.link, styles[variant], className].filter(Boolean).join(' ')} {...props} />
}
