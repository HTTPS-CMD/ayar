"use client"

import { useState } from "react"
import { ArrowDown, ArrowUp, Pause, Play } from "lucide-react"
import type { Prices, Quote } from "@/lib/api"
import { formatPct, formatQuote, unitLabel } from "@/lib/format"
import { usePrices, useLiveConnection } from "@/hooks/use-prices"
import { Flash } from "@/components/prices/flash"
import { cn } from "@/lib/utils"
import { TickerBadge } from "./ticker-badge"

/** The order a reader on the market expects: metal, coins, then money. */
const ORDER = [
  "xag-usd", "silver-999-9", "xau-usd", "gold-18", "coin-bahar", "coin-nim", "coin-gerami", "parsian-200", "parsian-500",
  "usd", "usdt", "euro", "gbp", "aed", "try", "cny", "eth", "gold-silver-ratio",
]

function Item({ q }: { q: Quote }) {
  const pct = q.change_pct
  const tone = pct === null || pct === 0 ? "text-[#8C8475]" : pct > 0 ? "text-[#3DD68C]" : "text-[#F2685F]"
  return (
    <li className={cn("flex shrink-0 items-center gap-2 px-4 sm:px-5", q.stale && "opacity-55")}>
      <TickerBadge slug={q.slug} />
      <span className="text-[#B9B3A6]">{q.name}</span>
      <Flash value={q.price} className="num px-1 font-semibold text-[#F4EFE6]">
        {formatQuote(q)}
      </Flash>
      {q.unit === "irt" && <span className="-ms-1 text-[11px] text-[#8C8475]">{unitLabel(q.unit)}</span>}
      <span className={cn("num inline-flex items-center gap-0.5 text-[12px] font-medium", tone)}>
        {pct !== null && pct > 0 && <ArrowUp className="size-3" strokeWidth={2.6} aria-hidden />}
        {pct !== null && pct < 0 && <ArrowDown className="size-3" strokeWidth={2.6} aria-hidden />}
        {formatPct(pct)}
      </span>
    </li>
  )
}

export function Ticker({ initial }: { initial: Prices | null }) {
  const { data } = usePrices(initial)
  const live = useLiveConnection()
  const [paused, setPaused] = useState(false)

  const all = data ? Object.values(data.quotes).filter((q) => q.in_ticker && q.price > 0) : []
  const rank = (s: string) => (ORDER.indexOf(s) + 1 || 99)
  const items = all.sort((a, b) => rank(a.slug) - rank(b.slug))
  // a slower crawl for a longer row, so every item stays readable (about 55px a second)
  const seconds = Math.max(30, items.length * 4.2)

  return (
    <div className="relative z-40 border-b border-white/[.06] bg-chrome text-[13px]" role="region" aria-label="نوار قیمت‌های لحظه‌ای">
      <div className="flex h-10 items-center">
        <div className="flex h-full shrink-0 items-center gap-2 border-e border-white/[.08] bg-chrome ps-[var(--gut)] pe-3 sm:pe-4">
          <span
            className={cn("inline-block size-[7px] rounded-full", live ? "live-dot bg-[#3DD68C]" : "bg-[#8C8475]")}
            aria-hidden
          />
          <span className="hidden text-[12px] font-medium text-[#F4EFE6] sm:inline">{live ? "زنده" : "قیمت‌ها"}</span>
          <button
            type="button"
            onClick={() => setPaused((p) => !p)}
            className="grid size-7 place-items-center rounded-full text-[#B9B3A6] transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-gold"
            aria-label={paused ? "ادامهٔ حرکت نوار قیمت" : "توقف حرکت نوار قیمت"}
            aria-pressed={paused}
          >
            {paused ? <Play className="size-3.5" aria-hidden /> : <Pause className="size-3.5" aria-hidden />}
          </button>
        </div>

        {items.length === 0 ? (
          <span className="px-4 text-[#B9B3A6]">در حال دریافت قیمت‌ها…</span>
        ) : (
          <div className="ticker-mask relative h-full min-w-0 flex-1 overflow-hidden">
            <div
              className="ticker-track flex h-full w-max items-center"
              data-paused={paused || undefined}
              style={{ "--ticker-s": `${seconds}s` } as React.CSSProperties}
            >
              <ul className="flex items-center">{items.map((q) => <Item key={q.slug} q={q} />)}</ul>
              {/* the copy that closes the loop; screen readers hear the list once */}
              <ul className="flex items-center" aria-hidden>{items.map((q) => <Item key={q.slug} q={q} />)}</ul>
            </div>
          </div>
        )}
      </div>
    </div>
  )
}
