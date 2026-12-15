"use client"

import { useState } from "react"
import type { Prices } from "@/lib/api"
import { usePrices } from "@/hooks/use-prices"
import { PriceCard } from "./price-card"
import { Segmented } from "./segmented"

/** Tabs of price groups with a card per price (home page). */
export function PriceBoard({ initial }: { initial: Prices | null }) {
  const { data, isError } = usePrices(initial)
  const groups = data?.groups.filter((g) => Object.values(data.quotes).some((q) => q.group === g.key)) ?? []
  const [group, setGroup] = useState("silver")
  const quotes = data ? Object.values(data.quotes).filter((q) => q.group === group) : []

  return (
    <div>
      <div className="w-max max-w-full rounded-2xl border border-line bg-white p-1.5 shadow-[0_10px_30px_rgba(28,26,23,.08)]">
        <Segmented
          label="گروه قیمت"
          options={groups.map((g) => ({ value: g.key, label: g.name }))}
          value={group}
          onChange={setGroup}
          tone="tabs"
        />
      </div>
      {!data && (
        <p className="mt-4 rounded-2xl border border-line bg-white p-6 text-sub" role="status">
          {isError ? "اتصال به سرور قیمت برقرار نشد. چند ثانیهٔ دیگر دوباره تلاش می‌شود." : "در حال دریافت قیمت‌ها…"}
        </p>
      )}
      <div className="mt-4 grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
        {quotes.map((q) => <PriceCard key={q.slug} q={q} />)}
      </div>
    </div>
  )
}
