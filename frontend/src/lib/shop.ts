import { z } from "zod"
import { useSession } from "./session"

/** Shop API. Product prices are computed on the server from the live rate; never trust a price held in the browser. */

export const ProductSchema = z.object({
  id: z.number(),
  slug: z.string(),
  name: z.string(),
  metal: z.enum(["silver", "gold"]),
  brand: z.object({ slug: z.string(), name: z.string() }).nullable(),
  weight_grams: z.number(),
  weight_label: z.string(),
  purity: z.number(),
  make: z.string(),
  make_label: z.string(),
  badge: z.string().nullable(),
  in_stock: z.boolean(),
  stock: z.number(),
  is_sample: z.boolean(),
  images: z.array(z.string()),
  price: z.number().nullable(),
  price_at: z.string().nullable(),
  price_stale: z.boolean().nullable(),
})
export type Product = z.infer<typeof ProductSchema>

export const ProductDetailSchema = ProductSchema.extend({
  description: z.string().nullable(),
  specs: z.union([z.record(z.string(), z.string()), z.array(z.never())]).transform((s) => (Array.isArray(s) ? {} : s)),
  breakdown: z
    .object({
      base_slug: z.string(),
      base_name: z.string().nullable(),
      base_rate: z.number(),
      metal_value: z.number(),
      wage_pct: z.number(),
      wage: z.number(),
      fixed_fee: z.number(),
      rounding: z.number(),
      at: z.string().nullable(),
      stale: z.boolean(),
    })
    .nullable(),
})
export type ProductDetail = z.infer<typeof ProductDetailSchema>

const ProductsSchema = z.object({ products: z.array(ProductSchema) })

export const UserSchema = z.object({ id: z.number(), name: z.string().nullable(), mobile: z.string(), national_code: z.string().nullable() })
export type User = z.infer<typeof UserSchema>

export const LockSchema = z.object({
  lock_id: z.string(),
  expires_at: z.string(),
  seconds_left: z.number(),
  total: z.number(),
  items: z.array(z.object({ product_id: z.number(), slug: z.string(), name: z.string(), quantity: z.number(), unit_price: z.number(), line_total: z.number(), base_rate: z.number() })),
})
export type Lock = z.infer<typeof LockSchema>

export const OrderSummarySchema = z.object({
  code: z.string(), status: z.string(), status_label: z.string(), total: z.number(), items_count: z.number(), created_at: z.string(), paid: z.boolean(),
})
export type OrderSummary = z.infer<typeof OrderSummarySchema>

export const OrderSchema = z.object({
  code: z.string(),
  status: z.string(),
  status_label: z.string(),
  total: z.number(),
  paid: z.boolean(),
  paid_at: z.string().nullable(),
  created_at: z.string(),
  delivery_method: z.string(),
  delivery_label: z.string(),
  recipient_name: z.string(),
  recipient_mobile: z.string(),
  address: z.string().nullable(),
  postal_code: z.string().nullable(),
  reference_id: z.string().nullable(),
  items: z.array(z.object({
    name: z.string(), quantity: z.number(), weight_grams: z.number(), purity: z.number(), base_rate: z.number(),
    reference_999_rate: z.number().nullable(), wage_pct: z.number(), unit_price: z.number(), line_total: z.number(),
  })),
})
export type Order = z.infer<typeof OrderSchema>

export type ProductFilters = { metal?: string; make?: string; sort?: string; min_weight?: number; max_weight?: number; limit?: number; ids?: number[] }

/** An API error with Laravel's message and field errors. */
export class ApiError extends Error {
  constructor(public status: number, message: string, public errors: Record<string, string[]> = {}, public code?: string) {
    super(message)
  }
  first(): string {
    return Object.values(this.errors)[0]?.[0] ?? this.message
  }
}

function base() {
  return typeof window === "undefined" ? process.env.API_URL ?? process.env.NEXT_PUBLIC_API_URL : process.env.NEXT_PUBLIC_API_URL
}

export async function request<T>(path: string, schema: z.ZodType<T> | null, init: RequestInit & { next?: { revalidate?: number } } = {}): Promise<T> {
  const token = typeof window === "undefined" ? null : useSession.getState().token
  const res = await fetch(`${base()}${path}`, {
    ...init,
    headers: {
      Accept: "application/json",
      ...(init.body ? { "Content-Type": "application/json" } : {}),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...init.headers,
    },
  })
  if (res.status === 401 && token) useSession.getState().signOut()
  if (!res.ok) {
    const body = await res.json().catch(() => ({}))
    const msg = res.status === 429 ? (body.message ?? "درخواست‌ها زیاد بود؛ کمی صبر کنید.") : (body.message ?? "خطایی پیش آمد. دوباره تلاش کنید.")
    throw new ApiError(res.status, msg, body.errors ?? {}, body.code)
  }
  const json = await res.json()
  return schema ? schema.parse(json) : (json as T)
}

function qs(f: ProductFilters): string {
  const p = new URLSearchParams()
  for (const [k, v] of Object.entries(f)) {
    if (v === undefined || v === "" || v === null || (Array.isArray(v) && v.length === 0)) continue
    p.set(k, Array.isArray(v) ? v.join(",") : String(v))
  }
  const s = p.toString()
  return s ? `?${s}` : ""
}

export const shop = {
  products: (f: ProductFilters = {}, init?: { next?: { revalidate?: number } }) =>
    request(`/products${qs(f)}`, ProductsSchema, init).then((r) => r.products),
  product: (slug: string, init?: { next?: { revalidate?: number } }) => request(`/products/${encodeURIComponent(slug)}`, ProductDetailSchema, init),

  sendCode: (mobile: string) => request<{ mobile: string; expires_in: number; retry_after: number }>("/auth/otp", null, { method: "POST", body: JSON.stringify({ mobile }) }),
  verify: (mobile: string, code: string) =>
    request("/auth/verify", z.object({ token: z.string(), user: UserSchema }), { method: "POST", body: JSON.stringify({ mobile, code }) }),
  me: () => request("/me", UserSchema),
  updateMe: (data: { name: string; national_code?: string | null }) => request("/me", UserSchema, { method: "PUT", body: JSON.stringify(data) }),
  logout: () => request("/auth/logout", null, { method: "POST" }),

  lock: (items: { product_id: number; quantity: number }[]) => request("/checkout/lock", LockSchema, { method: "POST", body: JSON.stringify({ items }) }),
  placeOrder: (data: Record<string, unknown>) =>
    request<{ order: { code: string; total: number }; payment: { action: string; method: string; inputs: Record<string, string> } }>(
      "/checkout/orders", null, { method: "POST", body: JSON.stringify(data) },
    ),

  orders: () => request("/orders", z.object({ orders: z.array(OrderSummarySchema) })).then((r) => r.orders),
  order: (code: string) => request(`/orders/${encodeURIComponent(code)}`, OrderSchema),
  /** The invoice needs the bearer token, so it is fetched and opened as a blob. */
  openInvoice: async (code: string) => {
    const token = useSession.getState().token
    const win = window.open("", "_blank")
    const res = await fetch(`${base()}/orders/${encodeURIComponent(code)}/invoice`, { headers: { Authorization: `Bearer ${token}` } })
    if (!res.ok) {
      win?.close()
      throw new ApiError(res.status, "فاکتور در دسترس نیست.")
    }
    const url = URL.createObjectURL(await res.blob())
    if (win) win.location.href = url
    else window.location.href = url
  },
}

/** Send the browser to the payment gateway (GET link or auto-submitted POST form). */
export function goToGateway(p: { action: string; method: string; inputs: Record<string, string> }) {
  if (p.method.toUpperCase() === "GET" && Object.keys(p.inputs).length === 0) {
    window.location.assign(p.action)
    return
  }
  const form = document.createElement("form")
  form.method = p.method
  form.action = p.action
  for (const [k, v] of Object.entries(p.inputs)) {
    const input = document.createElement("input")
    input.type = "hidden"
    input.name = k
    input.value = String(v)
    form.appendChild(input)
  }
  document.body.appendChild(form)
  form.submit()
}
