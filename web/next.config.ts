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

  // The API tells us what it is; letting Next guess adds nothing and leaks the
  // framework version.
  poweredByHeader: false,

  images: {
    remotePatterns: imageHosts(),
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
