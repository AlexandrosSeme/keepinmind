import React, { Suspense } from "react";
import { Outlet } from "react-router-dom";
import { PageLoader } from "@/shared/ui";
import VisitTracker from "@/shared/analytics/VisitTracker";

/** Top-level route element: suspense boundary for lazily loaded standalone pages. */
const RootLayout: React.FC = () => (
  <Suspense fallback={<PageLoader />}>
    <VisitTracker />
    <Outlet />
  </Suspense>
);

export default RootLayout;
