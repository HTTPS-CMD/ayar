"use client"

import Link from "next/link"
import type { Prices } from "@/lib/api"
import { usePrices } from "@/hooks/use-prices"
import { formatPct, formatQuote, formatSigned, unitLabel } from "@/lib/format"
import { Change } from "./change"
import { Flash } from "./flash"
import { Sparkline } from "./sparkline"
import { UpdatedAgo } from "./updated-ago"

/** Every price, one table per group (prices page). */
export function PricesTable({ initial }: { initial: Prices | null }) {
  const { data, isError } = usePrices(initial)
  if (!data) {
    return <p className="rounded-2xl border border-line bg-white p-6 text-sub" role="status">{isError ? "اتصال به سرور قیمت برقرار نشد." : "در حال دریافت قیمت‌ها…"}</p>
  }
  const quotes = Object.values(data.quotes)

  return (
    <div className="space-y-8">
      {data.groups.map((g) => {
        const rows = quotes.filter((q) => q.group === g.key)
        if (rows.length === 0) return null
        return (
          <section key={g.key} id={g.key} aria-labelledby={`h-${g.key}`} className="scroll-mt-28 overflow-hidden rounded-[22px] border border-line bg-white">
            <h2 id={`h-${g.key}`} className="border-b border-line bg-[#FCFBF8] px-5 py-4 text-lg font-extrabold">{g.name}</h2>
            <div className="relative overflow-x-auto">
              <table className="w-full min-w-[640px] text-sm">
                <thead className="text-[12.5px] text-sub">
                  <tr className="text-right">
                    <th scope="col" className="px-5 py-3 font-semibold">نام</th>
                    <th scope="col" className="px-3 py-3 font-semibold">قیمت</th>
                    <th scope="col" className="px-3 py-3 font-semibold">تغییر روز</th>
                    <th scope="col" className="px-3 py-3 font-semibold">حباب</th>
                    <th scope="col" className="px-3 py-3 font-semibold"><span className="sr-only">روند ۳۰ روز</span></th>
                    <th scope="col" className="px-5 py-3 font-semibold">به‌روزرسانی</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.map((q) => (
                    <tr key={q.slug} className="border-t border-line hover:bg-sand/60">
                      <th scope="row" className="px-5 py-3.5 text-right font-semibold">
                        <Link href={`/chart?slug=${q.slug}`} className="hover:text-gold-dark">{q.name}</Link>
                        {q.origin === "manual" && <span className="mr-2 rounded bg-ink px-1.5 py-0.5 text-[10.5px] text-gold-light">اعلامی عیار</span>}
                      </th>
                      <td className="px-3 py-3.5 text-base font-extrabold">
                        <Flash value={q.price} className="num px-1">{formatQuote(q)}</Flash>
                        {q.unit === "irt" && <span className="mr-1 text-xs font-medium text-sub">{unitLabel(q.unit)}</span>}
                      </td>
                      <td className="px-3 py-3.5">
                        <Change pct={q.change_pct} />
                        {q.change !== null && <span className="num mr-2 text-xs text-mute">{formatSigned(q.change, q.decimals)}</span>}
                      </td>
                      <td className="px-3 py-3.5 text-sub"><span className="num">{q.bubble_pct !== null ? formatPct(q.bubble_pct) : "—"}</span></td>
                      <td className="px-3 py-3.5"><Sparkline points={q.spark ?? []} up={(q.change_pct ?? 0) >= 0} /></td>
                      <td className="px-5 py-3.5 text-xs text-mute"><UpdatedAgo at={q.at} stale={q.stale} /></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </section>
        )
      })}
    </div>
  )
}
