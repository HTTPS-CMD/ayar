import Link from "next/link"
import { Logo } from "./logo"
import { ThemeSwitch } from "@/components/theme/theme-toggle"

/** The directory, on the one dark ground both themes share. */
export function Footer() {
  return (
    <footer className="ground-inverse mt-[var(--padb)] border-t border-white/[.07]">
      <div className="wrap relative py-12 lg:py-16">
        <span aria-hidden="true" className="absolute right-0 top-0 h-px w-24 bg-gold" />
        <div className="grid gap-8 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
          <div>
            <Logo tone="dark" />
            <p className="mt-5 max-w-xs text-[14.5px] leading-8 text-[#B9B3A6]">خرید و فروش انواع طلا و نقرهٔ خام، واردات و صادرات نقرهٔ خام و آلیاژی، تخلیص، ریفاینری و بازیابی، و تولید شمش‌های طلا و نقره.</p>
          </div>
          <FooterCol title="قیمت‌ها" links={[["/prices", "قیمت نقرهٔ ایران"], ["/prices#gold", "قیمت طلا"], ["/prices#global", "نقرهٔ جهانی و حواله"], ["/chart", "نمودار قیمت"]]} />
          <FooterCol title="محصولات" links={[["/shop?metal=silver", "شمش نقره"], ["/shop?metal=gold", "شمش طلا"], ["/shop?make=shot", "ساچمه و نقرهٔ خام"], ["/sell", "فروش به عیار"]]} />
          <FooterCol title="عیار" links={[["/#services", "خدمات ریفاینری"], ["/mag", "مجله"], ["/#contact", "تماس"], ["/account", "حساب کاربری"]]} />
        </div>
        <div className="mt-10 flex flex-col gap-5 border-t border-white/10 pt-6 text-[13px] text-[#A8A49B] lg:flex-row lg:items-center lg:justify-between">
          <span>© ۱۴۰۵ زر سیم عیار دماوند · <span className="num">ayarshemsh.ir</span></span>
          <span>قیمت‌ها تقریبی است؛ قیمت نهایی معامله هنگام خرید اعلام می‌شود.</span>
          <ThemeSwitch />
        </div>
      </div>
    </footer>
  )
}

function FooterCol({ title, links }: { title: string; links: [string, string][] }) {
  return (
    <div>
      <h3 className="mb-2 text-[15px] font-semibold text-white">{title}</h3>
      <ul>
        {links.map(([href, label]) => (
          <li key={href}>
            <Link href={href} className="inline-flex min-h-10 items-center text-[14.5px] text-[#B9B3A6] transition-colors hover:text-gold">{label}</Link>
          </li>
        ))}
      </ul>
    </div>
  )
}
