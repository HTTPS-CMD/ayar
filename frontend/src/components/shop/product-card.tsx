import Link from "next/link"
import type { Product } from "@/lib/shop"
import { formatPrice } from "@/lib/format"
import { Flash } from "@/components/prices/flash"
import { ProductArt, purityLabel } from "./product-art"
import { AddToCart } from "./add-to-cart"

export function ProductCard({ p }: { p: Product }) {
  return (
    <Link
      href={`/shop/${p.slug}`}
      className="group block overflow-hidden rounded-[20px] border border-line bg-card transition duration-200 hover:-translate-y-[3px] hover:border-gold hover:shadow-[0_16px_36px_rgba(28,26,23,.1)]"
    >
      <ProductArt p={p} className="h-[180px] sm:h-[210px]" />
      <div className="p-3 sm:p-4">
        <h3 className="text-[14px] font-bold leading-7 sm:text-[15px] sm:leading-8">{p.name}</h3>
        <div className="mb-3 mt-2 flex flex-wrap gap-1 text-[11px] text-sub sm:gap-1.5 sm:text-[11.5px]">
          <span className="rounded-md bg-background px-2 py-0.5">{p.weight_label}</span>
          <span className="rounded-md bg-background px-2 py-0.5">عیار {purityLabel(p.purity)}</span>
          <span className="rounded-md bg-background px-2 py-0.5">{p.make_label}</span>
          {p.is_sample && <span className="rounded-md bg-gold-bg px-2 py-0.5 text-gold-text">نمونه</span>}
        </div>
        <div className="flex items-end justify-between gap-1.5 sm:items-center sm:gap-2">
          {p.in_stock && p.price !== null ? (
            <div className="min-w-0">
              <Flash value={p.price} className="num block whitespace-nowrap text-[15px] font-extrabold sm:text-[19px]">{formatPrice(p.price)}</Flash>
              <small className="block text-xs text-sub">تومان<span className="hidden sm:inline"> · قیمت لحظه‌ای</span></small>
            </div>
          ) : (
            <span className="text-sm font-bold text-mute">{p.in_stock ? "قیمت در دسترس نیست" : "ناموجود"}</span>
          )}
          <AddToCart p={p} />
        </div>
      </div>
    </Link>
  )
}

export function ProductCardSkeleton() {
  return (
    <div className="overflow-hidden rounded-[20px] border border-line bg-card" aria-hidden>
      <div className="h-[180px] animate-pulse bg-ink/80 sm:h-[210px]" />
      <div className="space-y-3 p-4">
        <div className="h-5 w-3/4 animate-pulse rounded bg-line" />
        <div className="h-4 w-1/2 animate-pulse rounded bg-line" />
        <div className="h-7 w-2/3 animate-pulse rounded bg-line" />
      </div>
    </div>
  )
}
