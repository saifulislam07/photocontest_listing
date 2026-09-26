/**
 * Login, registration and the password reset pages: one card, centred on the
 * paper background, so they read as part of the site.
 */
export default function AuthLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="flex min-h-[75vh] items-center justify-center px-4 py-12 sm:py-16">
      <div className="w-full max-w-[440px] rounded-md border border-border bg-input p-6 shadow-[0_1px_2px_rgba(34,29,20,0.04),0_12px_32px_-12px_rgba(34,29,20,0.12)] sm:p-9">
        {children}
      </div>
    </div>
  );
}
