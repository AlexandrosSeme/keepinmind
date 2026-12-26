import { useEffect, useRef } from "react";

function inView(node: HTMLElement) {
  const rect = node.getBoundingClientRect();
  return rect.top < window.innerHeight * 0.92 && rect.bottom > 48;
}

export function useReveal<T extends HTMLElement>() {
  const ref = useRef<T | null>(null);

  useEffect(() => {
    const node = ref.current;
    if (!node) return;

    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) {
      node.classList.add("is-visible");
      return;
    }

    const show = () => node.classList.add("is-visible");

    if (inView(node)) {
      show();
      return;
    }

    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry?.isIntersecting) {
          show();
          cleanup();
        }
      },
      { threshold: 0.08 },
    );

    const onScroll = () => {
      if (inView(node)) {
        show();
        cleanup();
      }
    };

    const cleanup = () => {
      observer.disconnect();
      window.removeEventListener("scroll", onScroll);
    };

    observer.observe(node);
    window.addEventListener("scroll", onScroll, { passive: true });
    return cleanup;
  }, []);

  return ref;
}
