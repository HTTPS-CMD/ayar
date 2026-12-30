import path from "node:path"
import type { NextConfig } from "next"

// Two builds from one source:
// - Docker/server: `next build` -> standalone server (default).
// - GitHub Pages: STATIC_EXPORT=1 -> plain files in `out/`, served under NEXT_PUBLIC_BASE_PATH.
const isStaticExport = process.env.STATIC_EXPORT === "1"
const basePath = process.env.NEXT_PUBLIC_BASE_PATH || undefined

const nextConfig: NextConfig = {
  outputFileTracingRoot: path.join(__dirname),
  poweredByHeader: false,
  ...(isStaticExport
    ? {
        output: "export",
        basePath,
        trailingSlash: true,
        images: { unoptimized: true },
      }
    : { output: "standalone" }),
}

export default nextConfig
