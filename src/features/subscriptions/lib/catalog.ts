import i18n from "@/shared/i18n";
import type { Package } from "../types";

export const PACKAGE_CATALOG = [
  { id: "day", days: 1, sort: 1 },
  { id: "week", days: 7, sort: 2 },
  { id: "month", days: 30, sort: 3 },
  { id: "quarter", days: 90, sort: 4 },
  { id: "half", days: 180, sort: 5 },
  { id: "nine", days: 270, sort: 6 },
  { id: "year", days: 365, sort: 7 },
] as const;

export type PackageCatalogId = (typeof PACKAGE_CATALOG)[number]["id"];

export function catalogEntry(days: number) {
  return PACKAGE_CATALOG.find((item) => item.days === days) ?? null;
}

export function isCatalogPackage(pkg: Pick<Package, "durationDays">): boolean {
  return catalogEntry(pkg.durationDays) !== null;
}

export function catalogPackages(packages: Package[]): Package[] {
  const byDays = new Map<number, Package>();
  for (const pkg of packages.filter(isCatalogPackage)) {
    if (!byDays.has(pkg.durationDays)) byDays.set(pkg.durationDays, pkg);
  }
  return [...byDays.values()].sort(
    (a, b) => a.durationDays - b.durationDays || a.id - b.id,
  );
}

export function missingCatalog(packages: Package[]) {
  const taken = new Set(packages.map((pkg) => pkg.durationDays));
  return PACKAGE_CATALOG.filter((item) => !taken.has(item.days));
}

export function catalogName(pkg: Pick<Package, "name" | "durationDays">): string {
  return pkg.name;
}

export function catalogTerm(days: number): string {
  const entry = catalogEntry(days);
  return entry
    ? i18n.t(`subscriptions:catalogTerm.${entry.id}`)
    : i18n.t("subscriptions:fields.durationDays", { count: days });
}

export function catalogStoredName(id: PackageCatalogId): string {
  return i18n.t(`subscriptions:catalog.${id}`);
}
