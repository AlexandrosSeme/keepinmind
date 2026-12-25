import { Contact } from "./components/Contact";
import { Features } from "./components/Features";
import { Header } from "./components/Header";
import { Hero } from "./components/Hero";
import { Portal } from "./components/Portal";
import { site } from "./content";

export default function App() {
  return (
    <>
      <Header />
      <main id="top">
        <Hero />
        <Features />
        <Portal />
        <Contact />
      </main>
      <footer>
        <div className="wrap">{site.name} · σύστημα διαχείρισης γυμναστηρίου</div>
      </footer>
    </>
  );
}
