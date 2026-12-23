import type { NextConfig } from "next";

const backend = process.env.BACKEND_URL ?? "http://127.0.0.1:8000";

const nextConfig: NextConfig = {
  // No Next.js badge in the corner of the screen while developing.
  devIndicators: false,
  // The browser only talks to this app; API calls are forwarded to Laravel,
  // so the session cookie stays same-origin and no token is kept in JavaScript.
  async rewrites() {
    return [
      { source: "/api/:path*", destination: `${backend}/api/:path*` },
      { source: "/sanctum/csrf-cookie", destination: `${backend}/sanctum/csrf-cookie` },
    ];
  },
  turbopack: {
    rules: {
      "*.css": { loaders: ["@tailwindcss/turbopack"], as: "*.css" },
    },
  },
};

export default nextConfig;
