import Link from "next/link"
import { getInitialPrices } from "@/lib/api"
import { HeroLive } from "@/components/prices/hero-live"
import { PriceBoard } from "@/components/prices/price-board"
import { HomeChart } from "@/components/prices/home-chart"
import { Calculator } from "@/components/prices/calculator"
import { Mountains } from "@/components/site/mountains"
import { SectionHead } from "@/components/site/section-head"
import { Services } from "@/components/site/services"
import { SellBand } from "@/components/site/sell-band"
import { Contact } from "@/components/site/contact"
import { HomeShop } from "@/components/shop/home-shop"
import { shop } from "@/lib/shop"

export const revalidate = 10

export default async function Home() {
  const [prices, products] = await Promise.all([getInitialPrices(), shop.products({ limit: 4 }, { next: { revalidate: 10 } }).catch(() => null)])

  return (
    <>
      <div className="relative overflow-hidden bg-[linear-gradient(180deg,var(--ink)_0%,#211E1A_100%)] pb-[100px] pt-7 text-white sm:pb-[130px] sm:pt-[52px]">
        <Mountains className="pointer-events-none absolute inset-x-0 bottom-0 h-[78%] w-full opacity-55" />
        <div className="wrap relative grid items-center gap-10 lg:grid-cols-[1.05fr_.95fr] lg:gap-14">
          <div>
            <span className="inline-flex items-center gap-2 rounded-full border border-gold/30 bg-gold/10 px-3.5 py-1.5 text-[13px] text-gold-light">
              <i className="inline-block size-[7px] rounded-full bg-gold" /> قیمت زنده طلا و نقره · اصفهان، بازار بزرگ حکیم
            </span>
            <h1 className="mb-3.5 mt-[18px] text-[30px] font-black leading-[1.4] tracking-tight sm:text-[46px]">
              عیارِ واقعی،<br /><span className="gold-text">از معدن تا شمش</span>
            </h1>
            <p className="max-w-[540px] text-[15px] leading-8 text-[#BDB4A4] sm:text-[17px] sm:leading-9">
              خرید و فروش طلا و نقرهٔ خام، تخلیص و ریفاینری، و تولید شمش طلا و نقره با عیار تضمین‌شده؛ با قیمت لحظه‌ای و فرمول شفاف.
            </p>
            <div className="mt-7 flex flex-wrap gap-3">
              <Link href="/prices" className="inline-flex h-[46px] items-center rounded-xl bg-gold px-[22px] text-sm font-bold text-ink hover:bg-gold-light">قیمت‌های لحظه‌ای</Link>
              <Link href="#sell" className="inline-flex h-[46px] items-center rounded-xl border border-edge px-[22px] text-sm font-bold text-[#EDE6D8] hover:border-gold hover:text-gold-light">فروش طلا و نقرهٔ شما</Link>
            </div>
            <dl className="mt-9 flex flex-wrap gap-5 text-[13px] text-[#A89F8F] sm:gap-8">
              <div><dt className="block text-lg font-extrabold text-white sm:text-xl">تولیدکننده</dt><dd>شمش طلا و نقره</dd></div>
              <div><dt className="block text-lg font-extrabold text-white sm:text-xl">ریفاینری</dt><dd>تخلیص و بازیابی</dd></div>
              <div><dt className="block text-lg font-extrabold text-white sm:text-xl">واردات و صادرات</dt><dd>نقرهٔ خام و آلیاژ</dd></div>
            </dl>
          </div>
          <HeroLive initial={prices} />
        </div>
      </div>

      <section aria-label="قیمت‌ها" id="prices" className="wrap relative -mt-[84px]">
        <PriceBoard initial={prices} />
      </section>

      <Services />

      <section id="calculator" aria-labelledby="tools-title" className="scroll-mt-24 pt-[72px]">
        <div className="wrap">
          <SectionHead id="tools-title" kicker="ابزار بازار" title="نمودار و ماشین‌حساب" sub="روند قیمت و ارزش فلز شما با نرخ همین لحظه" link={{ href: "/chart", label: "نمودار کامل" }} />
          <div className="grid gap-5 lg:grid-cols-[1.6fr_1fr] [&>*]:min-w-0">
            <HomeChart />
            <Calculator />
          </div>
        </div>
      </section>

      <section id="shop" aria-labelledby="shop-title" className="scroll-mt-24 pt-[72px]">
        <div className="wrap">
          <SectionHead id="shop-title" kicker="فروشگاه" title="شمش طلا و نقره" sub="قیمت هر شمش لحظه‌به‌لحظه = وزن × نرخ روز × (۱ + اجرت ساخت)" link={{ href: "/shop", label: "همهٔ محصولات" }} />
          <HomeShop initial={products} />
        </div>
      </section>

      <SellBand />
      <Contact />
    </>
  )
}
