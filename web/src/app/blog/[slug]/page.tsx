import type { Metadata } from "next";
import { notFound } from "next/navigation";

import { getBlogPost } from "@/lib/queries";
import { excerpt, formatDate } from "@/lib/utils";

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
  const post = await getBlogPost(slug);

  if (!post) return { title: "Post not found", robots: { index: false, follow: false } };

  return {
    title: post.title,
    description: post.excerpt ?? excerpt(post.content, 155),
    alternates: { canonical: `/blog/${slug}` },
    openGraph: { type: "article", title: post.title },
  };
}

export default async function BlogPostPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const post = await getBlogPost(slug);

  if (!post) notFound();

  return (
    <article className="mx-auto max-w-3xl px-4 py-12">
      <p className="text-sm text-slate-500 dark:text-slate-400">
        {formatDate(post.published_at)}
      </p>
      <h1 className="mt-2 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
        {post.title}
      </h1>

      {/* Content is authored by editors in the admin panel, not user input. */}
      <div
        className="prose prose-slate mt-8 max-w-none dark:prose-invert"
        dangerouslySetInnerHTML={{ __html: post.content ?? "" }}
      />
    </article>
  );
}
