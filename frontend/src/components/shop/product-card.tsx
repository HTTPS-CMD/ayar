import Link from "next/link"
import type { Product } from "@/lib/shop"
import { formatPrice } from "@/lib/format"
import { Flash } from "@/components/prices/flash"
import { ProductArt, purityLabel } from "./product-art"
import { AddToCart } from "./add-to-cart"

export function ProductCard({ p }: { p: Product }) {
  return (
    <Link href={`/shop/${p.slug}`} className="card-base group flex flex-col overflow-hidden">
      <ProductArt p={p} className="aspect-[4/3]" />
      <div className="flex flex-1 flex-col border-t border-line p-3.5 sm:p-5">
        <h3 className="text-[15px] font-medium leading-7 sm:text-[17px]">{p.name}</h3>
        <p className="mt-1 text-[13px] text-sub">
          {p.weight_label} · عیار {purityLabel(p.purity)} · {p.make_label}{p.is_sample && " · نمونه"}
        </p>
        <div className="mt-auto flex items-end justify-between gap-2 pt-4">
          {p.in_stock && p.price !== null ? (
            <div className="min-w-0">
              <Flash value={p.price} className="num block whitespace-nowrap text-[14.5px] font-semibold sm:text-[20px]">{formatPrice(p.price)}</Flash>
              <small className="block text-[13px] text-sub">تومان</small>
            </div>
          ) : (
            <span className="text-sm font-medium text-mute">{p.in_stock ? "قیمت در دسترس نیست" : "ناموجود"}</span>
          )}
          <AddToCart p={p} />
        </div>
      </div>
    </Link>
  )
}

export function ProductCardSkeleton() {
  return (
    <div className="card-base overflow-hidden" aria-hidden>
      <div className="aspect-[4/3] animate-pulse bg-sand" />
      <div className="space-y-3 p-5">
        <div className="h-5 w-3/4 animate-pulse rounded bg-line" />
        <div className="h-4 w-1/2 animate-pulse rounded bg-line" />
        <div className="h-7 w-2/3 animate-pulse rounded bg-line" />
      </div>
    </div>
  )
}
