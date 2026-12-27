import { useState } from "react";
import { useTranslation } from "react-i18next";
import { ArrowDown, ArrowUp, ArrowUpDown } from "lucide-react";

type Value = string | number | null | undefined;
export function useSorting(
  initial = -1,
  descending = false,
  reset?: () => void,
) {
  const { i18n } = useTranslation();
  const [index, choose] = useState(initial);
  const [desc, reverse] = useState(descending);
  const collator = new Intl.Collator(i18n.language, {
    numeric: true,
    sensitivity: "base",
  });
  function controls(names: string[], header = true) {
    return names.map((name, i) => {
      const active = index === i;
      const direction = active ? (desc ? "descending" : "ascending") : "none";
      const button = (
        <button
          className="column-sort"
          type="button"
          key={i}
          aria-pressed={header ? undefined : active}
          onClick={() => {
            choose(i);
            reverse(active ? !desc : false);
            reset?.();
          }}
        >
          {name}
          {!active ? (
            <ArrowUpDown size={13} />
          ) : desc ? (
            <ArrowDown size={13} />
          ) : (
            <ArrowUp size={13} />
          )}
        </button>
      );
      return header ? (
        <th
          key={i}
          scope="col"
          aria-sort={direction}
          className={i === 0 ? "is-label" : "is-metric"}
        >
          {button}
        </th>
      ) : (
        button
      );
    });
  }
  function ordered<T>(items: T[], value: (item: T, column: number) => Value) {
    if (index < 0) return items;
    return [...items].sort((a, b) => {
      const x = value(a, index),
        y = value(b, index);
      if (x == null || y == null) return Number(x == null) - Number(y == null);
      return (
        (desc ? -1 : 1) *
        (typeof x === "number" && typeof y === "number"
          ? x - y
          : collator.compare(String(x), String(y)))
      );
    });
  }
  return { index, dir: desc ? "desc" : "asc", controls, ordered };
}
