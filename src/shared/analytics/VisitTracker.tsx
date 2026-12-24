import { useEffect } from "react";
import { useLocation } from "react-router-dom";
import { trackPageView } from "./pageViewTracker";

/** Sends every in-app route change to the Melos analytics API. */
const VisitTracker: React.FC = () => {
  const location = useLocation();

  useEffect(() => {
    trackPageView(location.pathname, location.search);
  }, [location.pathname, location.search]);

  return null;
};

export default VisitTracker;
