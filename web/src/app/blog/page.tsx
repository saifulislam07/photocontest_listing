import type { Metadata } from "next";
import Link from "next/link";

import { getBlogPosts } from "@/lib/queries";
import { formatDate } from "@/lib/utils";

export const revalidate = 3600;

export const metadata: Metadata = {
  title: "Blog",
  description: "Guides and news about entering photography competitions.",
  alternates: { canonical: "/blog" },
};

export default async function BlogIndexPage() {
  const { data: posts } = await getBlogPosts();

  return (
    <div className="mx-auto max-w-3xl px-4 py-12">
      <h1 className="text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
        Blog
      </h1>

      <div className="mt-8 space-y-6">
        {posts.map((post) => (
          <article
            key={post.id}
            className="border-b border-slate-200 pb-6 last:border-0 dark:border-slate-800"
          >
            <p className="text-xs text-slate-500 dark:text-slate-400">
              {formatDate(post.published_at)}
            </p>
            <h2 className="mt-1 text-xl font-semibold text-slate-900 dark:text-slate-50">
              <Link href={`/blog/${post.slug}`} className="hover:underline">
                {post.title}
              </Link>
            </h2>
            {post.excerpt ? (
              <p className="mt-2 text-slate-600 dark:text-slate-400">{post.excerpt}</p>
            ) : null}
          </article>
        ))}

        {posts.length === 0 ? (
          <p className="text-slate-500 dark:text-slate-400">No posts yet.</p>
        ) : null}
      </div>
    </div>
  );
}
