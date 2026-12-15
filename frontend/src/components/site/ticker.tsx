"use client"

import type { Prices } from "@/lib/api"
import { formatPct, formatQuote } from "@/lib/format"
import { usePrices, useLiveConnection } from "@/hooks/use-prices"
import { cn } from "@/lib/utils"

export function Ticker({ initial }: { initial: Prices | null }) {
  const { data } = usePrices(initial)
  const live = useLiveConnection()
  const items = data ? Object.values(data.quotes).filter((q) => q.in_ticker) : []

  return (
    <div className="border-b border-[#2A2621] bg-[#12100E] text-[13px] text-[#CFC7B8]">
      <div className="wrap flex h-[38px] items-center gap-4 overflow-x-auto whitespace-nowrap [scrollbar-width:none] sm:gap-7">
        <span
          className={cn("inline-block size-[7px] shrink-0 rounded-full", live ? "bg-gold shadow-[0_0_0_4px_rgba(232,176,70,.2)]" : "bg-mute")}
          title={live ? "اتصال زنده" : "به‌روزرسانی دوره‌ای"}
        />
        {items.length === 0 && <span>در حال دریافت قیمت‌ها…</span>}
        {items.map((q, i) => (
          <span key={q.slug} className={cn(i > 1 && "hidden sm:inline")}>
            {q.name}
            <b className="num mx-1.5 font-semibold text-white">{formatQuote(q)}</b>
            {q.change_pct !== null && (
              <span className={cn("num", q.change_pct >= 0 ? "text-[#4ADE80]" : "text-[#F87171]")}>{formatPct(q.change_pct)}</span>
            )}
          </span>
        ))}
      </div>
    </div>
  )
}
