import { useReveal } from "../hooks/useReveal";
import { useLocale } from "../locale";

const shots = [
  { src: "/gym/floor.jpg", photo: "floor" },
  { src: "/gym/cables.jpg", photo: "cables" },
  { src: "/gym/dumbbells.jpg", photo: "dumbbells" },
  { src: "/gym/cardio.jpg", photo: "cardio" },
  { src: "/gym/studio.jpg", photo: "studio" },
  { src: "/gym/weights.jpg", photo: "weights" },
  { src: "/gym/reception.jpg", photo: "reception" },
  { src: "/gym/entrance.jpg", photo: "entrance" },
] as const;

export function Gallery() {
  const { copy } = useLocale();
  const ref = useReveal<HTMLElement>();
  const loop = [...shots, ...shots];

  return (
    <section className="gallery reveal" ref={ref} aria-label={copy.gallery.title}>
      <div className="wrap">
        <p className="eyebrow">{copy.gallery.eyebrow}</p>
        <h2>{copy.gallery.title}</h2>
      </div>
      <div className="gallery-track">
        {loop.map((shot, index) => (
          <figure className="gallery-card" key={`${shot.src}-${index}`}>
            <img src={shot.src} alt={index < shots.length ? copy.photos[shot.photo] : ""} />
          </figure>
        ))}
      </div>
    </section>
  );
}
