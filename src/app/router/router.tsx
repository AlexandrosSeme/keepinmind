import { lazy } from "react";
import { createBrowserRouter, Navigate, type RouteObject } from "react-router-dom";
import { PORTAL_CLASSES_ENABLED } from "@/features/member-portal/features";
import RequirePermission from "@/features/auth/components/RequirePermission";
import RequireStaff from "@/features/auth/components/RequireStaff";
import StaffAuthRoot from "@/features/auth/components/StaffAuthRoot";
import RootLayout from "@/app/layout/RootLayout";
import NotFoundPage from "./NotFoundPage";
import { extraStaffRoutes, staffPages, type StaffPage } from "./staffPages";
import { ensureQrLocales } from "@/shared/i18n";

const StaffLoginPage = lazy(() => import("@/features/auth/pages/StaffLoginPage"));
const PublicQRPage = lazy(async () => {
  await ensureQrLocales();
  return import("@/features/qr-codes/pages/PublicQRPage");
});
const AdminLayout = lazy(() => import("@/app/layout/AdminLayout"));
const MemberPortalRoot = lazy(
  () => import("@/features/member-portal/components/MemberPortalRoot"),
);
const MemberLayout = lazy(
  () => import("@/features/member-portal/components/MemberLayout"),
);
const MemberLoginPage = lazy(() => import("@/features/member-portal/pages/MemberLoginPage"));
const MemberHomePage = lazy(() => import("@/features/member-portal/pages/MemberHomePage"));
const MemberAnnouncementsPage = lazy(
  () => import("@/features/member-portal/pages/MemberAnnouncementsPage"),
);
const MemberAnnouncementPage = lazy(
  () => import("@/features/member-portal/pages/MemberAnnouncementPage"),
);
const MemberSchedulePage = lazy(
  () => import("@/features/member-portal/pages/MemberSchedulePage"),
);
const MemberBookingsPage = lazy(
  () => import("@/features/member-portal/pages/MemberBookingsPage"),
);
const MemberQRPage = lazy(() => import("@/features/member-portal/pages/MemberQRPage"));
const MemberReportsPage = lazy(
  () => import("@/features/member-portal/pages/MemberReportsPage"),
);
const MemberProfilePage = lazy(
  () => import("@/features/member-portal/pages/MemberProfilePage"),
);

function guarded(page: Pick<StaffPage, "element" | "anyOf">) {
  if (!page.anyOf) return page.element;
  return <RequirePermission anyOf={page.anyOf}>{page.element}</RequirePermission>;
}

const staffChildRoutes: RouteObject[] = [
  { index: true, element: <Navigate to="/dashboard" replace /> },
  ...staffPages.flatMap((page) =>
    page.element ? [{ path: page.path, element: guarded(page) }] : [],
  ),
  ...extraStaffRoutes.map((page) => ({ path: page.path, element: guarded(page) })),
  { path: "*", element: <NotFoundPage /> },
];

export const router = createBrowserRouter([
  {
    element: <RootLayout />,
    children: [
      { path: "/my-qr", element: <PublicQRPage /> },
      {
        path: "/member",
        element: <MemberPortalRoot />,
        children: [
          { index: true, element: <MemberLoginPage /> },
          {
            path: "app",
            element: <MemberLayout />,
            children: [
              { index: true, element: <MemberHomePage /> },
              { path: "announcements", element: <MemberAnnouncementsPage /> },
              { path: "announcements/:announcementId", element: <MemberAnnouncementPage /> },
              {
                path: "schedule",
                element: PORTAL_CLASSES_ENABLED ? (
                  <MemberSchedulePage />
                ) : (
                  <Navigate to="/member/app" replace />
                ),
              },
              {
                path: "bookings",
                element: PORTAL_CLASSES_ENABLED ? (
                  <MemberBookingsPage />
                ) : (
                  <Navigate to="/member/app" replace />
                ),
              },
              { path: "qr", element: <MemberQRPage /> },
              { path: "reports", element: <MemberReportsPage /> },
              { path: "profile", element: <MemberProfilePage /> },
            ],
          },
        ],
      },
      {
        element: <StaffAuthRoot />,
        children: [
          { path: "/login", element: <StaffLoginPage /> },
          {
            path: "/",
            element: (
              <RequireStaff>
                <AdminLayout />
              </RequireStaff>
            ),
            children: staffChildRoutes,
          },
        ],
      },
    ],
  },
]);
