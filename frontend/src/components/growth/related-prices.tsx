"use client"

import Link from "next/link"
import { usePrices } from "@/hooks/use-prices"
import { formatQuote, unitLabel } from "@/lib/format"
import { Change } from "@/components/prices/change"
import { Flash } from "@/components/prices/flash"

/** Live prices named by the article, beside the text. */
export function RelatedPrices({ slugs }: { slugs: string[] }) {
  const { data } = usePrices()
  const quotes = slugs.map((s) => data?.quotes[s]).filter((q) => q !== undefined)
  if (!data || quotes.length === 0) return null
  return (
    <section aria-labelledby="rp-title" className="rounded-xl border border-line bg-card p-4">
      <h2 id="rp-title" className="mb-2 text-sm font-medium">قیمت همین لحظه</h2>
      <ul className="divide-y divide-line">
        {quotes.map((q) => (
          <li key={q.slug}>
            <Link href={`/chart?slug=${q.slug}`} className="flex items-center justify-between gap-2 py-2.5 hover:text-gold-dark">
              <span className="text-sm">{q.name}</span>
              <span className="text-left">
                <Flash value={q.price} className="num block text-sm font-semibold">{formatQuote(q)} <small className="font-normal text-sub">{unitLabel(q.unit)}</small></Flash>
                <Change pct={q.change_pct} />
              </span>
            </Link>
          </li>
        ))}
      </ul>
    </section>
  )
}
