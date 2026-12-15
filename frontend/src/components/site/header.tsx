"use client"

import Link from "next/link"
import { usePathname } from "next/navigation"
import { useState } from "react"
import { Menu, X } from "lucide-react"
import { Logo } from "./logo"
import { cn } from "@/lib/utils"
import { HeaderActions } from "@/components/shop/header-actions"

export const NAV = [
  { href: "/", label: "خانه" },
  { href: "/prices", label: "قیمت لحظه‌ای" },
  { href: "/shop", label: "فروشگاه" },
  { href: "/chart", label: "نمودار" },
  { href: "/#calculator", label: "ماشین‌حساب" },
  { href: "/#sell", label: "فروش به ما" },
  { href: "/#contact", label: "تماس" },
]

export const PHONE = { tel: "09120760857", display: "۰۹۱۲-۰۷۶-۰۸۵۷" }

export function Header() {
  const path = usePathname()
  const [open, setOpen] = useState(false)

  return (
    <header className="sticky top-0 z-30 border-b border-[#2A2621] bg-ink text-white">
      <div className="wrap flex h-[66px] items-center justify-between sm:h-[78px]">
        <Logo />
        <nav aria-label="منوی اصلی" className="hidden items-center gap-6 whitespace-nowrap text-[15px] text-[#CFC7B8] xl:flex 2xl:gap-8">
          {NAV.map((n) => {
            const on = n.href === path || (n.href !== "/" && !n.href.includes("#") && path.startsWith(n.href + "/"))
            return (
              <Link
                key={n.href}
                href={n.href}
                aria-current={on ? "page" : undefined}
                className={cn("relative py-2 transition-colors hover:text-white", on && "text-white after:absolute after:inset-x-0 after:-bottom-1 after:h-0.5 after:rounded after:bg-gold")}
              >
                {n.label}
              </Link>
            )
          })}
        </nav>
        <div className="flex items-center gap-2.5">
          <a href={`tel:${PHONE.tel}`} className="hidden h-[46px] items-center whitespace-nowrap rounded-xl border border-edge px-5 text-sm font-bold text-[#EDE6D8] transition hover:border-gold hover:text-gold-light md:inline-flex">
            {PHONE.display}
          </a>
          <Link href="/prices" className="hidden h-[46px] items-center whitespace-nowrap rounded-xl bg-gold px-5 text-sm font-bold text-ink transition hover:bg-gold-light sm:inline-flex">
            قیمت‌های امروز
          </Link>
          <HeaderActions />
          <button
            type="button"
            onClick={() => setOpen((o) => !o)}
            aria-expanded={open}
            aria-controls="mobile-nav"
            aria-label={open ? "بستن منو" : "باز کردن منو"}
            className="grid size-11 place-items-center rounded-[11px] border border-edge text-[#EDE6D8] xl:hidden"
          >
            {open ? <X className="size-5" /> : <Menu className="size-5" />}
          </button>
        </div>
      </div>
      {open && (
        <nav id="mobile-nav" aria-label="منوی موبایل" className="border-t border-[#2A2621] xl:hidden">
          <ul className="wrap grid py-2">
            {NAV.map((n) => (
              <li key={n.href}>
                <Link href={n.href} onClick={() => setOpen(false)} className="block rounded-lg px-2 py-3 text-[15px] text-[#CFC7B8] hover:bg-ink-3 hover:text-white">
                  {n.label}
                </Link>
              </li>
            ))}
            <li>
              <a href={`tel:${PHONE.tel}`} className="block rounded-lg px-2 py-3 text-[15px] text-gold-light">تماس: {PHONE.display}</a>
            </li>
          </ul>
        </nav>
      )}
    </header>
  )
}
