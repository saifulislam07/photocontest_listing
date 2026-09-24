import type { Metadata } from "next";
import { DM_Sans, PT_Serif } from "next/font/google";

import { SiteFooter } from "@/components/layout/SiteFooter";
import { SiteHeader } from "@/components/layout/SiteHeader";
import { env } from "@/lib/env";
import { getSiteContent } from "@/lib/site-content";
import "./globals.css";

const dmSans = DM_Sans({
  subsets: ["latin"],
  variable: "--font-dm-sans",
  display: "swap",
});

const ptSerif = PT_Serif({
  subsets: ["latin"],
  weight: ["400", "700"],
  style: ["normal", "italic"],
  variable: "--font-pt-serif",
  display: "swap",
});

export async function generateMetadata(): Promise<Metadata> {
  // The name is editable in Admin → Settings, so it is read, not hard-coded.
  const { site_name: siteName } = await getSiteContent();

  return {
    metadataBase: new URL(env.siteUrl),
    title: {
      default: `${siteName} — open photography competitions`,
      // Page titles fill the %s; the site name is appended once, here.
      template: `%s | ${siteName}`,
    },
    description:
      "Browse open photography contests worldwide: entry fees, prizes, deadlines and submission links, checked by editors.",
    openGraph: {
      type: "website",
      siteName,
      locale: "en_GB",
    },
    twitter: { card: "summary_large_image" },
    robots: { index: true, follow: true },
  };
}

export default function RootLayout({
  children,
}: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="en" className={`${dmSans.variable} ${ptSerif.variable}`}>
      <body className="flex min-h-screen flex-col bg-background font-body text-foreground antialiased">
        <a
          href="#main"
          className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-sm focus:bg-foreground focus:px-4 focus:py-2 focus:text-background"
        >
          Skip to content
        </a>

        <SiteHeader />

        <main id="main" className="flex-1">
          {children}
        </main>

        <SiteFooter />
      </body>
    </html>
  );
}
