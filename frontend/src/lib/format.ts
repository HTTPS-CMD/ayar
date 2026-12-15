import type { Quote } from "./api"

const TEHRAN = "Asia/Tehran"

export function formatPrice(value: number, decimals = 0): string {
  return value.toLocaleString("en-US", { minimumFractionDigits: decimals, maximumFractionDigits: decimals })
}

export function unitLabel(unit: Quote["unit"]): string {
  return unit === "irt" ? "تومان" : unit === "usd" ? "دلار" : ""
}

export function formatQuote(q: Pick<Quote, "price" | "decimals" | "unit">): string {
  return q.unit === "usd" ? `${formatPrice(q.price, q.decimals)}$` : formatPrice(q.price, q.decimals)
}

export function formatPct(pct: number | null | undefined): string {
  if (pct === null || pct === undefined) return "—"
  return `${pct > 0 ? "+" : pct < 0 ? "−" : ""}${Math.abs(pct).toFixed(2)}%`
}

export function formatSigned(value: number | null | undefined, decimals = 0): string {
  if (value === null || value === undefined) return ""
  return `${value > 0 ? "+" : value < 0 ? "−" : ""}${formatPrice(Math.abs(value), decimals)}`
}

const faDigits = (s: string) => s.replace(/\d/g, (d) => "۰۱۲۳۴۵۶۷۸۹"[Number(d)])

/** "۲۱ ثانیه قبل" */
export function timeAgo(iso: string, now = Date.now()): string {
  const s = Math.max(0, Math.round((now - new Date(iso).getTime()) / 1000))
  if (s < 5) return "همین الان"
  if (s < 60) return faDigits(`${s} ثانیه قبل`)
  const m = Math.round(s / 60)
  if (m < 60) return faDigits(`${m} دقیقه قبل`)
  const h = Math.round(m / 60)
  if (h < 48) return faDigits(`${h} ساعت قبل`)
  return faDigits(`${Math.round(h / 24)} روز قبل`)
}

/** Tehran wall time, e.g. "۲۰:۲۹:۵۵" */
export function tehranTime(iso: string | Date): string {
  return new Intl.DateTimeFormat("fa-IR", { timeZone: TEHRAN, hour: "2-digit", minute: "2-digit", second: "2-digit", hour12: false }).format(new Date(iso))
}

/** Persian (Jalali) date in Tehran, e.g. "۲۴ آذر" or "۲۴ آذر ۱۴۰۵" */
export function jalaliDate(iso: string | Date | number, withYear = false): string {
  return new Intl.DateTimeFormat("fa-IR-u-ca-persian", {
    timeZone: TEHRAN, day: "numeric", month: "long", ...(withYear ? { year: "numeric" } : {}),
  }).format(new Date(iso))
}

export function toFaDigits(s: string | number): string {
  return faDigits(String(s))
}
