"use client"

import { usePathname, useRouter, useSearchParams } from "next/navigation"
import { CHARTABLE, PriceChart } from "@/components/prices/price-chart"
import { Calculator } from "@/components/prices/calculator"
import { AlertButton } from "@/components/growth/alert-button"
import { usePrices } from "@/hooks/use-prices"

export function ChartPage() {
  const params = useSearchParams()
  const router = useRouter()
  const path = usePathname()
  const slug = params.get("slug") ?? "silver-999-9"
  const known = CHARTABLE.some((c) => c.value === slug)
  const quote = usePrices().data?.quotes[slug]

  return (
    <div className="grid gap-5 xl:grid-cols-[1fr_360px] [&>*]:min-w-0">
      {quote && (
        <div className="flex items-center justify-end xl:col-span-2">
          <AlertButton q={quote} variant="full" />
        </div>
      )}
      <PriceChart
        slug={slug}
        height={440}
        showPicker={known}
        defaultRange="6m"
        onSlugChange={(s) => router.replace(`${path}?slug=${s}`, { scroll: false })}
      />
      <Calculator />
    </div>
  )
}
