import type { Metadata } from "next"
import { getInitialPrices } from "@/lib/api"
import { Hero } from "@/components/site/hero"
import { PricePanels } from "@/components/prices/price-panels"
import { HomeChart } from "@/components/prices/home-chart"
import { Calculator } from "@/components/prices/calculator"
import { SectionHead } from "@/components/site/section-head"
import { Services } from "@/components/site/services"
import { SellBand } from "@/components/site/sell-band"
import { Contact } from "@/components/site/contact"
import { WeightStrip } from "@/components/shop/weight-strip"
import { HomeShop } from "@/components/shop/home-shop"
import { shop } from "@/lib/shop"
import { growth } from "@/lib/growth"
import { PostCard } from "@/components/growth/post-card"

export const metadata: Metadata = { alternates: { canonical: "/" } }

export const revalidate = 10

export default async function Home() {
  const [prices, products, all, posts] = await Promise.all([
    getInitialPrices(),
    shop.products({ limit: 4 }, { next: { revalidate: 10 } }).catch(() => null),
    shop.products({}, { next: { revalidate: 300 } }).catch(() => null),
    growth.posts({ per_page: 3 }, { next: { revalidate: 300 } }).then((r) => r.posts).catch(() => []),
  ])
  return (
    <>
      <Hero prices={prices} />

      <section id="prices" aria-labelledby="prices-title" className="pb-[var(--padb)] pt-6">
        <div className="wrap">
          <SectionHead id="prices-title" kicker="تابلوی زنده" title="قیمت لحظه‌ای طلا، نقره و ارز" sub="نقطهٔ سبز یعنی قیمت همین حالا به‌روز می‌شود؛ ردیف کم‌رنگ یعنی منبع آن قیمت فعلاً متوقف است." link={{ href: "/prices", label: "جدول کامل قیمت‌ها" }} />
          <PricePanels initial={prices} />
        </div>
      </section>

      <Services />

      <section id="calculator" aria-labelledby="tools-title" className="section">
        <div className="wrap">
          <SectionHead id="tools-title" kicker="ابزار بازار" title="نمودار و ماشین‌حساب" sub="روند قیمت و ارزش فلز شما با نرخ همین لحظه." link={{ href: "/chart", label: "نمودار کامل" }} />
          <div data-reveal className="grid gap-4 lg:grid-cols-[1.6fr_1fr] [&>*]:min-w-0">
            <HomeChart />
            <Calculator />
          </div>
        </div>
      </section>

      <section id="shop" aria-labelledby="shop-title" className="section">
        <div className="wrap">
          <SectionHead id="shop-title" kicker="فروشگاه" title="شمش طلا و نقره" sub="قیمت هر شمش لحظه‌به‌لحظه: وزن × نرخ روز × (۱ + اجرت ساخت)." link={{ href: "/shop", label: "همهٔ محصولات" }} />
          {all && <WeightStrip products={all} />}
          <HomeShop initial={products} />
        </div>
      </section>

      <SellBand />

      {posts.length > 0 && (
        <section aria-labelledby="mag-title" className="section">
          <div className="wrap">
            <SectionHead id="mag-title" kicker="مجله" title="راهنمای خرید و تحلیل بازار" link={{ href: "/mag", label: "همهٔ مقاله‌ها" }} />
            <div data-reveal className={`grid gap-4 sm:grid-cols-2 ${posts.length >= 3 ? "lg:grid-cols-3" : ""}`}>{posts.map((p) => <PostCard key={p.slug} p={p} />)}</div>
          </div>
        </section>
      )}

      <Contact />
    </>
  )
}
