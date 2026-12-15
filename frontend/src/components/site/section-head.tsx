import Link from "next/link"

export function SectionHead({ kicker, title, sub, link, id }: { kicker: string; title: string; sub?: string; link?: { href: string; label: string }; id?: string }) {
  return (
    <div className="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <div className="section-kicker mb-1.5">{kicker}</div>
        <h2 id={id} className="text-[22px] font-extrabold sm:text-[27px]">{title}</h2>
        {sub && <p className="mt-1.5 text-sm text-sub">{sub}</p>}
      </div>
      {link && <Link href={link.href} className="whitespace-nowrap text-sm font-bold text-gold-dark hover:underline">{link.label} ←</Link>}
    </div>
  )
}
