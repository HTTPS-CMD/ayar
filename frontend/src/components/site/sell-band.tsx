import Link from "next/link"
import { Arrow } from "./arrow"
import { Mountains } from "./mountains"

const STEPS = ["تماس و اعلام نوع و وزن فلز", "عیارسنجی دقیق در دفتر بازار حکیم", "اعلام قیمت با نرخ همان لحظه", "تسویهٔ سریع"]

export function SellBand() {
  return (
    <section id="sell" aria-labelledby="sell-title" className="section">
      <div className="wrap">
        <div data-reveal className="relative isolate overflow-hidden rounded-[28px] border border-line bg-card p-6 sm:p-10 lg:p-14">
          <Mountains className="absolute inset-x-0 bottom-0 -z-10 h-full w-full opacity-60" />
          <span aria-hidden="true" className="absolute inset-x-12 top-0 h-px bg-[linear-gradient(to_left,transparent,var(--gold),transparent)] opacity-60" />
          <div className="grid items-center gap-10 lg:grid-cols-2 lg:gap-14">
            <div>
              <h2 id="sell-title" className="t-h2">طلا و نقرهٔ خود را <span className="gold-text">با قیمت روز</span> به عیار بفروشید</h2>
              <p className="measure mt-3 text-[15.5px] leading-8 text-sub">شمش، ساچمه، آبشده یا نقرهٔ متفرقه را می‌خریم. قیمت نهایی پس از عیارسنجی در محل و بر اساس نرخ همان لحظه اعلام و تسویه می‌شود.</p>
              <div className="mt-7 flex flex-col gap-3 sm:flex-row">
                <Link href="/sell" className="btn btn-primary btn-lg">ثبت درخواست فروش <Arrow /></Link>
                <Link href="/#contact" className="btn btn-secondary btn-lg">آدرس دفتر</Link>
              </div>
            </div>
            <ol className="grid gap-3">
              {STEPS.map((s, i) => (
                <li key={s} className="flex h-14 items-center gap-4 rounded-2xl border border-line bg-background/70 px-4 text-[15.5px] font-medium transition-colors hover:border-[var(--hair-gold)]">
                  <span className="grid size-8 flex-none place-items-center rounded-[10px] bg-[linear-gradient(160deg,var(--gold-light),var(--gold))] text-sm font-bold text-on-gold" aria-hidden="true">{"۱۲۳۴"[i]}</span>
                  {s}
                </li>
              ))}
            </ol>
          </div>
        </div>
      </div>
    </section>
  )
}
