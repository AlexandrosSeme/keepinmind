import { useEffect, useState, type ReactNode } from "react";
import type { Member } from "@/features/members";
import i18n from "@/shared/i18n";
import {
  clearMemberSession,
  fetchPortalProfile,
  loadMemberSession,
  loginMemberByPhone,
  registerWalkIn,
  type MemberSession,
} from "../api";
import { MemberSessionContext } from "./context";

export default function MemberSessionProvider({
  children,
}: {
  children: ReactNode;
}) {
  const [session, setSession] = useState<MemberSession | null>(null);
  const [member, setMember] = useState<Member | null>(null);
  const [loading, setLoading] = useState(true);

  const refreshMember = async () => {
    const s = loadMemberSession();
    if (!s) {
      setSession(null);
      setMember(null);
      return;
    }
    setSession(s);
    const m = await fetchPortalProfile();
    if (!m) {
      clearMemberSession();
      setSession(null);
      setMember(null);
      return;
    }
    setMember(m);
  };

  useEffect(() => {
    (async () => {
      setLoading(true);
      await refreshMember();
      setLoading(false);
    })();
  }, []);

  const login = async (phone: string) => {
    const { member: m, error } = await loginMemberByPhone(phone);
    if (error || !m) return error || i18n.t("memberPortal:errors.loginFailed");
    setSession(loadMemberSession());
    setMember(m);
    return null;
  };

  const join = async (input: {
    firstName: string;
    lastName: string;
    phone: string;
    birthDate: string;
    email?: string;
  }) => {
    const { member: m, error } = await registerWalkIn(input);
    if (error || !m) return error || i18n.t("memberPortal:errors.loginFailed");
    setSession(loadMemberSession());
    setMember(m);
    return null;
  };

  const logout = () => {
    clearMemberSession();
    setSession(null);
    setMember(null);
  };

  return (
    <MemberSessionContext.Provider
      value={{ session, member, loading, login, join, logout, refreshMember }}
    >
      {children}
    </MemberSessionContext.Provider>
  );
}
