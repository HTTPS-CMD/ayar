"use client"

import { usePathname, useRouter } from "next/navigation"
import { useEffect } from "react"
import { useHydrated, useSession } from "@/lib/session"

/** Renders children only for a signed-in customer; otherwise sends them to /login and back. */
export function RequireSession({ children }: { children: React.ReactNode }) {
  const hydrated = useHydrated()
  const token = useSession((s) => s.token)
  const router = useRouter()
  const path = usePathname()

  useEffect(() => {
    if (hydrated && !token) router.replace(`/login?next=${encodeURIComponent(path)}`)
  }, [hydrated, token, router, path])

  if (!hydrated || !token) return <p className="py-16 text-center text-sub">در حال بارگذاری…</p>
  return <>{children}</>
}
