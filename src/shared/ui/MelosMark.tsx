interface MelosMarkProps {
  className?: string;
  title?: string;
}

/** Stylized M used on melos.gr. */
export function MelosMark({ className, title }: MelosMarkProps) {
  return (
    <svg
      className={className}
      viewBox="0 0 42 32"
      width="42"
      height="32"
      fill="currentColor"
      aria-hidden={title ? undefined : true}
      role={title ? "img" : undefined}
    >
      {title ? <title>{title}</title> : null}
      <path d="M0 30 9 2h9l3 15L33 2h9l-9 28h-9l4-13-10 12h-4l-2-12-4 13Z" />
    </svg>
  );
}

export default MelosMark;
