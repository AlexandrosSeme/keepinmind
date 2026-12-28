import React, { Suspense, useState } from "react";
import { Outlet } from "react-router-dom";
import { PageLoader } from "@/shared/ui";
import { GlobalQRScanner } from "@/features/checkin";
import Sidebar from "./Sidebar";
import TopBar from "./TopBar";
import "./AdminLayout.scss";

const SIDEBAR_KEY = "melos.staff.sidebarCollapsed";

const readCollapsed = () => {
  try {
    return localStorage.getItem(SIDEBAR_KEY) === "1";
  } catch {
    return false;
  }
};

const AdminLayout: React.FC = () => {
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [collapsed, setCollapsed] = useState(readCollapsed);

  const toggleCollapsed = () => {
    setCollapsed((current) => {
      const next = !current;
      try {
        localStorage.setItem(SIDEBAR_KEY, next ? "1" : "0");
      } catch {
        // The choice still applies for this visit.
      }
      return next;
    });
  };

  return (
    <div className="km-shell">
      <Sidebar
        open={sidebarOpen}
        collapsed={collapsed}
        onToggleCollapsed={toggleCollapsed}
        onClose={() => setSidebarOpen(false)}
      />

      <div className="km-main">
        <TopBar onMenuClick={() => setSidebarOpen(true)} />

        <main className="km-main__content p-3 p-lg-4">
          <Suspense fallback={<PageLoader />}>
            <Outlet />
          </Suspense>
        </main>
      </div>

      <GlobalQRScanner />
    </div>
  );
};

export default AdminLayout;
