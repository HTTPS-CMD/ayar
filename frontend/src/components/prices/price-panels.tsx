"use client"

import Link from "next/link"
import { Banknote, Bitcoin, CircleDot, Coins, Gem, Globe, Landmark, Layers, WifiOff, type LucideIcon } from "lucide-react"
import type { Prices, Quote } from "@/lib/api"
import { useNow, usePrices } from "@/hooks/use-prices"
import { formatPct, formatQuote, formatSigned, timeAgo, toFaDigits, unitLabel } from "@/lib/format"
import { AlertButton } from "@/components/growth/alert-button"
import { cn } from "@/lib/utils"
import { Flash } from "./flash"
import { Sparkline } from "./sparkline"

const ICONS: Record<string, LucideIcon> = { silver: Layers, gold: Gem, global: Globe, havaleh: Landmark, shot: CircleDot, fx: Banknote, coin: Coins, crypto: Bitcoin }

/** A price is "live" for two minutes, "waiting" up to fifteen, and after that it is shown as not updating. */
const LIVE_MS = 2 * 60_000
const DEAD_MS = 15 * 60_000
type State = "live" | "waiting" | "dead"

function stateOf(q: Quote, now: number, offline: boolean): State {
  if (offline || q.stale) return "dead"
  const age = now - Date.parse(q.at)
  return age < LIVE_MS ? "live" : age < DEAD_MS ? "waiting" : "dead"
}

/**
 * Every price group as its own board: one row per price, each row saying whether it is live.
 * `detailed` (the prices page) adds the day's change in toman, the SMS alert button and an anchor per group.
 */
export function PricePanels({ initial, detailed = false }: { initial: Prices | null; detailed?: boolean }) {
  const { data, isError } = usePrices(initial)
  const now = useNow()
  const offline = isError

  if (!data) {
    return (
      <p className="card-base p-6 text-sub" role="status">
        {isError ? "اتصال به سرور قیمت برقرار نشد. چند ثانیهٔ دیگر دوباره تلاش می‌شود." : "در حال دریافت قیمت‌ها…"}
      </p>
    )
  }

  const all = Object.values(data.quotes)
  const groups = data.groups.map((g) => ({ ...g, quotes: all.filter((q) => q.group === g.key) })).filter((g) => g.quotes.length > 0)

  return (
    <div className={cn("grid gap-4 md:grid-cols-2", !detailed && "xl:grid-cols-3")}>
      {groups.map((g) => {
        const Icon = ICONS[g.key] ?? Coins
        const states = g.quotes.map((q) => stateOf(q, now, offline))
        const dead = states.filter((s) => s === "dead").length
        const anyLive = states.includes("live")
        const lead = g.quotes[0]
        const Heading = detailed ? "h2" : "h3"
        return (
          <section key={g.key} id={detailed ? g.key : undefined} aria-labelledby={`pg-${g.key}`} data-reveal className="card-base flex scroll-mt-28 flex-col p-3 sm:p-4">
            <header className="flex items-center gap-3 border-b border-line px-1 pb-3">
              <span className="grid size-10 flex-none place-items-center rounded-xl bg-gold-bg text-gold-dark" aria-hidden="true"><Icon className="size-5" strokeWidth={1.7} /></span>
              <div className="min-w-0 flex-1">
                <Heading id={`pg-${g.key}`} className="truncate text-[17px] font-semibold leading-7">{g.name}</Heading>
                <p className="flex items-center gap-1.5 text-[12px] leading-5 text-mute" suppressHydrationWarning>
                  {offline ? (
                    <><WifiOff className="size-3.5 text-down" aria-hidden="true" /> اتصال قطع است</>
                  ) : dead === g.quotes.length ? (
                    <><Dot state="dead" /> به‌روز نمی‌شود</>
                  ) : (
                    <><Dot state={anyLive ? "live" : "waiting"} /> {anyLive ? "زنده" : "در انتظار قیمت تازه"}{dead > 0 && ` · ${toFaDigits(dead)} قیمت متوقف`}</>
                  )}
                </p>
              </div>
              <Sparkline points={lead.spark ?? []} up={(lead.change_pct ?? 0) >= 0} width={96} height={30} className={cn("flex-none", dead === g.quotes.length && "opacity-40 grayscale")} />
            </header>
            <ul className="mt-3 grid gap-2">
              {g.quotes.map((q, i) => <Row key={q.slug} q={q} state={states[i]} now={now} detailed={detailed} />)}
            </ul>
          </section>
        )
      })}
    </div>
  )
}

function Dot({ state }: { state: State }) {
  return (
    <span
      aria-hidden="true"
      className={cn("inline-block size-[7px] flex-none rounded-full", state === "live" && "live-dot bg-up", state === "waiting" && "bg-gold", state === "dead" && "bg-mute")}
    />
  )
}

function Row({ q, state, now, detailed }: { q: Quote; state: State; now: number; detailed: boolean }) {
  const dead = state === "dead"
  const flat = q.change_pct === null || q.change_pct === 0
  const up = (q.change_pct ?? 0) > 0
  const tone = dead || flat ? "var(--mute)" : up ? "var(--up)" : "var(--down)"
  return (
    <li className="flex items-center gap-1">
      <Link
        href={`/chart?slug=${q.slug}`}
        style={{ borderRightColor: tone, backgroundImage: dead ? undefined : `linear-gradient(to left, color-mix(in oklab, ${tone} 13%, transparent), transparent 72%)` }}
        className={cn(
          "group flex min-h-[76px] min-w-0 flex-1 items-center justify-between gap-3 rounded-xl border border-r-[3px] border-line bg-background/60 px-3.5 py-2.5 transition-[border-color,opacity,filter] duration-300 hover:border-[var(--hair-gold)]",
          dead && "bg-sand/60 opacity-60 saturate-0 hover:opacity-90",
        )}
      >
        <div className="min-w-0">
          <span className="block text-[15px] font-medium leading-7 sm:text-[16px]">
            {q.name}
            {q.origin === "manual" && <span className="mr-2 rounded-md bg-gold-bg px-1.5 py-0.5 text-[11.5px] text-gold-text" title="قیمت را عیار تنظیم کرده است">اعلامی عیار</span>}
          </span>
          {dead ? (
            <span className="mt-0.5 inline-block rounded-md border border-line px-1.5 text-[11.5px] leading-5 text-sub">به‌روز نمی‌شود</span>
          ) : (
            q.bubble_pct !== null && <span className="block text-[12px] leading-5 text-mute">حباب <span className="num">{formatPct(q.bubble_pct)}</span></span>
          )}
        </div>
        <div className="flex-none text-left">
          <div className="flex items-baseline justify-end gap-1.5">
            {q.unit !== "ratio" && <small className="text-[12px] text-sub">{unitLabel(q.unit)}</small>}
            <Flash value={q.price} className="num px-1 text-[18px] font-semibold leading-7 sm:text-[20px]">{formatQuote(q).replace("$", "")}</Flash>
          </div>
          <div className="mt-0.5 flex items-center justify-end gap-2.5 text-[12px] leading-5 text-mute">
            <span className="inline-flex items-center gap-1.5 whitespace-nowrap" suppressHydrationWarning>
              <Dot state={state} />
              <time dateTime={q.at} suppressHydrationWarning>{timeAgo(q.at, now)}</time>
            </span>
            {q.change_pct !== null && (
              <span className="num font-semibold" style={{ color: tone }}>
                <span aria-hidden="true">{flat ? "•" : up ? "▲" : "▼"} </span>
                <span className="sr-only">{flat ? "بدون تغییر" : up ? "افزایش" : "کاهش"} </span>
                {formatPct(q.change_pct)}
                {detailed && q.change !== null && <span className="mr-1.5 hidden font-normal text-mute sm:inline">{formatSigned(q.change, q.decimals)}</span>}
              </span>
            )}
          </div>
        </div>
      </Link>
      {detailed && <AlertButton q={q} />}
    </li>
  )
}
