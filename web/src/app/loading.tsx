export default function Loading() {
  return (
    <div className="mx-auto max-w-6xl px-4 py-12">
      <div className="h-9 w-64 animate-pulse rounded-md bg-slate-200 dark:bg-slate-800" />
      <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {Array.from({ length: 6 }).map((_, index) => (
          <div
            key={index}
            className="h-72 animate-pulse rounded-xl bg-slate-100 dark:bg-slate-900"
          />
        ))}
      </div>
    </div>
  );
}
