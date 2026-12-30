"use client"

import Link from "next/link"
import { usePathname } from "next/navigation"
import { useEffect, useState } from "react"
import { Menu, X } from "lucide-react"
import { Logo } from "./logo"
import { cn } from "@/lib/utils"
import { HeaderActions } from "@/components/shop/header-actions"
import { ThemeSwitch, ThemeToggle } from "@/components/theme/theme-toggle"
import { SeasonMenu } from "@/components/season/season-menu"

export const NAV = [
  { href: "/prices", label: "قیمت لحظه‌ای" },
  { href: "/shop", label: "فروشگاه" },
  { href: "/#services", label: "خدمات" },
  { href: "/chart", label: "نمودار" },
  { href: "/sell", label: "فروش به ما" },
  { href: "/mag", label: "مجله" },
  { href: "/#contact", label: "تماس" },
]

export const PHONE = { tel: "09120760857", display: "۰۹۱۲-۰۷۶-۰۸۵۷" }

/** One opaque bar with a hairline, the same at every scroll depth. */
export function Header() {
  const path = usePathname()
  const [open, setOpen] = useState(false)

  useEffect(() => setOpen(false), [path])
  useEffect(() => {
    document.body.style.overflow = open ? "hidden" : ""
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false)
    window.addEventListener("keydown", onKey)
    return () => {
      document.body.style.overflow = ""
      window.removeEventListener("keydown", onKey)
    }
  }, [open])

  return (
    <header className="sticky top-0 z-30 border-b border-line bg-background">
      <div className="wrap flex h-[var(--nav)] items-center justify-between gap-3 sm:gap-6">
        <Logo />
        <nav aria-label="منوی اصلی" className="hidden items-center gap-5 whitespace-nowrap text-[14px] font-medium lg:flex xl:gap-7 xl:text-[15px]">
          {NAV.map((n) => {
            const on = n.href === path || (!n.href.includes("#") && path.startsWith(n.href + "/"))
            return (
              <Link
                key={n.href}
                href={n.href}
                aria-current={on ? "page" : undefined}
                className={cn(
                  "relative py-2 text-sub transition-colors hover:text-ink",
                  "after:absolute after:inset-x-0 after:-bottom-0.5 after:h-0.5 after:origin-right after:scale-x-0 after:bg-gold after:transition-transform after:duration-200 hover:after:scale-x-100",
                  on && "text-ink after:scale-x-100",
                )}
              >
                {n.label}
              </Link>
            )
          })}
        </nav>
        <div className="flex items-center gap-1 sm:gap-2">
          <SeasonMenu />
          <ThemeToggle className="hidden sm:grid" />
          <HeaderActions />
          <a href={`tel:${PHONE.tel}`} className="btn btn-secondary mr-1 hidden min-[1400px]:inline-flex"><span dir="ltr">{PHONE.display}</span></a>
          <Link href="/shop" className="btn btn-primary mr-1 hidden sm:inline-flex">خرید شمش</Link>
          <button
            type="button"
            onClick={() => setOpen((o) => !o)}
            aria-expanded={open}
            aria-controls="mobile-nav"
            aria-label={open ? "بستن منو" : "باز کردن منو"}
            className="grid size-11 place-items-center rounded-full border border-line text-ink transition-colors hover:border-gold lg:hidden"
          >
            {open ? <X className="size-5" /> : <Menu className="size-5" />}
          </button>
        </div>
      </div>
      {open && (
        <nav id="mobile-nav" aria-label="منوی موبایل" className="fixed inset-x-0 bottom-0 top-[calc(var(--nav)+40px)] z-30 overflow-y-auto overscroll-contain bg-background lg:hidden">
          <ul className="wrap rows py-2">
            {NAV.map((n) => (
              <li key={n.href}>
                <Link href={n.href} onClick={() => setOpen(false)} className="flex h-14 items-center text-lg font-medium">{n.label}</Link>
              </li>
            ))}
            <li>
              <a href={`tel:${PHONE.tel}`} className="flex h-14 items-center justify-between text-lg font-medium">
                تماس با دفتر <span className="text-base text-sub">{PHONE.display}</span>
              </a>
            </li>
          </ul>
          <div className="wrap flex items-center justify-between gap-3 pt-5 sm:hidden">
            <span className="text-[15px] font-medium text-sub">تم سایت</span>
            <ThemeSwitch onPage />
          </div>
          <div className="wrap pb-8 pt-4"><Link href="/shop" onClick={() => setOpen(false)} className="btn btn-primary btn-lg w-full">خرید شمش</Link></div>
        </nav>
      )}
    </header>
  )
}
