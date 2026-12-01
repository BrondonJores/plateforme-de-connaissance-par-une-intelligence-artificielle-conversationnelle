import { Link } from 'react-router-dom'
import { cn } from '@/lib/cn'

const variants = {
  primary:
    'rounded-full bg-[#16324A] px-5 py-3 text-white shadow-[0_16px_30px_rgba(22,50,74,0.16)] transition duration-200 hover:-translate-y-[1px] hover:bg-[#214A6C] hover:shadow-[0_20px_34px_rgba(22,50,74,0.18)]',
  secondary:
    'rounded-full border border-[#bed0df] bg-white/86 px-5 py-3 text-[#16324A] shadow-[0_14px_30px_rgba(22,50,74,0.08)] backdrop-blur transition duration-200 hover:-translate-y-[1px] hover:border-[#2E5D86] hover:bg-[#eef5fb]',
  ghost:
    'rounded-full px-4 py-3 text-[#2E5D86] transition duration-200 hover:bg-white/70 hover:text-[#16324A]',
}

export default function Button({ children, className, href, to, variant = 'primary', ...props }) {
  const sharedClassName = cn('inline-flex items-center justify-center gap-2 text-sm font-semibold', variants[variant], className)

  if (to) {
    return (
      <Link className={sharedClassName} to={to} {...props}>
        {children}
      </Link>
    )
  }

  if (href) {
    return (
      <a className={sharedClassName} href={href} {...props}>
        {children}
      </a>
    )
  }

  return (
    <button className={sharedClassName} type="button" {...props}>
      {children}
    </button>
  )
}
