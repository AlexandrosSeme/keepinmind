export type PackageCategory = "subscription" | "hourly" | "kids";

export type DurationUnit = "day" | "week" | "month" | "year";

export interface Package {
  id: number;
  name: string;
  category: PackageCategory;
  /** Display label kept for older screens. Prefer `durationDays`. */
  duration: string;
  durationDays: number;
  price: number;
}

export type PackageInput = {
  name: string;
  category: PackageCategory;
  durationDays: number;
  price: number;
};
