import { MapPin, Phone } from "lucide-react"
import { SectionHead } from "./section-head"

const SOCIALS = [
  { name: "اینستاگرام", handle: "@ayarshemsh", href: "https://instagram.com/ayarshemsh" },
  { name: "تلگرام", handle: "@ayarshemsh", href: "https://t.me/ayarshemsh" },
  { name: "ایتا", handle: "@ayarshemsh", href: "https://eitaa.com/ayarshemsh" },
  { name: "وب‌سایت", handle: "ayarshemsh.ir", href: "https://ayarshemsh.ir" },
]

export function Contact() {
  return (
    <section id="contact" aria-labelledby="contact-title" className="scroll-mt-24 pt-[72px]">
      <div className="wrap">
        <SectionHead id="contact-title" kicker="ارتباط با ما" title="دفتر عیار در بازار بزرگ حکیم" />
        <div className="grid gap-5 lg:grid-cols-2">
          <address className="rounded-[22px] border border-line bg-white p-6 not-italic">
            <Row icon={<MapPin className="size-5 text-gold-dark" />} title="آدرس" text="اصفهان، خیابان حکیم، بازار بزرگ حکیم، ورودی اول، طبقهٔ اول، واحد ۳۱۴" />
            <Row icon={<Phone className="size-5 text-gold-dark" />} title={<a href="tel:09120760857" className="num hover:text-gold-dark">0912-076-0857</a>} text="فروش و مشاوره" />
            <Row icon={<Phone className="size-5 text-gold-dark" />} title={<a href="tel:09131696028" className="num hover:text-gold-dark">0913-169-6028</a>} text="آقای دهقان" />
          </address>
          <div className="rounded-[22px] border border-line bg-white p-6">
            <h3 className="text-[17px] font-bold">ما را دنبال کنید</h3>
            <p className="mb-3.5 mt-1.5 text-sm leading-8 text-sub">قیمت روزانهٔ طلا و نقره و موجودی شمش‌ها را در شبکه‌های اجتماعی عیار ببینید.</p>
            <ul className="grid gap-3 sm:grid-cols-2">
              {SOCIALS.map((s) => (
                <li key={s.name}>
                  <a href={s.href} rel="noopener" className="flex items-center justify-between rounded-[14px] border border-line px-4 py-3.5 font-bold transition hover:border-gold hover:bg-gold-bg">
                    {s.name}<small className="num text-xs font-medium text-sub">{s.handle}</small>
                  </a>
                </li>
              ))}
            </ul>
            <div className="mt-[18px] rounded-2xl border-r-4 border-gold bg-ink p-[18px] text-white">
              <span className="text-[13px] text-[#A89F8F]">ساعت کاری دفتر</span>
              <b className="mt-1 block text-xl">شنبه تا پنجشنبه</b>
              <small className="text-[12.5px] text-[#A89F8F]">قیمت‌های سایت به‌صورت شبانه‌روزی به‌روز می‌شوند</small>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}

function Row({ icon, title, text }: { icon: React.ReactNode; title: React.ReactNode; text: string }) {
  return (
    <div className="flex items-start gap-3.5 border-b border-dashed border-line py-3.5 last:border-0">
      <span className="grid size-[42px] flex-none place-items-center rounded-xl bg-gold-bg">{icon}</span>
      <div><b className="block text-[15px]">{title}</b><span className="text-[13px] leading-7 text-sub">{text}</span></div>
    </div>
  )
}
