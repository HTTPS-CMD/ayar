"use client"

import { useState } from "react"
import { Check, Plus, ShoppingBag } from "lucide-react"
import { useCart } from "@/lib/session"
import type { Product } from "@/lib/shop"
import { cn } from "@/lib/utils"

export function AddToCart({ p, quantity = 1, full = false }: { p: Pick<Product, "id" | "slug" | "name" | "in_stock" | "price">; quantity?: number; full?: boolean }) {
  const add = useCart((s) => s.add)
  const [done, setDone] = useState(false)
  const disabled = !p.in_stock || p.price === null

  const onClick = (e: React.MouseEvent) => {
    e.preventDefault()
    e.stopPropagation()
    add({ product_id: p.id, slug: p.slug }, quantity)
    setDone(true)
    setTimeout(() => setDone(false), 1600)
  }

  if (full) {
    return (
      <button type="button" onClick={onClick} disabled={disabled} className="inline-flex h-[52px] flex-1 items-center justify-center gap-2 rounded-lg bg-gold px-6 text-[15px] font-medium text-on-gold transition hover:bg-gold-light active:translate-y-px disabled:cursor-not-allowed disabled:opacity-50">
        {done ? <Check className="size-5" /> : <ShoppingBag className="size-5" />}
        {!p.in_stock ? "ناموجود" : done ? "به سبد اضافه شد" : "افزودن به سبد خرید"}
      </button>
    )
  }

  return (
    <button
      type="button"
      onClick={onClick}
      disabled={disabled}
      aria-label={`افزودن ${p.name} به سبد`}
      className={cn("grid size-9 shrink-0 place-items-center rounded-lg sm:size-10 sm:rounded-lg bg-gold text-on-gold transition hover:bg-gold-light active:translate-y-px disabled:cursor-not-allowed disabled:opacity-40", done && "bg-up text-white hover:bg-up")}
    >
      {done ? <Check className="size-5" /> : <Plus className="size-5" />}
    </button>
  )
}
