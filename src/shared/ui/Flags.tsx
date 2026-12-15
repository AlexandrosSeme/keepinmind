import React, { useId } from "react";

interface FlagProps {
  className?: string;
}

const FlagSvg: React.FC<FlagProps & { children: React.ReactNode; viewBox?: string }> = ({
  className,
  children,
  viewBox = "0 0 60 40",
}) => (
  <svg viewBox={viewBox} className={className} aria-hidden="true">
    {children}
  </svg>
);

export const GreekFlag: React.FC<FlagProps> = ({ className }) => (
  <svg viewBox="0 0 27 18" className={className} aria-hidden="true">
    <rect width="27" height="18" fill="#0D5EAF" />
    {[2, 6, 10, 14].map((y) => (
      <rect key={y} y={y} width="27" height="2" fill="#fff" />
    ))}
    <rect width="10" height="10" fill="#0D5EAF" />
    <rect x="4" width="2" height="10" fill="#fff" />
    <rect y="4" width="10" height="2" fill="#fff" />
  </svg>
);

export const UkFlag: React.FC<FlagProps> = ({ className }) => {
  const id = useId();
  const clip = `${id}-t`;
  return (
    <svg
      viewBox="0 0 60 30"
      preserveAspectRatio="xMidYMid slice"
      className={className}
      aria-hidden="true"
    >
      <clipPath id={clip}>
        <path d="M30,15 h30 v15 z v15 h-30 z h-30 v-15 z v-15 h30 z" />
      </clipPath>
      <rect width="60" height="30" fill="#012169" />
      <path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" strokeWidth="6" />
      <path
        d="M0,0 L60,30 M60,0 L0,30"
        clipPath={`url(#${clip})`}
        stroke="#C8102E"
        strokeWidth="4"
      />
      <path d="M30,0 v30 M0,15 h60" stroke="#fff" strokeWidth="10" />
      <path d="M30,0 v30 M0,15 h60" stroke="#C8102E" strokeWidth="6" />
    </svg>
  );
};

export const CyprusFlag: React.FC<FlagProps> = ({ className }) => (
  <FlagSvg className={className}>
    <rect width="60" height="40" fill="#fff" />
    <ellipse cx="30" cy="22" rx="14" ry="8" fill="#D47600" />
    <path d="M18 16c6-6 16-6 22 1" fill="none" stroke="#2E7D32" strokeWidth="2" />
  </FlagSvg>
);

export const AlbaniaFlag: React.FC<FlagProps> = ({ className }) => (
  <FlagSvg className={className}>
    <rect width="60" height="40" fill="#E41E20" />
    <path d="M30 8l4 6h6l-5 4 2 6-7-4-7 4 2-6-5-4h6z" fill="#111" />
  </FlagSvg>
);

export const BulgariaFlag: React.FC<FlagProps> = ({ className }) => (
  <FlagSvg className={className}>
    <rect width="60" height="40" fill="#fff" />
    <rect y="13.3" width="60" height="13.4" fill="#00966E" />
    <rect y="26.6" width="60" height="13.4" fill="#D62612" />
  </FlagSvg>
);

export const RomaniaFlag: React.FC<FlagProps> = ({ className }) => (
  <FlagSvg className={className}>
    <rect width="60" height="40" fill="#FCD116" />
    <rect width="20" height="40" fill="#002B7F" />
    <rect x="40" width="20" height="40" fill="#CE1126" />
  </FlagSvg>
);

export const GermanyFlag: React.FC<FlagProps> = ({ className }) => (
  <FlagSvg className={className}>
    <rect width="60" height="40" fill="#000" />
    <rect y="13.3" width="60" height="13.4" fill="#DD0000" />
    <rect y="26.6" width="60" height="13.4" fill="#FFCE00" />
  </FlagSvg>
);

export const ItalyFlag: React.FC<FlagProps> = ({ className }) => (
  <FlagSvg className={className}>
    <rect width="60" height="40" fill="#fff" />
    <rect width="20" height="40" fill="#009246" />
    <rect x="40" width="20" height="40" fill="#CE2B37" />
  </FlagSvg>
);

export const FranceFlag: React.FC<FlagProps> = ({ className }) => (
  <FlagSvg className={className}>
    <rect width="60" height="40" fill="#fff" />
    <rect width="20" height="40" fill="#0055A4" />
    <rect x="40" width="20" height="40" fill="#EF4135" />
  </FlagSvg>
);

export const UsFlag: React.FC<FlagProps> = ({ className }) => (
  <FlagSvg className={className}>
    <rect width="60" height="40" fill="#fff" />
    {[0, 6.15, 12.3, 18.45, 24.6, 30.75, 36.9].map((y) => (
      <rect key={y} y={y} width="60" height="3.1" fill="#B22234" />
    ))}
    <rect width="26" height="21.5" fill="#3C3B6E" />
  </FlagSvg>
);
