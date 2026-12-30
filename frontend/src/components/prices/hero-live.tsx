"use client"

import { useEffect, useId, useState } from "react"
import type { Prices } from "@/lib/api"
import { useLiveConnection, useNow, usePrices } from "@/hooks/use-prices"
import { formatPrice, formatSigned, formatPct, tehranTime, jalaliDate, timeAgo } from "@/lib/format"
import { Segmented } from "./segmented"
import { Flash } from "./flash"
import { cn } from "@/lib/utils"

const METALS = [
  { value: "silver-999-9", label: "نقره", title: "هر گرم نقرهٔ ۹۹۹٫۹" },
  { value: "gold-18", label: "طلا ۱۸", title: "هر گرم طلای ۱۸ عیار" },
  { value: "gold-24", label: "طلا ۲۴", title: "هر گرم طلای ۲۴ عیار" },
] as const
type Metal = (typeof METALS)[number]["value"]

/** Tehran's clock, ticking every second, and how old the shown price is. Filled in on the client only. */
function LiveClock({ updatedAt }: { updatedAt?: string }) {
  const now = useNow(1000)
  const live = useLiveConnection()
  const [mounted, setMounted] = useState(false)
  useEffect(() => setMounted(true), [])
  if (!mounted) return <p className="num h-[18px] w-32 text-[12px]" aria-hidden />
  return (
    <p className="num flex items-center gap-1.5 text-[12px] text-mute" title={updatedAt ? `آخرین قیمت: ${tehranTime(updatedAt)} (${timeAgo(updatedAt, now)})` : undefined}>
      <span className={cn("inline-block size-1.5 rounded-full", live ? "live-dot bg-up" : "bg-mute")} aria-hidden />
      <time dateTime={new Date(now).toISOString()} className="tabular-nums text-sub">{tehranTime(new Date(now))}</time>
      <span aria-hidden>·</span>
      <span>{jalaliDate(now)}</span>
    </p>
  )
}

/** The headline price: one metal at a time, its last month as a line, the world figures under it. */
export function HeroLive({ initial, className }: { initial: Prices | null; className?: string }) {
  const { data } = usePrices(initial)
  const [slug, setSlug] = useState<Metal>("silver-999-9")
  const q = data?.quotes[slug]
  const isSilver = slug === "silver-999-9"
  const ounce = data?.quotes[isSilver ? "xag-usd" : "xau-usd"]
  const gram = data?.quotes[isSilver ? "silver-gram-global" : "gold-gram-global"]
  const third = isSilver ? data?.quotes["silver-havaleh"] : data?.quotes["coin-emami"]
  const title = METALS.find((m) => m.value === slug)!.title
  const up = (q?.change_pct ?? 0) >= 0

  return (
    <section aria-label="قیمت زنده" className={cn("card-base relative p-5 shadow-[0_30px_80px_-40px_rgba(0,0,0,.55)] sm:p-7", className)}>
      <span aria-hidden="true" className="absolute inset-x-8 top-0 h-px bg-[linear-gradient(to_left,transparent,var(--gold),transparent)] opacity-70" />
      <div className="flex items-center justify-between gap-3">
        <h2 className="text-[15px] font-semibold">{title}</h2>
        <LiveClock updatedAt={q?.at ?? data?.updated_at} />
      </div>
      <Segmented label="انتخاب فلز" className="mt-4" options={METALS.map(({ value, label }) => ({ value, label }))} value={slug} onChange={setSlug} />

      {q ? (
        <div className="mt-5 flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
          <p className="text-[40px] font-bold leading-none tracking-tight text-gold-dark sm:text-[52px]">
            <Flash value={q.price} className="num">{formatPrice(q.price)}</Flash>
            <small className="mr-2 text-[14px] font-medium tracking-normal text-sub">تومان</small>
          </p>
          {q.change_pct !== null && (
            <span className={cn("num mb-1 rounded-full px-2.5 py-1 text-[13px] font-semibold", up ? "bg-up/12 text-up" : "bg-down/12 text-down")}>
              {up ? "▲" : "▼"} {formatPct(q.change_pct)} · {formatSigned(q.change)}
            </span>
          )}
        </div>
      ) : (
        <p className="my-8 text-sub" role="status">در حال دریافت قیمت…</p>
      )}

      <Trend key={slug} points={q?.spark ?? []} />

      <dl className="mt-4 grid grid-cols-3 gap-2 sm:gap-3">
        <Stat label="اونس جهانی" value={ounce ? `${formatPrice(ounce.price, 2)} $` : "—"} />
        <Stat label="گرم جهانی" value={gram ? formatPrice(gram.price) : "—"} />
        <Stat label={isSilver ? "گرم حواله" : "سکهٔ امامی"} value={third ? formatPrice(third.price) : "—"} />
      </dl>
      {q?.bubble_pct !== null && q?.bubble_pct !== undefined && gram && (
        <p className="mt-4 flex items-center justify-between border-t border-line pt-4 text-[13px] text-sub">
          حباب بازار ایران
          <span className={cn("num font-semibold", q.bubble_pct >= 0 ? "text-up" : "text-down")}>{formatPct(q.bubble_pct)}</span>
        </p>
      )}
    </section>
  )
}

function Stat({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-xl border border-line bg-background/60 px-3 py-2.5">
      <dt className="text-[12px] text-mute">{label}</dt>
      <dd className="num mt-0.5 text-[14px] font-semibold sm:text-[15px]">{value}</dd>
    </div>
  )
}

/** The last 30 daily closes as a gold line that draws itself once. */
function Trend({ points }: { points: number[] }) {
  const id = useId()
  const W = 320
  const H = 96
  if (points.length < 2) return <div className="mt-4 h-24" aria-hidden="true" />
  const min = Math.min(...points)
  const max = Math.max(...points)
  const span = max - min || 1
  const xy = points.map((p, i) => [(i / (points.length - 1)) * W, H - 8 - ((p - min) / span) * (H - 20)] as const)
  const line = xy.map(([x, y], i) => `${i ? "L" : "M"}${x.toFixed(1)} ${y.toFixed(1)}`).join(" ")
  const [lx, ly] = xy[xy.length - 1]
  return (
    <div className="draw relative mt-4 h-24" dir="ltr" aria-hidden="true">
      <svg viewBox={`0 0 ${W} ${H}`} preserveAspectRatio="none" className="absolute inset-0 size-full overflow-visible">
        <defs>
          <linearGradient id={id} x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stopColor="var(--gold)" stopOpacity=".28" />
            <stop offset="1" stopColor="var(--gold)" stopOpacity="0" />
          </linearGradient>
        </defs>
        <path className="fill" d={`${line} L${W} ${H} L0 ${H} Z`} fill={`url(#${id})`} />
        <path className="line" d={line} pathLength={1} fill="none" stroke="var(--gold)" strokeWidth="2" strokeLinejoin="round" strokeLinecap="round" vectorEffect="non-scaling-stroke" />
      </svg>
      <span className="enter absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-gold ring-4 ring-gold/20 [animation-delay:1.7s]" style={{ left: `${(lx / W) * 100}%`, top: `${(ly / H) * 100}%` }} />
    </div>
  )
}
