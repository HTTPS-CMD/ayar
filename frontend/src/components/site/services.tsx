import { Flame, Hammer, RefreshCcw, ShieldCheck, ShoppingBag, Ship } from "lucide-react"
import { SectionHead } from "./section-head"
import { toFaDigits } from "@/lib/format"

const SERVICES = [
  { icon: ShoppingBag, title: "خرید و فروش طلا و نقرهٔ خام", text: "خرید و فروش انواع طلا و نقرهٔ خام با قیمت لحظه‌ای بازار و تسویهٔ سریع." },
  { icon: Ship, title: "واردات و صادرات", text: "واردات و صادرات نقرهٔ خام و آلیاژی برای تولیدکنندگان و صنعت." },
  { icon: Flame, title: "تخلیص و ریفاینری", text: "تخلیص طلا و نقره و رساندن به عیار استاندارد با کنترل دقیق کیفیت." },
  { icon: RefreshCcw, title: "بازیابی طلا و نقره", text: "بازیابی فلز گران‌بها از ضایعات و آلیاژها با بیشترین راندمان." },
  { icon: Hammer, title: "تولید شمش طلا و نقره", text: "تولیدکنندهٔ شمش طلا و نقره در وزن‌های مختلف با عیار تضمین‌شده." },
  { icon: ShieldCheck, title: "عیارسنجی و ضمانت", text: "عیارسنجی دقیق، گواهی عیار و ضمانت اصالت برای هر شمش." },
]

export function Services() {
  return (
    <section id="services" aria-labelledby="services-title" className="scroll-mt-24 pt-[72px]">
      <div className="wrap">
        <SectionHead id="services-title" kicker="خدمات زر سیم عیار دماوند" title="از مادهٔ خام تا شمش عیاردار" sub="زنجیرهٔ کامل طلا و نقره زیر یک سقف" />
        <ul className="grid gap-[18px] sm:grid-cols-2 lg:grid-cols-3">
          {SERVICES.map(({ icon: Icon, title, text }, i) => (
            <li key={title} className="relative overflow-hidden rounded-[20px] border border-line bg-white p-6 transition hover:border-gold hover:shadow-[0_14px_34px_rgba(28,26,23,.08)]">
              <span className="absolute left-5 top-4 text-[44px] font-black text-[#F2ECE0]" aria-hidden="true">{toFaDigits(`0${i + 1}`)}</span>
              <span className="relative mb-4 grid size-[50px] place-items-center rounded-[14px] bg-ink"><Icon className="size-6 text-gold" strokeWidth={1.8} /></span>
              <h3 className="relative text-[17px] font-extrabold">{title}</h3>
              <p className="relative mt-2 text-sm leading-8 text-sub">{text}</p>
            </li>
          ))}
        </ul>
      </div>
    </section>
  )
}
