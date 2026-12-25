import { useEffect, useState } from "react";

const slides = [
  "/gym/floor.jpg",
  "/gym/cables.jpg",
  "/gym/cardio.jpg",
  "/gym/weights.jpg",
  "/gym/dumbbells.jpg",
] as const;

export function HeroSlideshow() {
  const [index, setIndex] = useState(0);

  useEffect(() => {
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) return;

    const timer = window.setInterval(() => {
      setIndex((current) => (current + 1) % slides.length);
    }, 5200);

    return () => window.clearInterval(timer);
  }, []);

  return (
    <div className="hero-photo" aria-hidden="true">
      {slides.map((slide, slideIndex) => (
        <img
          key={slide}
          src={slide}
          alt=""
          className={slideIndex === index ? "is-active" : undefined}
        />
      ))}
    </div>
  );
}
