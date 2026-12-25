import { Bookings } from "./components/Bookings";
import { Contact } from "./components/Contact";
import { Features } from "./components/Features";
import { Flow } from "./components/Flow";
import { Gallery } from "./components/Gallery";
import { Header } from "./components/Header";
import { Hero } from "./components/Hero";
import { Portal } from "./components/Portal";
import { useParallax } from "./hooks/useParallax";
import { useLocale } from "./locale";

export default function App() {
  const { copy } = useLocale();
  useParallax();

  return (
    <>
      <Header />
      <main id="top">
        <Hero />
        <Gallery />
        <Flow />
        <Features />
        <Bookings />
        <Portal />
        <Contact />
      </main>
      <footer>
        <div className="wrap">{copy.footer}</div>
      </footer>
    </>
  );
}
