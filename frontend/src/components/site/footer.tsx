import Link from "next/link"
import { Logo } from "./logo"

export function Footer() {
  return (
    <footer className="relative mt-20 bg-ink pb-6 pt-12 text-sm text-[#BDB4A4] before:absolute before:left-1/2 before:top-0 before:h-0.5 before:w-40 before:-translate-x-1/2 before:bg-gold">
      <div className="wrap">
        <div className="grid gap-8 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
          <div>
            <div className="mb-4"><Logo /></div>
            <p className="leading-8">
              خرید و فروش انواع طلا و نقرهٔ خام، واردات و صادرات نقرهٔ خام و آلیاژی، تخلیص، ریفاینری و بازیابی طلا و نقره، تولیدکنندهٔ شمش‌های طلا و نقره.
            </p>
          </div>
          <FooterCol title="قیمت‌ها" links={[["/prices", "قیمت نقره ایران"], ["/prices#gold", "قیمت طلا"], ["/prices#global", "نقرهٔ جهانی و حواله"], ["/chart", "نمودار قیمت"]]} />
          <FooterCol title="ابزارها" links={[["/#calculator", "ماشین‌حساب ارزش"], ["/chart?slug=gold-18", "نمودار طلای ۱۸"], ["/chart?slug=xag-usd", "نمودار اونس نقره"]]} />
          <FooterCol title="عیار" links={[["/shop", "فروشگاه شمش"], ["/#services", "خدمات ریفاینری"], ["/#sell", "فروش به ما"], ["/#contact", "تماس و آدرس"]]} />
        </div>
        <div className="mt-8 flex flex-wrap justify-between gap-2.5 border-t border-[#2E2A24] pt-[18px] text-[12.5px]">
          <span>© ۱۴۰۵ زر سیم عیار دماوند — ayarshemsh.ir</span>
          <span>قیمت‌ها تقریبی است؛ قیمت نهایی معامله هنگام خرید اعلام می‌شود.</span>
        </div>
      </div>
    </footer>
  )
}

function FooterCol({ title, links }: { title: string; links: [string, string][] }) {
  return (
    <div>
      <h2 className="mb-3.5 text-[15px] font-bold text-white">{title}</h2>
      <ul className="space-y-1">
        {links.map(([href, label]) => (
          <li key={href} className="leading-9"><Link href={href} className="hover:text-gold-light">{label}</Link></li>
        ))}
      </ul>
    </div>
  )
}
