import Link from "next/link"

/** Every section opens the same way: a short gold label, the heading, one quiet line, one link at the end. */
export function SectionHead({ kicker, title, sub, link, id, as: Tag = "h2" }: { kicker?: string; as?: "h1" | "h2"; title: string; sub?: string; link?: { href: string; label: string }; id?: string }) {
  return (
    <div data-reveal className="mb-7 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end lg:mb-9">
      <div>
        {kicker && <p className="section-kicker mb-2">{kicker}</p>}
        <Tag id={id} className="t-h2">{title}</Tag>
        {sub && <p className="measure mt-1.5 text-[15px] leading-8 text-sub">{sub}</p>}
      </div>
      {link && <Link href={link.href} className="link whitespace-nowrap text-[15px]">{link.label}</Link>}
    </div>
  )
}
