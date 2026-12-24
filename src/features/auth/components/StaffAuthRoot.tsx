import React from "react";
import { Outlet } from "react-router-dom";
import LocaleGate from "@/shared/i18n/LocaleGate";
import { ensureStaffLocales } from "@/shared/i18n";
import StaffAuthProvider from "../session/StaffAuthProvider";

/** Route element wrapping the staff login and admin routes with the staff session. */
const StaffAuthRoot: React.FC = () => (
  <LocaleGate load={ensureStaffLocales}>
    <StaffAuthProvider>
      <Outlet />
    </StaffAuthProvider>
  </LocaleGate>
);

export default StaffAuthRoot;
