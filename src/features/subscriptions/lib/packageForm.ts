import { splitDuration } from "./duration";
import type { DurationUnit, Package, PackageCategory } from "../types";

export interface PackageFormState {
  name: string;
  category: PackageCategory;
  amount: number;
  unit: DurationUnit;
  price: string;
}

export const emptyPackageForm: PackageFormState = {
  name: "",
  category: "subscription",
  amount: 1,
  unit: "month",
  price: "",
};

export function packageToForm(pkg: Package): PackageFormState {
  const split = splitDuration(pkg.durationDays);
  return {
    name: pkg.name,
    category: pkg.category,
    amount: split.amount,
    unit: split.unit,
    price: pkg.price ? String(pkg.price) : "",
  };
}

export function parsePackagePrice(value: string): number {
  const normalised = value.replace(",", ".").replace(/[^\d.]/g, "");
  const amount = Number.parseFloat(normalised);
  return Number.isFinite(amount) && amount >= 0 ? Math.round(amount * 100) / 100 : 0;
}
