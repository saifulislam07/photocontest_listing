import Link from "next/link";

export default function NotFound() {
  return (
    <div className="mx-auto flex max-w-xl flex-col items-center px-4 py-24 text-center">
      <p className="text-sm font-medium text-sky-600 dark:text-sky-400">404</p>
      <h1 className="mt-2 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
        We couldn&apos;t find that page
      </h1>
      <p className="mt-3 text-slate-600 dark:text-slate-400">
        The contest may have closed and been archived, or the link may be wrong.
      </p>
      <Link
        href="/contests"
        className="mt-8 rounded-md bg-slate-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-700 dark:bg-sky-500 dark:hover:bg-sky-400"
      >
        Browse open contests
      </Link>
    </div>
  );
}
