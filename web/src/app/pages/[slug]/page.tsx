import type { Metadata } from "next";
import { notFound } from "next/navigation";

import { getPage } from "@/lib/queries";
import { excerpt } from "@/lib/utils";

export const revalidate = 3600;

export const dynamicParams = true;

/**
 * Declaring this (even empty) opts the route into on-demand static generation:
 * the first request renders it, every later one is served from the cache until
 * revalidate expires. Without it the route is server-rendered every time.
 */
export function generateStaticParams() {
  return [];
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const page = await getPage(slug);

  if (!page) return { title: "Page not found", robots: { index: false, follow: false } };

  return {
    title: page.seo_title ?? page.title,
    description: page.seo_description ?? excerpt(page.content, 155),
    alternates: { canonical: `/pages/${slug}` },
  };
}

export default async function CmsPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const page = await getPage(slug);

  if (!page) notFound();

  return (
    <article className="mx-auto max-w-3xl px-4 py-12">
      <h1 className="text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
        {page.title}
      </h1>
      <div
        className="prose prose-slate mt-8 max-w-none dark:prose-invert"
        dangerouslySetInnerHTML={{ __html: page.content ?? "" }}
      />
    </article>
  );
}
