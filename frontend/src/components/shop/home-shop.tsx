"use client"

import { useProducts } from "@/hooks/use-shop"
import type { Product } from "@/lib/shop"
import { ProductCard, ProductCardSkeleton } from "./product-card"

/** Four products on the home page, priced live. */
export function HomeShop({ initial }: { initial: Product[] | null }) {
  const { data } = useProducts({ limit: 4 }, initial)
  if (data && data.length === 0) return null
  return (
    <div className="grid grid-cols-2 gap-3 sm:gap-[18px] lg:grid-cols-4 [&>*]:min-w-0">
      {data ? data.map((p) => <ProductCard key={p.id} p={p} />) : Array.from({ length: 4 }, (_, i) => <ProductCardSkeleton key={i} />)}
    </div>
  )
}
