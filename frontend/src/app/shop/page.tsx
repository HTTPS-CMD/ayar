import type { Metadata } from "next"
import { Suspense } from "react"
import { shop } from "@/lib/shop"
import { ShopBrowser } from "@/components/shop/shop-browser"

export const revalidate = 10

export const metadata: Metadata = {
  title: "فروشگاه شمش طلا و نقره",
  description: "خرید شمش نقرهٔ ۹۹۹٫۹ و شمش طلا با قیمت لحظه‌ای؛ قیمت هر شمش = وزن × نرخ روز × (۱ + اجرت). تحویل حضوری در بازار بزرگ حکیم اصفهان یا ارسال بیمه‌شده.",
}

export default async function ShopPage() {
  const products = await shop.products({}, { next: { revalidate: 10 } }).catch(() => null)
  return (
    <div className="wrap pb-6 pt-8 sm:pt-12">
      <div className="mb-6">
        <div className="section-kicker mb-1.5">فروشگاه</div>
        <h1 className="text-[26px] font-black sm:text-[32px]">شمش طلا و نقره</h1>
        <p className="mt-2 max-w-2xl text-sm leading-7 text-sub">
          قیمت هر شمش لحظه‌به‌لحظه از نرخ روز ساخته می‌شود: وزن × نرخ هر گرم همان عیار × (۱ + اجرت ساخت). هنگام پرداخت، قیمت سبد شما ۵ دقیقه ثابت می‌ماند.
        </p>
      </div>
      <Suspense>
        <ShopBrowser initial={products} />
      </Suspense>
    </div>
  )
}
