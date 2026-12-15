"use client"

import Link from "next/link"
import { useState } from "react"
import { Minus, Plus, ShieldCheck, Store, Truck } from "lucide-react"
import { useProduct } from "@/hooks/use-shop"
import type { ProductDetail } from "@/lib/shop"
import { formatPrice, toFaDigits } from "@/lib/format"
import { Flash } from "@/components/prices/flash"
import { UpdatedAgo } from "@/components/prices/updated-ago"
import { ProductArt, purityLabel } from "@/components/shop/product-art"
import { AddToCart } from "@/components/shop/add-to-cart"

export function ProductView({ slug, initial }: { slug: string; initial: ProductDetail | null }) {
  const { data: p, isError } = useProduct(slug, initial)
  const [qty, setQty] = useState(1)

  if (!p) {
    return <div className="wrap py-20 text-center text-sub">{isError ? "اطلاعات محصول در دسترس نیست. چند لحظهٔ دیگر دوباره امتحان کنید." : "در حال بارگذاری…"}</div>
  }
  const b = p.breakdown
  const max = Math.max(1, Math.min(p.stock, 100))

  return (
    <div className="wrap pb-6 pt-6 sm:pt-10">
      <nav aria-label="مسیر" className="mb-5 text-[13px] text-sub">
        <Link href="/shop" className="hover:text-gold-dark">فروشگاه</Link>
        <span className="mx-2 text-mute">/</span>
        <span aria-current="page">{p.name}</span>
      </nav>

      <div className="grid gap-6 lg:grid-cols-[1fr_1fr] lg:gap-10 [&>*]:min-w-0">
        <div className="space-y-3">
          <ProductArt p={p} large className="aspect-[4/3] rounded-[24px]" />
          {p.images.length > 1 && (
            <div className="flex gap-2 overflow-x-auto">
              {p.images.slice(1).map((src) => (
                // eslint-disable-next-line @next/next/no-img-element
                <img key={src} src={src} alt="" className="size-20 shrink-0 rounded-xl object-cover" />
              ))}
            </div>
          )}
        </div>

        <div>
          <div className="mb-2 flex flex-wrap gap-1.5 text-[12px] text-sub">
            {p.brand && <span className="rounded-md bg-card px-2 py-0.5 ring-1 ring-line">{p.brand.name}</span>}
            <span className="rounded-md bg-card px-2 py-0.5 ring-1 ring-line">{p.make_label}</span>
            {p.is_sample && <span className="rounded-md bg-gold-bg px-2 py-0.5 text-gold-text">محصول نمونه</span>}
          </div>
          <h1 className="text-[24px] font-black leading-[1.6] sm:text-[30px]">{p.name}</h1>
          <dl className="mt-3 grid grid-cols-3 gap-2 text-center">
            <Spec label="وزن" value={p.weight_label} />
            <Spec label="عیار" value={purityLabel(p.purity)} />
            <Spec label="فلز" value={p.metal === "gold" ? "طلا" : "نقره"} />
          </dl>

          <div className="mt-5 rounded-[20px] bg-ink p-5 text-white">
            <div className="flex items-center justify-between gap-3 text-[13px] text-[#BDB4A4]">
              <span>قیمت همین لحظه</span>
              {p.price_at && <UpdatedAgo at={p.price_at} stale={!!p.price_stale} />}
            </div>
            {p.price !== null ? (
              <div className="mt-1.5 text-[30px] font-black text-gold-light sm:text-[36px]">
                <Flash value={p.price} className="num px-1">{formatPrice(p.price)}</Flash>
                <small className="mr-1.5 text-sm font-medium text-[#BDB4A4]">تومان</small>
              </div>
            ) : (
              <div className="mt-2 text-lg font-bold text-[#BDB4A4]">قیمت در دسترس نیست</div>
            )}

            {b && (
              <details className="group mt-3 border-t border-[#2E2A24] pt-3 text-[13px]">
                <summary className="cursor-pointer list-none font-bold text-gold-light marker:hidden">
                  این قیمت چطور ساخته شده؟ <span className="text-[#8C8476] group-open:hidden">(نمایش)</span>
                </summary>
                <dl className="mt-3 space-y-2 text-[#CFC7B8]">
                  <Row label={`${b.base_name ?? "نرخ پایه"} (هر گرم)`} value={formatPrice(b.base_rate)} />
                  <Row label={`ارزش فلز: ${p.weight_label} × نرخ هر گرم`} value={formatPrice(b.metal_value)} />
                  <Row label={`اجرت ساخت (${toFaDigits(Math.round(b.wage_pct * 10000) / 100)}٪)`} value={formatPrice(b.wage)} />
                  {b.fixed_fee > 0 && <Row label="بسته‌بندی و گواهی" value={formatPrice(b.fixed_fee)} />}
                  {Math.abs(b.rounding) >= 1 && <Row label="گرد کردن" value={`${b.rounding > 0 ? "+" : "−"}${formatPrice(Math.abs(b.rounding))}`} />}
                  <div className="flex justify-between border-t border-[#2E2A24] pt-2 font-bold text-white">
                    <dt>قیمت نهایی</dt>
                    <dd className="num">{p.price !== null ? formatPrice(p.price) : "—"}</dd>
                  </div>
                </dl>
              </details>
            )}
          </div>

          <div className="mt-4 flex items-stretch gap-3">
            <div className="flex h-[52px] items-center rounded-xl border border-line bg-card" role="group" aria-label="تعداد">
              <button type="button" onClick={() => setQty((q) => Math.min(max, q + 1))} disabled={qty >= max} aria-label="یکی بیشتر" className="grid size-[50px] place-items-center text-sub hover:text-foreground disabled:opacity-30"><Plus className="size-4" /></button>
              <output aria-live="polite" className="num w-8 text-center font-bold">{toFaDigits(qty)}</output>
              <button type="button" onClick={() => setQty((q) => Math.max(1, q - 1))} disabled={qty <= 1} aria-label="یکی کمتر" className="grid size-[50px] place-items-center text-sub hover:text-foreground disabled:opacity-30"><Minus className="size-4" /></button>
            </div>
            <AddToCart p={p} quantity={qty} full />
          </div>
          <p className="mt-2 text-[12.5px] text-sub">
            {p.in_stock ? (p.stock <= 3 ? `فقط ${toFaDigits(p.stock)} عدد باقی مانده` : "موجود در انبار عیار") : "فعلاً موجود نیست؛ برای سفارش تماس بگیرید."}
          </p>

          <ul className="mt-5 grid gap-2.5 text-sm text-sub">
            <li className="flex items-center gap-2.5"><ShieldCheck className="size-5 shrink-0 text-gold-dark" /> پلمب و گواهی عیار تولیدکننده</li>
            <li className="flex items-center gap-2.5"><Store className="size-5 shrink-0 text-gold-dark" /> تحویل حضوری در دفتر عیار، بازار بزرگ حکیم اصفهان</li>
            <li className="flex items-center gap-2.5"><Truck className="size-5 shrink-0 text-gold-dark" /> یا ارسال با پست بیمه‌شده به سراسر ایران</li>
          </ul>

          {(p.description || Object.keys(p.specs).length > 0) && (
            <section className="mt-6 rounded-[18px] border border-line bg-card p-5">
              <h2 className="mb-3 font-bold">مشخصات</h2>
              {p.description && <p className="mb-4 text-sm leading-7 text-sub">{p.description}</p>}
              <dl className="divide-y divide-line text-sm">
                {Object.entries(p.specs).map(([k, v]) => (
                  <div key={k} className="flex justify-between gap-4 py-2.5"><dt className="text-sub">{k}</dt><dd className="font-medium">{v}</dd></div>
                ))}
              </dl>
            </section>
          )}
        </div>
      </div>
    </div>
  )
}

function Spec({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-xl border border-line bg-card px-2 py-2.5">
      <dt className="text-[11.5px] text-sub">{label}</dt>
      <dd className="mt-0.5 font-bold">{value}</dd>
    </div>
  )
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex justify-between gap-3">
      <dt>{label}</dt>
      <dd className="num whitespace-nowrap">{value}</dd>
    </div>
  )
}
