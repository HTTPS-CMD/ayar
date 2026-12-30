import { MapPin, Navigation, Phone } from "lucide-react"
import { SectionHead } from "./section-head"

const SOCIALS = [
  { name: "اینستاگرام", handle: "@ayarshemsh", href: "https://instagram.com/ayarshemsh" },
  { name: "تلگرام", handle: "@ayarshemsh", href: "https://t.me/ayarshemsh" },
  { name: "ایتا", handle: "@ayarshemsh", href: "https://eitaa.com/ayarshemsh" },
  { name: "وب‌سایت", handle: "ayarshemsh.ir", href: "https://ayarshemsh.ir" },
]
const MAP = "https://www.google.com/maps/search/?api=1&query=" + encodeURIComponent("بازار بزرگ حکیم اصفهان")

export function Contact() {
  return (
    <section id="contact" aria-labelledby="contact-title" className="section">
      <div className="wrap">
        <SectionHead id="contact-title" kicker="ارتباط با ما" title="دفتر عیار در بازار بزرگ حکیم" />
        <div className="grid gap-4 lg:grid-cols-2">
          <address data-reveal className="card-base flex flex-col p-6 not-italic">
            <Row icon={<MapPin className="size-5" />} title="آدرس" text="اصفهان، خیابان حکیم، بازار بزرگ حکیم، ورودی اول، طبقهٔ اول، واحد ۳۱۴" />
            <Row icon={<Phone className="size-5" />} title={<a href="tel:09120760857" className="num transition-colors hover:text-gold-dark">0912-076-0857</a>} text="فروش و مشاوره" />
            <Row icon={<Phone className="size-5" />} title={<a href="tel:09131696028" className="num transition-colors hover:text-gold-dark">0913-169-6028</a>} text="آقای دهقان" />
            <a href={MAP} target="_blank" rel="noopener noreferrer" className="hatch group mt-4 grid min-h-[132px] flex-1 place-items-center rounded-2xl border border-line bg-background transition-colors hover:border-[var(--hair-gold)]">
              <span className="inline-flex items-center gap-2 rounded-full border border-line bg-card px-4 py-2 text-sm font-medium transition-colors group-hover:border-gold group-hover:text-gold-dark">
                <Navigation className="size-4" aria-hidden="true" /> مسیریابی روی نقشه
              </span>
            </a>
          </address>
          <div data-reveal style={{ "--d": "80ms" } as React.CSSProperties} className="card-base p-6">
            <h3 className="text-[17px] font-semibold">ما را دنبال کنید</h3>
            <p className="mb-4 mt-1.5 text-[14.5px] leading-8 text-sub">قیمت روزانهٔ طلا و نقره و موجودی شمش‌ها را در شبکه‌های اجتماعی عیار ببینید.</p>
            <ul className="grid gap-3 sm:grid-cols-2">
              {SOCIALS.map((s) => (
                <li key={s.name}>
                  <a href={s.href} target="_blank" rel="noopener noreferrer" className="flex h-14 items-center justify-between rounded-[14px] border border-line px-4 font-medium transition-colors hover:border-gold hover:bg-gold-bg">
                    {s.name}<small className="num text-[12.5px] font-normal text-sub">{s.handle}</small>
                  </a>
                </li>
              ))}
            </ul>
            <div className="mt-4 rounded-2xl border border-line border-r-4 border-r-gold bg-background p-5">
              <span className="text-[13px] text-sub">ساعت کاری دفتر</span>
              <b className="mt-1 block text-xl font-semibold">شنبه تا پنجشنبه</b>
              <small className="text-[13px] text-sub">قیمت‌های سایت شبانه‌روزی به‌روز می‌شوند.</small>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}

function Row({ icon, title, text }: { icon: React.ReactNode; title: React.ReactNode; text: string }) {
  return (
    <div className="flex items-start gap-3.5 border-b border-line py-3.5 first:pt-0">
      <span className="grid size-[42px] flex-none place-items-center rounded-xl bg-gold-bg text-gold-dark" aria-hidden="true">{icon}</span>
      <div><b className="block text-[15px] font-semibold">{title}</b><span className="text-[13.5px] leading-7 text-sub">{text}</span></div>
    </div>
  )
}
