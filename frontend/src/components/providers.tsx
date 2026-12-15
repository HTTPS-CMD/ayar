"use client"

import { QueryClient, QueryClientProvider } from "@tanstack/react-query"
import { useState } from "react"
import { DirectionProvider } from "@base-ui/react/direction-provider"

export function Providers({ children }: { children: React.ReactNode }) {
  const [client] = useState(
    () => new QueryClient({ defaultOptions: { queries: { retry: 3, retryDelay: (n) => Math.min(1000 * 2 ** n, 15_000) } } }),
  )
  return (
    <DirectionProvider direction="rtl">
      <QueryClientProvider client={client}>{children}</QueryClientProvider>
    </DirectionProvider>
  )
}
