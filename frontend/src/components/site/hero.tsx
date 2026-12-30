import Link from "next/link"
import type { Prices } from "@/lib/api"
import { HeroLive } from "@/components/prices/hero-live"
import { Arrow } from "./arrow"
import { Mountains } from "./mountains"

const FACTS = [
  ["تولیدکننده", "شمش طلا و نقره"],
  ["ریفاینری", "تخلیص و بازیابی"],
  ["واردات و صادرات", "نقرهٔ خام و آلیاژ"],
]

/** The opening screen: what Ayar is on one side, the live price on the other, Damavand behind both. */
export function Hero({ prices }: { prices: Prices | null }) {
  return (
    <section aria-labelledby="hero-title" className="relative isolate overflow-hidden">
      <div aria-hidden="true" className="pointer-events-none absolute inset-0 -z-10">
        <div className="absolute inset-0 bg-[radial-gradient(60%_55%_at_82%_0%,color-mix(in_oklab,var(--season-glow,var(--gold))_13%,transparent),transparent_72%)]" />
        <Mountains className="absolute inset-x-0 bottom-0 h-[78%] w-full" />
        <div className="absolute inset-x-0 bottom-0 h-44 bg-gradient-to-t from-background to-transparent" />
      </div>

      <div className="wrap grid items-center gap-10 pb-12 pt-10 lg:grid-cols-[minmax(0,1.08fr)_auto_minmax(0,.92fr)] lg:gap-12 lg:pb-24 lg:pt-20">
        <div>
          <p className="enter inline-flex items-center gap-2.5 rounded-full border border-[var(--hair-gold)] bg-gold-bg py-1.5 pl-4 pr-3 text-[13px] font-medium text-gold-text">
            <span className="live-dot size-1.5 rounded-full bg-gold" aria-hidden="true" />
            قیمت زندهٔ طلا و نقره · اصفهان، بازار بزرگ حکیم
          </p>
          <h1 id="hero-title" className="t-h1 enter enter-2 mt-5">
            عیارِ واقعی،
            <br />
            <span className="gold-text">از معدن تا شمش</span>
          </h1>
          <p className="t-lead measure enter enter-3 mt-5">
            خرید و فروش طلا و نقرهٔ خام، تخلیص و ریفاینری، و تولید شمش طلا و نقره با عیار تضمین‌شده؛ با قیمت لحظه‌ای و فرمول روشن.
          </p>
          <div className="enter enter-4 mt-8 flex flex-col gap-3 sm:flex-row">
            <Link href="/prices" className="btn btn-primary btn-lg">قیمت‌های لحظه‌ای <Arrow /></Link>
            <Link href="/sell" className="btn btn-secondary btn-lg">فروش طلا و نقرهٔ شما</Link>
          </div>
          <dl className="enter enter-4 mt-10 grid grid-cols-3 gap-4 sm:max-w-lg sm:gap-8">
            {FACTS.map(([t, d]) => (
              <div key={t} className="border-r border-[var(--hair-gold)] pr-3 sm:pr-4">
                <dt className="text-[15px] font-semibold sm:text-[17px]">{t}</dt>
                <dd className="mt-0.5 text-[12px] text-sub sm:text-[13px]">{d}</dd>
              </div>
            ))}
          </dl>
        </div>

        <div aria-hidden="true" className="relative hidden h-[420px] w-px self-center bg-[linear-gradient(to_bottom,transparent,var(--gold)_18%,var(--gold)_55%,transparent)] opacity-70 lg:block">
          <svg viewBox="0 0 24 24" className="twinkle absolute -right-[11px] top-[14%] size-6 text-gold">
            <path fill="currentColor" d="M12 0c.6 6.6 4.8 10.8 12 12-7.2 1.2-11.4 5.4-12 12-.6-6.6-4.8-10.8-12-12 7.2-1.2 11.400-5.4 12-12Z" />
          </svg>
        </div>

        <HeroLive initial={prices} className="enter enter-3" />
      </div>
    </section>
  )
}
