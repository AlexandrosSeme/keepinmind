import React, { Suspense, lazy } from "react";
import { useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { Dumbbell, Server } from "lucide-react";
import { PageLoader } from "@/shared/ui";
import { useStaffAuth } from "@/features/auth";
import DashboardHeader from "../components/DashboardHeader";
import "./DashboardPage.scss";

const AdminSystemDashboard = lazy(() => import("../views/AdminSystemDashboard"));
const ManagerGymDashboard = lazy(() =>
  import("../views/GymDashboard").then((module) => ({ default: module.ManagerGymDashboard })),
);
const TrainerGymDashboard = lazy(() =>
  import("../views/GymDashboard").then((module) => ({ default: module.TrainerGymDashboard })),
);

type AdminTab = "system" | "gym";

/** Admins (devs) switch between the system view and the gym monitoring view. */
const AdminDashboard: React.FC = () => {
  const { t } = useTranslation("dashboard");
  const [params, setParams] = useSearchParams();
  const tab: AdminTab = params.get("view") === "gym" ? "gym" : "system";

  const tabs: { key: AdminTab; icon: React.ReactNode }[] = [
    { key: "system", icon: <Server size={14} /> },
    { key: "gym", icon: <Dumbbell size={14} /> },
  ];

  return (
    <div className="km-dash">
      <DashboardHeader
        subtitle={t(tab === "system" ? "subtitle.admin" : "subtitle.gym")}
        actions={
          <div className="km-tabs" role="tablist">
            {tabs.map(({ key, icon }) => (
              <button
                key={key}
                type="button"
                role="tab"
                aria-selected={tab === key}
                className={`km-tabs__tab${tab === key ? " is-active" : ""}`}
                onClick={() => setParams(key === "system" ? {} : { view: key }, { replace: true })}
              >
                {icon}
                {t(`tabs.${key}`)}
              </button>
            ))}
          </div>
        }
      />
      <Suspense fallback={<PageLoader />}>
        {tab === "system" ? <AdminSystemDashboard /> : <ManagerGymDashboard embedded />}
      </Suspense>
    </div>
  );
};

/** Each staff role gets the dashboard that matches its daily work. */
const DashboardPage: React.FC = () => {
  const { role } = useStaffAuth();
  if (role === "admin") return <AdminDashboard />;
  return (
    <Suspense fallback={<PageLoader />}>
      {role === "owner" ? <ManagerGymDashboard /> : <TrainerGymDashboard />}
    </Suspense>
  );
};

export default DashboardPage;
