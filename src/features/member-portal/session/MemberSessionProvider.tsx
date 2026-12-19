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
  type WalkInInput,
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
    const { member: m, error, notFound } = await loginMemberByPhone(phone);
    if (notFound) {
      return { error: error || i18n.t("memberPortal:errors.notFound"), notFound: true };
    }
    if (error || !m) {
      return {
        error: error || i18n.t("memberPortal:errors.loginFailed"),
        notFound: false,
      };
    }
    setSession(loadMemberSession());
    setMember((await fetchPortalProfile()) ?? m);
    return { error: null, notFound: false };
  };

  const join = async (input: WalkInInput) => {
    const { member: m, error } = await registerWalkIn(input);
    if (error || !m) return error || i18n.t("memberPortal:errors.loginFailed");
    setSession(loadMemberSession());
    const profile = await fetchPortalProfile();
    setMember(
      profile
        ? { ...profile, awaitingApproval: profile.awaitingApproval || m.awaitingApproval }
        : m,
    );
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
