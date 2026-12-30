import type { CSSProperties } from "react"
import { Flame, Hammer, RefreshCcw, ShieldCheck, ShoppingBag, Ship } from "lucide-react"
import { SectionHead } from "./section-head"

const SERVICES = [
  { icon: ShoppingBag, title: "خرید و فروش طلا و نقرهٔ خام", text: "خرید و فروش انواع طلا و نقرهٔ خام با قیمت لحظه‌ای بازار و تسویهٔ سریع." },
  { icon: Ship, title: "واردات و صادرات", text: "واردات و صادرات نقرهٔ خام و آلیاژی برای تولیدکنندگان و صنعت." },
  { icon: Flame, title: "تخلیص و ریفاینری", text: "تخلیص طلا و نقره و رساندن به عیار استاندارد با کنترل دقیق کیفیت." },
  { icon: RefreshCcw, title: "بازیابی طلا و نقره", text: "بازیابی فلز گران‌بها از ضایعات و آلیاژها با بیشترین راندمان." },
  { icon: Hammer, title: "تولید شمش طلا و نقره", text: "تولید شمش طلا و نقره در وزن‌های مختلف با عیار تضمین‌شده." },
  { icon: ShieldCheck, title: "عیارسنجی و ضمانت", text: "عیارسنجی دقیق، گواهی عیار و ضمانت اصالت برای هر شمش." },
]

export function Services() {
  return (
    <section id="services" aria-labelledby="services-title" className="section">
      <div className="wrap">
        <SectionHead id="services-title" kicker="خدمات زر سیم عیار دماوند" title="از مادهٔ خام تا شمش عیاردار" sub="زنجیرهٔ کامل طلا و نقره زیر یک سقف." />
        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {SERVICES.map(({ icon: Icon, title, text }, i) => (
            <li key={title} data-reveal style={{ "--d": `${(i % 3) * 70}ms` } as CSSProperties} className="card-base card-link group relative overflow-hidden p-6">
              <span className="num absolute left-5 top-3 text-[52px] font-bold leading-none text-ink/[.06] transition-colors duration-300 group-hover:text-gold/25" aria-hidden="true">0{i + 1}</span>
              <span className="relative mb-5 grid size-12 place-items-center rounded-[14px] bg-[linear-gradient(160deg,var(--gold-light),var(--gold))] text-on-gold shadow-[inset_0_1px_0_rgba(255,255,255,.4)] transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:-rotate-6">
                <Icon className="size-[22px]" strokeWidth={1.8} aria-hidden="true" />
              </span>
              <h3 className="relative text-[17px] font-semibold">{title}</h3>
              <p className="relative mt-2 text-[14.5px] leading-8 text-sub">{text}</p>
            </li>
          ))}
        </ul>
      </div>
    </section>
  )
}
