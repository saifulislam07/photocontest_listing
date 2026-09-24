import type { NextConfig } from "next";

/**
 * Contest banners are served by Laravel (and later from S3/CDN, plan 10), so
 * next/image needs those hosts allow-listed — it refuses to optimise an image
 * from an origin that is not declared.
 */
function imageHosts() {
  const urls = [process.env.NEXT_PUBLIC_API_URL, process.env.NEXT_PUBLIC_CDN_URL].filter(
    Boolean,
  ) as string[];

  return urls.map((value) => {
    const url = new URL(value);

    return {
      protocol: url.protocol.replace(":", "") as "http" | "https",
      hostname: url.hostname,
      port: url.port || undefined,
      pathname: "/**",
    };
  });
}

const nextConfig: NextConfig = {
  reactStrictMode: true,

  /*
   * The dev server refuses to serve its own chunks to a host it does not
   * recognise, and 127.0.0.1 is not the same host as localhost to that check.
   * Without this the client bundle never loads over 127.0.0.1, nothing
   * hydrates, and every form silently falls back to a native submit. Dev only —
   * it has no effect on a production build.
   */
  allowedDevOrigins: ["127.0.0.1", "localhost"],

  // The API tells us what it is; letting Next guess adds nothing and leaks the
  // framework version.
  poweredByHeader: false,

  images: {
    remotePatterns: imageHosts(),
    // Next 16 refuses to optimise images from private addresses (an SSRF
    // guard), and in development the API is 127.0.0.1, so uploaded banners
    // would 400. Production serves them from a public host and keeps the guard.
    dangerouslyAllowLocalIP: process.env.NODE_ENV === "development",
    formats: ["image/avif", "image/webp"],
  },

  async headers() {
    return [
      {
        source: "/:path*",
        headers: [
          { key: "X-Content-Type-Options", value: "nosniff" },
          { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
          { key: "X-Frame-Options", value: "SAMEORIGIN" },
          {
            key: "Permissions-Policy",
            value: "camera=(), microphone=(), geolocation=(), interest-cohort=()",
          },
        ],
      },
    ];
  },
};

export default nextConfig;
