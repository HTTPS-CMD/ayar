"use client"

import Link from "next/link"
import { useRouter } from "next/navigation"
import { Minus, Plus, Trash2 } from "lucide-react"
import { useProducts } from "@/hooks/use-shop"
import { useCart, useHydrated, useSession } from "@/lib/session"
import { formatPrice, toFaDigits } from "@/lib/format"
import { ProductArt } from "@/components/shop/product-art"

export default function CartPage() {
  const hydrated = useHydrated()
  const lines = useCart((s) => s.lines)
  const { setQuantity, remove } = useCart.getState()
  const signedIn = useSession((s) => !!s.token)
  const router = useRouter()
  const ids = lines.map((l) => l.product_id).sort((a, b) => a - b)
  const { data: products, isPending } = useProducts({ ids }, undefined, ids.length > 0)

  if (!hydrated) return <Shell><p className="py-16 text-center text-sub">در حال بارگذاری…</p></Shell>
  if (lines.length === 0) {
    return (
      <Shell>
        <div className="rounded-[20px] border border-line bg-card px-6 py-16 text-center">
          <p className="text-lg font-bold">سبد خرید شما خالی است</p>
          <p className="mt-2 text-sm text-sub">شمش‌های طلا و نقره را در فروشگاه ببینید.</p>
          <Link href="/shop" className="mt-6 inline-flex h-[46px] items-center rounded-xl bg-gold px-6 text-sm font-bold text-ink hover:bg-gold-light">رفتن به فروشگاه</Link>
        </div>
      </Shell>
    )
  }

  const rows = lines.map((l) => ({ line: l, p: products?.find((p) => p.id === l.product_id) }))
  const unavailable = !isPending && rows.some((r) => !r.p || !r.p.in_stock || r.p.price === null || r.line.quantity > r.p.stock)
  const total = rows.reduce((sum, r) => sum + (r.p?.price ?? 0) * r.line.quantity, 0)

  const checkout = () => router.push(signedIn ? "/checkout" : "/login?next=/checkout")

  return (
    <Shell>
      <div className="grid gap-6 lg:grid-cols-[1fr_340px] [&>*]:min-w-0">
        <ul className="space-y-3" aria-label="کالاهای سبد">
          {rows.map(({ line, p }) => (
            <li key={line.product_id} className="flex gap-3 rounded-[18px] border border-line bg-card p-3 sm:gap-4 sm:p-4">
              {p ? <ProductArt p={p} className="size-20 shrink-0 rounded-xl [&>div]:scale-50 sm:size-24" /> : <div className="size-20 shrink-0 rounded-xl bg-line sm:size-24" />}
              <div className="min-w-0 flex-1">
                <div className="flex items-start justify-between gap-2">
                  {p ? <Link href={`/shop/${p.slug}`} className="font-bold leading-7 hover:text-gold-dark">{p.name}</Link> : <span className="text-sub">{isPending ? "…" : "این محصول دیگر فروخته نمی‌شود"}</span>}
                  <button type="button" onClick={() => remove(line.product_id)} aria-label="حذف از سبد" className="grid size-9 shrink-0 place-items-center rounded-lg text-mute hover:bg-background hover:text-down"><Trash2 className="size-4" /></button>
                </div>
                {p && !p.in_stock && <p className="text-xs font-bold text-down">ناموجود شد؛ لطفاً حذف کنید.</p>}
                {p && p.in_stock && line.quantity > p.stock && <p className="text-xs font-bold text-down">فقط {toFaDigits(p.stock)} عدد موجود است.</p>}
                <div className="mt-2 flex flex-wrap items-end justify-between gap-2">
                  <div className="flex h-10 items-center rounded-lg border border-line" role="group" aria-label="تعداد">
                    <button type="button" onClick={() => setQuantity(line.product_id, line.quantity + 1)} aria-label="یکی بیشتر" className="grid size-10 place-items-center text-sub hover:text-foreground"><Plus className="size-4" /></button>
                    <output className="num w-7 text-center font-bold">{toFaDigits(line.quantity)}</output>
                    <button type="button" onClick={() => setQuantity(line.product_id, line.quantity - 1)} disabled={line.quantity <= 1} aria-label="یکی کمتر" className="grid size-10 place-items-center text-sub hover:text-foreground disabled:opacity-30"><Minus className="size-4" /></button>
                  </div>
                  {p?.price != null && (
                    <div className="text-left">
                      <div className="num font-extrabold">{formatPrice(p.price * line.quantity)}</div>
                      <small className="text-xs text-sub">تومان</small>
                    </div>
                  )}
                </div>
              </div>
            </li>
          ))}
        </ul>

        <aside className="h-fit rounded-[20px] bg-ink p-5 text-white lg:sticky lg:top-24">
          <div className="flex justify-between text-sm text-[#BDB4A4]"><span>جمع تقریبی</span><span>با نرخ همین لحظه</span></div>
          <div className="mt-1 text-[28px] font-black text-gold-light"><span className="num">{formatPrice(total)}</span> <small className="text-sm font-medium text-[#BDB4A4]">تومان</small></div>
          <p className="mt-3 text-[12.5px] leading-6 text-[#A89F8F]">در مرحلهٔ بعد قیمت سبد شما برای ۵ دقیقه قفل می‌شود تا با خیال راحت پرداخت کنید.</p>
          <button type="button" onClick={checkout} disabled={isPending || unavailable} className="mt-4 h-[50px] w-full rounded-xl bg-gold text-[15px] font-bold text-ink hover:bg-gold-light disabled:cursor-not-allowed disabled:opacity-50">
            {signedIn ? "ادامه و ثبت سفارش" : "ورود و ثبت سفارش"}
          </button>
          <Link href="/shop" className="mt-3 block text-center text-sm text-[#CFC7B8] hover:text-gold-light">ادامهٔ خرید</Link>
        </aside>
      </div>
    </Shell>
  )
}

function Shell({ children }: { children: React.ReactNode }) {
  return (
    <div className="wrap pb-6 pt-8 sm:pt-12">
      <h1 className="mb-6 text-[26px] font-black">سبد خرید</h1>
      {children}
    </div>
  )
}
