import Link from "next/link"
import type { Product } from "@/lib/shop"
import { stampWeight } from "./product-art"

/** One tile per weight Ayar actually sells, heaviest first; each opens that bar. */
export function WeightStrip({ products }: { products: Product[] }) {
  const seen = new Set<number>()
  const items = [...products]
    .sort((a, b) => b.weight_grams - a.weight_grams)
    .filter((p) => !seen.has(p.weight_grams) && seen.add(p.weight_grams))
    .slice(0, 12)
  if (items.length < 3) return null
  return (
    <ul data-reveal className="mb-5 flex gap-2.5 overflow-x-auto pb-1 [scrollbar-width:none]" aria-label="وزن‌های موجود">
      {items.map((p) => (
        <li key={p.id} className="min-w-[92px] flex-1">
          <Link href={`/shop/${p.slug}`} className="card-base card-link block rounded-2xl px-3 py-3 text-center">
            <b className="num block text-[15px] font-semibold lowercase">{stampWeight(p.weight_grams).replace(" ", "")}</b>
            <span className="mt-0.5 block text-[12px] text-mute">{p.weight_label}</span>
          </Link>
        </li>
      ))}
    </ul>
  )
}
