import { Mountains } from "./mountains"
import { PHONE } from "./header"

export function SellBand() {
  return (
    <section id="sell" aria-labelledby="sell-title" className="wrap scroll-mt-24">
      <div className="relative mt-[72px] grid items-center gap-8 overflow-hidden rounded-[26px] bg-ink p-6 text-white sm:p-10 lg:grid-cols-[1.3fr_1fr]">
        <Mountains className="pointer-events-none absolute inset-0 size-full opacity-35" />
        <div className="relative">
          <h2 id="sell-title" className="text-[22px] font-black leading-[1.6] sm:text-[28px]">
            طلا و نقرهٔ خود را <span className="gold-text">با قیمت روز</span> به عیار بفروشید
          </h2>
          <p className="mt-2 leading-8 text-[#BDB4A4]">
            شمش، ساچمه، آب‌شده یا نقرهٔ متفرقه؛ پس از عیارسنجی در محل، قیمت نهایی بر اساس نرخ لحظه‌ای اعلام و تسویه می‌شود.
          </p>
          <div className="mt-5 flex flex-wrap gap-3">
            <a href={`tel:${PHONE.tel}`} className="inline-flex h-[46px] items-center rounded-xl bg-gold px-[22px] text-sm font-bold text-ink hover:bg-gold-light">تماس برای فروش</a>
            <a href="#contact" className="inline-flex h-[46px] items-center rounded-xl border border-edge px-[22px] text-sm font-bold text-[#EDE6D8] hover:border-gold hover:text-gold-light">آدرس دفتر</a>
          </div>
        </div>
        <ol className="relative grid gap-3">
          {["تماس و اعلام نوع و وزن فلز", "عیارسنجی دقیق در دفتر بازار حکیم", "اعلام قیمت با نرخ لحظه‌ای", "تسویهٔ سریع"].map((s, i) => (
            <li key={s} className="flex items-center gap-3 rounded-[14px] border border-edge bg-white/[.04] px-4 py-3.5 font-semibold">
              <span className="grid size-7 flex-none place-items-center rounded-lg bg-gold text-[13px] font-black text-ink" aria-hidden="true">{"۱۲۳۴"[i]}</span>
              {s}
            </li>
          ))}
        </ol>
      </div>
    </section>
  )
}
