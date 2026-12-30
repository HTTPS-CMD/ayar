import { OrderPageClient } from "./order-view"

// Orders are private and fetched in the browser. The static export only
// needs one placeholder route; the real code is read client-side.
export function generateStaticParams() {
  return [{ code: "_" }]
}

export default function OrderPage({ params }: { params: Promise<{ code: string }> }) {
  return <OrderPageClient params={params} />
}
