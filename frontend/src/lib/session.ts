"use client"

import { useEffect, useState } from "react"
import { create } from "zustand"
import { createJSONStorage, persist } from "zustand/middleware"
import type { User } from "./shop"

/** Sign-in token (Sanctum, 30 days) and the signed-in customer. */
type Session = {
  token: string | null
  user: User | null
  signIn: (token: string, user: User) => void
  setUser: (user: User) => void
  signOut: () => void
}

export const useSession = create<Session>()(
  persist(
    (set) => ({
      token: null,
      user: null,
      signIn: (token, user) => set({ token, user }),
      setUser: (user) => set({ user }),
      signOut: () => set({ token: null, user: null }),
    }),
    { name: "ayar-session", storage: createJSONStorage(() => localStorage) },
  ),
)

/** The cart keeps only what and how many; prices always come from the server. */
export type CartLine = { product_id: number; slug: string; quantity: number }

type Cart = {
  lines: CartLine[]
  add: (line: Omit<CartLine, "quantity">, quantity?: number) => void
  setQuantity: (productId: number, quantity: number) => void
  remove: (productId: number) => void
  clear: () => void
}

export const useCart = create<Cart>()(
  persist(
    (set) => ({
      lines: [],
      add: (line, quantity = 1) =>
        set((s) => {
          const found = s.lines.find((l) => l.product_id === line.product_id)
          return found
            ? { lines: s.lines.map((l) => (l.product_id === line.product_id ? { ...l, quantity: Math.min(100, l.quantity + quantity) } : l)) }
            : { lines: [...s.lines, { ...line, quantity }] }
        }),
      setQuantity: (id, quantity) => set((s) => ({ lines: s.lines.map((l) => (l.product_id === id ? { ...l, quantity: Math.max(1, Math.min(100, quantity)) } : l)) })),
      remove: (id) => set((s) => ({ lines: s.lines.filter((l) => l.product_id !== id) })),
      clear: () => set({ lines: [] }),
    }),
    { name: "ayar-cart", storage: createJSONStorage(() => localStorage) },
  ),
)

/** False during the server render and the first client render, so stored state never causes a hydration mismatch. */
export function useHydrated(): boolean {
  const [ok, setOk] = useState(false)
  useEffect(() => setOk(true), [])
  return ok
}
