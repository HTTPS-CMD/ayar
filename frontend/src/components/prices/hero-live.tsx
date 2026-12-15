"use client"

import { useState } from "react"
import type { Prices } from "@/lib/api"
import { usePrices } from "@/hooks/use-prices"
import { formatPrice, formatSigned, formatPct, tehranTime, jalaliDate } from "@/lib/format"
import { Segmented } from "./segmented"
import { Flash } from "./flash"
import { UpdatedAgo } from "./updated-ago"

const METALS = [
  { value: "silver-999-9", label: "نقره", title: "هر گرم نقره ۹۹۹٫۹" },
  { value: "gold-18", label: "طلا ۱۸", title: "هر گرم طلای ۱۸ عیار" },
  { value: "gold-24", label: "طلا ۲۴", title: "هر گرم طلای ۲۴ عیار" },
] as const
type Metal = (typeof METALS)[number]["value"]

/** The big live price box in the hero. */
export function HeroLive({ initial }: { initial: Prices | null }) {
  const { data } = usePrices(initial)
  const [slug, setSlug] = useState<Metal>("silver-999-9")
  const q = data?.quotes[slug]
  const isSilver = slug === "silver-999-9"
  const ounce = data?.quotes[isSilver ? "xag-usd" : "xau-usd"]
  const gram = data?.quotes[isSilver ? "silver-gram-global" : "gold-gram-global"]
  const third = isSilver ? data?.quotes["silver-havaleh"] : data?.quotes["coin-emami"]
  const title = METALS.find((m) => m.value === slug)!.title

  return (
    <section aria-label="قیمت زنده" className="rounded-3xl border border-edge bg-[linear-gradient(160deg,rgba(52,48,42,.92),rgba(30,27,24,.95))] p-5 shadow-[0_30px_60px_rgba(0,0,0,.4)] backdrop-blur sm:p-[26px]">
      <div className="flex items-center justify-between text-[13px] text-[#A89F8F]">
        <h2 className="text-[15px] font-semibold text-[#E6DECF]">{title}</h2>
        {data && <span suppressHydrationWarning>{tehranTime(data.updated_at)} · {jalaliDate(data.updated_at)}</span>}
      </div>
      <Segmented label="انتخاب فلز" tone="dark" className="mt-3.5" options={METALS.map(({ value, label }) => ({ value, label }))} value={slug} onChange={setSlug} />

      {q ? (
        <>
          <div className="mb-1 mt-3 text-[40px] font-black tracking-tight sm:text-[54px]">
            <Flash value={q.price} className="num gold-text">{formatPrice(q.price)}</Flash>
            <small className="mr-1.5 text-base font-medium text-[#A89F8F]">تومان</small>
          </div>
          <div className="flex flex-wrap items-center gap-3 text-sm">
            {q.change_pct !== null && (
              <span className={`num inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 font-bold ${q.change_pct >= 0 ? "bg-up/15 text-[#4ADE80]" : "bg-down/15 text-[#F87171]"}`}>
                {q.change_pct >= 0 ? "▲" : "▼"} {formatPct(q.change_pct)} · {formatSigned(q.change)}
              </span>
            )}
            <span className="text-[12.5px] text-[#A89F8F]">به‌روز: <UpdatedAgo at={q.at} stale={q.stale} /></span>
          </div>
        </>
      ) : (
        <p className="my-8 text-[#A89F8F]" role="status">در حال دریافت قیمت…</p>
      )}

      <div className="mt-[18px] grid grid-cols-3 gap-2 sm:gap-2.5">
        <Mini label="اونس جهانی" value={ounce ? `${formatPrice(ounce.price, 2)} $` : "—"} />
        <Mini label="گرم جهانی" value={gram ? formatPrice(gram.price) : "—"} />
        <Mini label={isSilver ? "گرم حواله" : "سکهٔ امامی"} value={third ? formatPrice(isSilver ? third.price : third.price / 1000) + (isSilver ? "" : "k") : "—"} />
      </div>

      {q?.bubble_pct !== null && q?.bubble_pct !== undefined && gram && (
        <div className="mt-3.5 flex justify-between border-t border-dashed border-edge pt-3.5 text-[13px] text-[#A89F8F]">
          <span>حباب بازار ایران نسبت به جهانی</span>
          <span className={`num ${q.bubble_pct >= 0 ? "text-[#4ADE80]" : "text-[#F87171]"}`}>{formatPct(q.bubble_pct)}</span>
        </div>
      )}
    </section>
  )
}

function Mini({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-[14px] border border-edge bg-white/[.03] p-2.5 sm:p-3">
      <span className="text-xs text-[#A89F8F]">{label}</span>
      <b className="num mt-1 block text-sm sm:text-[17px]">{value}</b>
    </div>
  )
}
