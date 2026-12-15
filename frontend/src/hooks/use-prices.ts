"use client"

import { useEffect, useState } from "react"
import { useQuery, useQueryClient } from "@tanstack/react-query"
import { api, type Prices, type Quote } from "@/lib/api"
import { getEcho } from "@/lib/echo"

export const PRICES_KEY = ["prices"] as const

/**
 * Live prices. The first render uses the server's data; then Reverb pushes every change.
 * If the WebSocket is down, it falls back to polling the API every 15 seconds.
 */
export function usePrices(initial?: Prices | null) {
  const live = useLiveConnection()
  return useQuery({
    queryKey: PRICES_KEY,
    queryFn: () => api.prices(),
    initialData: initial ?? undefined,
    // The server render may be cached for a few seconds; refetch at once if it is older than staleTime.
    initialDataUpdatedAt: initial ? Date.parse(initial.updated_at) : undefined,
    staleTime: live ? 30_000 : 10_000,
    refetchInterval: live ? 120_000 : 15_000,
    refetchOnWindowFocus: true,
  })
}

let subscribers = 0

/** Subscribes the tab to the "prices" channel and merges pushed quotes into the cache. */
export function useLiveConnection(): boolean {
  const queryClient = useQueryClient()
  const [connected, setConnected] = useState(false)

  useEffect(() => {
    const echo = getEcho()
    if (!echo) return

    const pusher = (echo.connector as unknown as { pusher: { connection: { state: string; bind: (e: string, cb: (s: { current: string }) => void) => void; unbind: (e: string, cb: unknown) => void } } }).pusher
    const onState = (s: { current: string }) => setConnected(s.current === "connected")
    pusher.connection.bind("state_change", onState)
    setConnected(pusher.connection.state === "connected")

    if (subscribers++ === 0) {
      echo.channel("prices").listen(".prices.updated", (e: { updated_at: string; quotes: Record<string, Quote> }) => {
        queryClient.setQueryData<Prices>(PRICES_KEY, (old) => {
          if (!old) return old
          const quotes = { ...old.quotes }
          for (const [slug, q] of Object.entries(e.quotes)) {
            quotes[slug] = { ...q, spark: old.quotes[slug]?.spark ?? [] }
          }
          return { ...old, updated_at: e.updated_at, quotes }
        })
        // Shop prices are built from these rates on the server.
        queryClient.invalidateQueries({ queryKey: ["products"] })
        queryClient.invalidateQueries({ queryKey: ["product"] })
      })
    }

    return () => {
      pusher.connection.unbind("state_change", onState)
      if (--subscribers === 0) echo.leaveChannel("prices")
    }
  }, [queryClient])

  return connected
}

/** Re-render every `ms` so "۲۱ ثانیه قبل" labels stay true. */
export function useNow(ms = 5000): number {
  const [now, setNow] = useState(() => Date.now())
  useEffect(() => {
    const id = setInterval(() => setNow(Date.now()), ms)
    return () => clearInterval(id)
  }, [ms])
  return now
}
