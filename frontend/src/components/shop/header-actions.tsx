"use client"

import Link from "next/link"
import { ShoppingBag, UserRound } from "lucide-react"
import { useCart, useHydrated, useSession } from "@/lib/session"
import { toFaDigits } from "@/lib/format"

export function HeaderActions() {
  const hydrated = useHydrated()
  const count = useCart((s) => s.lines.reduce((n, l) => n + l.quantity, 0))
  const signedIn = useSession((s) => !!s.token)
  const shown = hydrated ? count : 0

  return (
    <>
      <Link href={hydrated && signedIn ? "/account" : "/login"} aria-label={hydrated && signedIn ? "حساب کاربری" : "ورود"} className="grid size-11 place-items-center rounded-full text-ink transition-colors hover:bg-sand">
        <UserRound className="size-5" />
      </Link>
      <Link href="/cart" aria-label={shown ? `سبد خرید، ${toFaDigits(shown)} کالا` : "سبد خرید"} className="relative grid size-11 place-items-center rounded-full text-ink transition-colors hover:bg-sand">
        <ShoppingBag className="size-5" />
        {shown > 0 && <span className="absolute left-0.5 top-0.5 grid min-w-5 place-items-center rounded-full bg-gold px-1 text-[12px] font-medium leading-5 text-on-gold">{toFaDigits(shown)}</span>}
      </Link>
    </>
  )
}
