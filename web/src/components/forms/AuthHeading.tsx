/** Heading block shared by the login, register and password reset cards. */
export function AuthHeading({
  eyebrow,
  title,
  children,
}: {
  eyebrow: string;
  title: string;
  children?: React.ReactNode;
}) {
  return (
    <header>
      <p className="text-xs font-medium tracking-[0.24em] text-accent uppercase">{eyebrow}</p>
      <h1 className="mt-2 font-headings text-3xl leading-tight font-bold tracking-tight text-foreground">
        {title}
      </h1>
      {children ? <p className="mt-2 text-sm leading-relaxed text-muted-foreground">{children}</p> : null}
    </header>
  );
}
