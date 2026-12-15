"use client"

import { usePathname, useRouter, useSearchParams } from "next/navigation"
import { useProducts } from "@/hooks/use-shop"
import type { Product, ProductFilters } from "@/lib/shop"
import { Segmented } from "@/components/prices/segmented"
import { ProductCard, ProductCardSkeleton } from "./product-card"

const METALS = [{ value: "", label: "همه" }, { value: "silver", label: "نقره" }, { value: "gold", label: "طلا" }]
const MAKES = [{ value: "", label: "همهٔ انواع" }, { value: "cast", label: "ریختگی" }, { value: "minted", label: "ضربی" }, { value: "shot", label: "ساچمه" }]
const WEIGHTS = [
  { value: "", label: "همهٔ وزن‌ها" },
  { value: "0-50", label: "تا ۵۰ گرم" },
  { value: "50-500", label: "۵۰ تا ۵۰۰ گرم" },
  { value: "500-", label: "بیش از ۵۰۰ گرم" },
]
const SORTS = [
  { value: "", label: "پیشنهاد عیار" },
  { value: "price", label: "ارزان‌ترین" },
  { value: "-price", label: "گران‌ترین" },
  { value: "-weight", label: "سنگین‌ترین" },
]

export function filtersFromParams(p: URLSearchParams | Record<string, string | undefined>): ProductFilters & { weight?: string } {
  const get = (k: string) => (p instanceof URLSearchParams ? p.get(k) : p[k]) ?? undefined
  const weight = get("weight")
  const [min, max] = (weight ?? "").split("-")
  return {
    metal: get("metal") || undefined,
    make: get("make") || undefined,
    sort: get("sort") || undefined,
    min_weight: min ? Number(min) : undefined,
    max_weight: max ? Number(max) : undefined,
    weight: weight || undefined,
  }
}

export function ShopBrowser({ initial }: { initial: Product[] | null }) {
  const params = useSearchParams()
  const router = useRouter()
  const path = usePathname()
  const { weight, ...filters } = filtersFromParams(params)
  const { data, isPending, isError } = useProducts(filters, Object.values(filters).some(Boolean) ? undefined : initial)

  const set = (key: string, value: string) => {
    const next = new URLSearchParams(params)
    if (value) next.set(key, value)
    else next.delete(key)
    router.replace(`${path}${next.size ? `?${next}` : ""}`, { scroll: false })
  }

  return (
    <>
      <div className="mb-6 flex flex-col gap-3 rounded-[18px] border border-line bg-card p-3 sm:p-4 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between">
        <div className="flex flex-wrap items-center gap-2.5">
          <Segmented label="فلز" tone="light" options={METALS} value={filters.metal ?? ""} onChange={(v) => set("metal", v)} />
          <Segmented label="نوع ساخت" tone="chips" options={MAKES} value={filters.make ?? ""} onChange={(v) => set("make", v)} />
        </div>
        <div className="flex flex-wrap items-center gap-2.5">
          <Segmented label="وزن" tone="chips" options={WEIGHTS} value={weight ?? ""} onChange={(v) => set("weight", v)} />
          <label className="flex items-center gap-2 text-sm text-sub">
            <span className="whitespace-nowrap">مرتب‌سازی</span>
            <select value={filters.sort ?? ""} onChange={(e) => set("sort", e.target.value)} className="h-10 rounded-lg border border-line bg-background px-2 text-sm text-foreground focus:border-gold focus:outline-none">
              {SORTS.map((s) => <option key={s.value} value={s.value}>{s.label}</option>)}
            </select>
          </label>
        </div>
      </div>

      {isError && !data ? (
        <p className="rounded-xl border border-line bg-card p-8 text-center text-sub">فهرست محصولات در دسترس نیست. چند لحظهٔ دیگر دوباره امتحان کنید.</p>
      ) : isPending && !data ? (
        <div className="grid grid-cols-2 gap-3 sm:gap-[18px] lg:grid-cols-3 xl:grid-cols-4">{Array.from({ length: 4 }, (_, i) => <ProductCardSkeleton key={i} />)}</div>
      ) : data && data.length === 0 ? (
        <p className="rounded-xl border border-line bg-card p-8 text-center text-sub">محصولی با این ویژگی‌ها نداریم. فیلترها را تغییر دهید.</p>
      ) : (
        <div className="grid grid-cols-2 gap-3 sm:gap-[18px] lg:grid-cols-3 xl:grid-cols-4 [&>*]:min-w-0">
          {data?.map((p) => <ProductCard key={p.id} p={p} />)}
        </div>
      )}
    </>
  )
}
