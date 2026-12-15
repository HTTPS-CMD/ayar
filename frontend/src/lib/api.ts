import { z } from "zod"

/** Prices are always computed on the server (Laravel PricingEngine). The frontend only shows them. */

export const QuoteSchema = z.object({
  slug: z.string(),
  name: z.string(),
  tag: z.string().nullable(),
  group: z.string(),
  unit: z.enum(["irt", "usd", "ratio"]),
  decimals: z.number(),
  in_ticker: z.boolean(),
  price: z.number(),
  change: z.number().nullable(),
  change_pct: z.number().nullable(),
  bubble_pct: z.number().nullable(),
  origin: z.enum(["source", "formula", "manual"]),
  at: z.string(),
  stale: z.boolean(),
  spark: z.array(z.number()).optional(),
})
export type Quote = z.infer<typeof QuoteSchema>

export const PricesSchema = z.object({
  updated_at: z.string(),
  groups: z.array(z.object({ key: z.string(), name: z.string() })),
  quotes: z.record(z.string(), QuoteSchema),
})
export type Prices = z.infer<typeof PricesSchema>

export const CandlesSchema = z.object({
  slug: z.string(),
  name: z.string(),
  unit: z.string(),
  decimals: z.number(),
  interval: z.string(),
  range: z.string(),
  candles: z.array(z.object({ t: z.number(), o: z.number(), h: z.number(), l: z.number(), c: z.number() })),
})
export type Candles = z.infer<typeof CandlesSchema>
export type Range = "1w" | "1m" | "3m" | "6m" | "1y" | "all"

export const CalcSchema = z.object({
  slug: z.string(),
  grams: z.number(),
  rate: z.number(),
  value: z.number(),
  fine_ounces: z.number(),
  global_usd: z.number().nullable(),
  at: z.string().nullable(),
})
export type CalcResult = z.infer<typeof CalcSchema>

function base() {
  return typeof window === "undefined"
    ? process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL
    : process.env.NEXT_PUBLIC_API_URL
}

async function get<T>(path: string, schema: z.ZodType<T>, init?: RequestInit & { next?: { revalidate?: number } }): Promise<T> {
  const res = await fetch(`${base()}${path}`, { headers: { Accept: "application/json" }, ...init })
  if (!res.ok) throw new Error(`API ${res.status} on ${path}`)
  return schema.parse(await res.json())
}

export const api = {
  prices: (init?: Parameters<typeof get>[2]) => get("/prices", PricesSchema, init),
  candles: (slug: string, range: Range, interval: "1d" | "1h" = "1d") =>
    get(`/candles/${slug}?interval=${interval}&range=${range}`, CandlesSchema),
  calculate: (slug: string, grams: number) =>
    get(`/calculator?slug=${encodeURIComponent(slug)}&grams=${grams}`, CalcSchema),
}

/** Server-side: prices for the first render, or null when the API is down (the client retries). */
export async function getInitialPrices(): Promise<Prices | null> {
  try {
    return await api.prices({ next: { revalidate: 10 } })
  } catch {
    return null
  }
}
