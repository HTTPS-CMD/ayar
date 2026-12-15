"use client"

import { useEffect, useMemo, useRef, useState } from "react"
import { useQuery } from "@tanstack/react-query"
import {
  AreaSeries, CandlestickSeries, ColorType, CrosshairMode, LineStyle, createChart,
  type IChartApi, type ISeriesApi, type SeriesType, type UTCTimestamp,
} from "lightweight-charts"
import { api, type Range } from "@/lib/api"
import { formatPct, formatPrice, jalaliDate } from "@/lib/format"
import { usePrices } from "@/hooks/use-prices"
import { Segmented } from "./segmented"

const RANGES: { value: Range; label: string }[] = [
  { value: "1w", label: "هفته" },
  { value: "1m", label: "ماه" },
  { value: "3m", label: "۳ ماه" },
  { value: "6m", label: "۶ ماه" },
  { value: "1y", label: "سال" },
  { value: "all", label: "همه" },
]

export const CHARTABLE = [
  { value: "silver-999-9", label: "نقره ۹۹۹٫۹" },
  { value: "gold-18", label: "طلای ۱۸" },
  { value: "xag-usd", label: "اونس نقره" },
  { value: "xau-usd", label: "اونس طلا" },
  { value: "usdt", label: "تتر" },
  { value: "gold-silver-ratio", label: "نسبت طلا/نقره" },
]

/** Price chart: daily candles (hourly for one week), candle or line, Jalali dates in Tehran time. */
export function PriceChart({ slug, onSlugChange, defaultRange = "3m", height = 300, showPicker = false }: {
  slug: string
  onSlugChange?: (s: string) => void
  defaultRange?: Range
  height?: number
  showPicker?: boolean
}) {
  const [range, setRange] = useState<Range>(defaultRange)
  const [kind, setKind] = useState<"candle" | "line">("candle")
  const interval = range === "1w" ? "1h" : "1d"
  const { data, isLoading, isError } = useQuery({
    queryKey: ["candles", slug, range, interval],
    queryFn: () => api.candles(slug, range, interval),
    refetchInterval: 60_000,
    placeholderData: (prev) => (prev?.slug === slug ? prev : undefined),
  })
  const { data: prices } = usePrices()
  const live = prices?.quotes[slug]

  const stats = useMemo(() => {
    const c = data?.candles ?? []
    if (c.length === 0) return null
    const high = Math.max(...c.map((x) => x.h))
    const low = Math.min(...c.map((x) => x.l))
    const last = live?.price ?? c[c.length - 1].c
    return { high, low, change: (last / c[0].o - 1) * 100 }
  }, [data, live?.price])

  const box = useRef<HTMLDivElement>(null)
  const chart = useRef<IChartApi | null>(null)
  const series = useRef<ISeriesApi<SeriesType> | null>(null)
  const decimals = data?.decimals ?? 0

  // Create the chart once.
  useEffect(() => {
    if (!box.current) return
    const c = createChart(box.current, {
      height,
      autoSize: true,
      layout: { background: { type: ColorType.Solid, color: "transparent" }, textColor: "#8F8676", fontFamily: "var(--font-vazirmatn), Tahoma", attributionLogo: false },
      grid: { vertLines: { visible: false }, horzLines: { color: "#F0EBE1" } },
      rightPriceScale: { borderVisible: false },
      timeScale: { borderVisible: false, rightOffset: 2, fixLeftEdge: true, fixRightEdge: true, tickMarkFormatter: (t: UTCTimestamp) => jalaliDate(t * 1000) },
      crosshair: { mode: CrosshairMode.Magnet, horzLine: { labelBackgroundColor: "#C38A1E" }, vertLine: { labelBackgroundColor: "#1C1A17" } },
      localization: { locale: "fa-IR", timeFormatter: (t: UTCTimestamp) => jalaliDate(t * 1000, true) },
      handleScroll: { vertTouchDrag: false },
    })
    chart.current = c
    return () => { c.remove(); chart.current = null; series.current = null }
  }, [height])

  // (Re)build the series when data or kind changes.
  useEffect(() => {
    const c = chart.current
    if (!c || !data) return
    if (series.current) { c.removeSeries(series.current); series.current = null }
    const priceFormat = { type: "custom" as const, formatter: (p: number) => formatPrice(p, decimals), minMove: decimals ? 1 / 10 ** decimals : 1 }

    if (kind === "candle") {
      const s = c.addSeries(CandlestickSeries, {
        upColor: "#16A34A", downColor: "#DC2626", wickUpColor: "#16A34A", wickDownColor: "#DC2626", borderVisible: false,
        priceLineColor: "#C38A1E", priceLineStyle: LineStyle.Dashed, priceFormat,
      })
      s.setData(data.candles.map((k) => ({ time: k.t as UTCTimestamp, open: k.o, high: k.h, low: k.l, close: k.c })))
      series.current = s
    } else {
      const s = c.addSeries(AreaSeries, {
        lineColor: "#C38A1E", topColor: "rgba(232,176,70,.35)", bottomColor: "rgba(232,176,70,0)", lineWidth: 2,
        priceLineColor: "#C38A1E", priceLineStyle: LineStyle.Dashed, priceFormat,
      })
      s.setData(data.candles.map((k) => ({ time: k.t as UTCTimestamp, value: k.c })))
      series.current = s
    }
    const fit = requestAnimationFrame(() => c.timeScale().fitContent())
    return () => cancelAnimationFrame(fit)
  }, [data, kind, decimals])

  const name = data?.name ?? CHARTABLE.find((c) => c.value === slug)?.label ?? ""

  return (
    <div className="rounded-[22px] border border-line bg-white p-4 sm:p-[22px]">
      <div className="flex flex-col items-start justify-between gap-2.5 sm:flex-row sm:items-center">
        <h3 className="font-bold">روند {name}</h3>
        <div className="flex flex-wrap gap-2.5">
          <Segmented label="بازهٔ زمانی" value={range} onChange={setRange} options={RANGES} />
          <Segmented label="نوع نمودار" value={kind} onChange={setKind} options={[{ value: "line", label: "خطی" }, { value: "candle", label: "شمعی" }]} />
        </div>
      </div>
      {showPicker && onSlugChange && (
        <Segmented label="نماد" tone="chips" className="mt-4" value={slug} onChange={onSlugChange} options={CHARTABLE} />
      )}
      <dl className="mb-1.5 mt-4 flex gap-5 text-[13px] text-sub sm:gap-7">
        <Stat label="بیشترین" value={stats ? formatPrice(stats.high, decimals) : "—"} />
        <Stat label="کمترین" value={stats ? formatPrice(stats.low, decimals) : "—"} />
        <Stat label="تغییر بازه" value={stats ? formatPct(stats.change) : "—"} tone={stats ? (stats.change >= 0 ? "text-up" : "text-down") : ""} />
      </dl>
      <div className="relative" style={{ height }}>
        <div ref={box} className="absolute inset-0" dir="ltr" role="img" aria-label={`نمودار قیمت ${name}`} />
        {(isLoading || isError || data?.candles.length === 0) && (
          <p className="absolute inset-0 grid place-items-center text-sm text-sub" role="status">
            {isError ? "نمودار بارگیری نشد." : isLoading ? "در حال بارگیری نمودار…" : "هنوز داده‌ای برای این بازه نیست."}
          </p>
        )}
      </div>
    </div>
  )
}

function Stat({ label, value, tone = "" }: { label: string; value: string; tone?: string }) {
  return (
    <div>
      <dt>{label}</dt>
      <dd className={`num mt-0.5 block text-lg font-bold text-ink ${tone}`}>{value}</dd>
    </div>
  )
}
