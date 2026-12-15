"use client"

import { useQuery } from "@tanstack/react-query"
import { shop, type Product, type ProductDetail, type ProductFilters } from "@/lib/shop"
import { useLiveConnection } from "./use-prices"

/** Product prices follow the live rate: refetched when Reverb pushes new prices (see useLiveConnection), else polled. */
export function useProducts(filters: ProductFilters, initial?: Product[] | null, enabled = true) {
  const live = useLiveConnection()
  return useQuery({
    enabled,
    queryKey: ["products", filters],
    queryFn: () => shop.products(filters),
    initialData: initial ?? undefined,
    staleTime: 10_000,
    refetchInterval: live ? 120_000 : 20_000,
    placeholderData: (prev) => prev,
  })
}

export function useProduct(slug: string, initial?: ProductDetail | null) {
  const live = useLiveConnection()
  return useQuery({
    queryKey: ["product", slug],
    queryFn: () => shop.product(slug),
    initialData: initial ?? undefined,
    staleTime: 10_000,
    refetchInterval: live ? 120_000 : 20_000,
  })
}
