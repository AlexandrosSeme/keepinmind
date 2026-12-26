import { useEffect } from "react";
import { useLocation } from "react-router-dom";
import { trackPageView, monitorActivity } from "./pageViewTracker";

/** Sends every in-app route change to the Melos analytics API. */
const VisitTracker: React.FC = () => {
  const location = useLocation();

  useEffect(() => {
    trackPageView(location.pathname);
    return monitorActivity(location.pathname);
  }, [location.pathname, location.search]);

  return null;
};

export default VisitTracker;
