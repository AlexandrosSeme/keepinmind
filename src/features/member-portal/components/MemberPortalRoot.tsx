import React, { Suspense } from "react";
import { Outlet } from "react-router-dom";
import LocaleGate from "@/shared/i18n/LocaleGate";
import { ensurePortalLocales } from "@/shared/i18n";
import MemberSessionProvider from "../session/MemberSessionProvider";
import MemberInstallProvider from "../pwa/MemberInstallProvider";
import MemberWait from "./MemberWait";
import "../styles/memberPortal.scss";

/** Route element wrapping every `/member/*` route with the member session. */
const MemberPortalRoot: React.FC = () => (
  <LocaleGate load={ensurePortalLocales} fallback={<MemberWait screen />}>
    <MemberSessionProvider>
      <MemberInstallProvider>
        <Suspense fallback={<MemberWait screen />}>
          <Outlet />
        </Suspense>
      </MemberInstallProvider>
    </MemberSessionProvider>
  </LocaleGate>
);

export default MemberPortalRoot;
