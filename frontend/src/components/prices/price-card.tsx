import Link from "next/link"
import type { Quote } from "@/lib/api"
import { formatQuote, unitLabel } from "@/lib/format"
import { Change } from "./change"
import { Flash } from "./flash"
import { Sparkline } from "./sparkline"
import { UpdatedAgo } from "./updated-ago"

export function PriceCard({ q }: { q: Quote }) {
  const up = (q.change_pct ?? 0) >= 0
  return (
    <Link
      href={`/chart?slug=${q.slug}`}
      className="group relative block rounded-[18px] border border-line bg-card p-3.5 shadow-[0_10px_30px_rgba(28,26,23,.05)] transition hover:-translate-y-0.5 hover:border-gold sm:px-[18px] sm:pb-4 sm:pt-[18px]"
    >
      <div className="flex items-center justify-between gap-2 text-[13px] font-semibold text-sub sm:text-sm">
        <h3>{q.name}</h3>
        {q.origin === "manual" ? (
          <span className="whitespace-nowrap rounded-md bg-ink px-2 py-0.5 text-[11px] text-gold-light" title="قیمت توسط عیار تنظیم شده">اعلامی عیار</span>
        ) : (
          q.tag && <span className="whitespace-nowrap rounded-md bg-gold-bg px-2 py-0.5 text-[11px] text-gold-text">{q.tag}</span>
        )}
      </div>
      <div className="mb-0.5 mt-2.5 text-[19px] font-extrabold sm:text-[26px]">
        <Flash value={q.price} className="num px-1">{formatQuote(q)}</Flash>
        {q.unit === "irt" && <small className="mr-1 text-[13px] font-medium text-sub">{unitLabel(q.unit)}</small>}
      </div>
      <div className="flex items-center justify-between gap-2 text-[12.5px] text-mute">
        <Change pct={q.change_pct} />
        <Sparkline points={q.spark ?? []} up={up} className="hidden sm:block" />
        <UpdatedAgo at={q.at} stale={q.stale} />
      </div>
    </Link>
  )
}
