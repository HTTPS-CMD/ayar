import { z } from "zod"
import { request } from "./shop"

export const AlertSchema = z.object({
  id: z.number(),
  slug: z.string(),
  name: z.string(),
  unit: z.string(),
  decimals: z.number(),
  direction: z.enum(["above", "below"]),
  target: z.number(),
  price_at_creation: z.number(),
  active: z.boolean(),
  triggered_at: z.string().nullable(),
  triggered_price: z.number().nullable(),
  created_at: z.string(),
})
export type Alert = z.infer<typeof AlertSchema>

const PostCardSchema = z.object({
  slug: z.string(),
  title: z.string(),
  excerpt: z.string(),
  cover: z.string().nullable(),
  category: z.object({ slug: z.string(), name: z.string() }).nullable(),
  published_at: z.string(),
  reading_minutes: z.number(),
})
export type PostCard = z.infer<typeof PostCardSchema>

const PostListSchema = z.object({
  posts: z.array(PostCardSchema),
  page: z.number(),
  last_page: z.number(),
  total: z.number(),
  categories: z.array(z.object({ slug: z.string(), name: z.string() })),
})
export type PostList = z.infer<typeof PostListSchema>

export const PostSchema = PostCardSchema.extend({
  body: z.string(),
  toc: z.array(z.object({ id: z.string(), level: z.number(), text: z.string() })),
  author: z.string(),
  updated_at: z.string(),
  seo_title: z.string().nullable(),
  seo_description: z.string().nullable(),
  related_instruments: z.array(z.string()),
  related: z.array(PostCardSchema),
})
export type Post = z.infer<typeof PostSchema>

type Next = { next?: { revalidate?: number } }

export const growth = {
  sellRequest: (data: Record<string, unknown>) => request<{ code: string }>("/sell-requests", null, { method: "POST", body: JSON.stringify(data) }),

  alerts: () => request("/alerts", z.object({ alerts: z.array(AlertSchema) })).then((r) => r.alerts),
  createAlert: (slug: string, target: number) => request("/alerts", AlertSchema, { method: "POST", body: JSON.stringify({ slug, target }) }),
  deleteAlert: (id: number) => request(`/alerts/${id}`, null, { method: "DELETE" }),

  posts: (params: { category?: string; page?: number; per_page?: number } = {}, init?: Next) => {
    const q = new URLSearchParams(Object.entries(params).filter(([, v]) => v !== undefined && v !== "").map(([k, v]) => [k, String(v)]))
    return request(`/posts${q.size ? `?${q}` : ""}`, PostListSchema, init)
  },
  post: (slug: string, init?: Next) => request(`/posts/${encodeURIComponent(slug)}`, PostSchema, init),
  sitemapPosts: (init?: Next) => request("/sitemap/posts", z.object({ posts: z.array(z.object({ slug: z.string(), updated_at: z.string() })) }), init).then((r) => r.posts),
}
