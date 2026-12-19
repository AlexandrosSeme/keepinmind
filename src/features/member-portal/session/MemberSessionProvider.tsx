import { useEffect, useState, type ReactNode } from "react";
import type { Member } from "@/features/members";
import { ApiError } from "@/shared/api/httpClient";
import i18n from "@/shared/i18n";
import {
  clearMemberSession,
  fetchPortalProfile,
  loadCachedMember,
  loadMemberSession,
  loginMemberByPhone,
  memberFromSession,
  registerWalkIn,
  saveCachedMember,
  type MemberSession,
  type WalkInInput,
} from "../api";
import { MemberSessionContext } from "./context";

function remember(member: Member): Member {
  saveCachedMember(member);
  return member;
}

export default function MemberSessionProvider({
  children,
}: {
  children: ReactNode;
}) {
  const [session, setSession] = useState<MemberSession | null>(() => loadMemberSession());
  const [member, setMember] = useState<Member | null>(() => loadCachedMember());
  const [loading, setLoading] = useState(true);

  const refreshMember = async () => {
    const s = loadMemberSession();
    if (!s) {
      setSession(null);
      setMember(null);
      return;
    }
    setSession(s);
    try {
      const m = await fetchPortalProfile();
      if (m) {
        setMember(remember(m));
        return;
      }
    } catch (error) {
      if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
        clearMemberSession();
        setSession(null);
        setMember(null);
        return;
      }
    }
    const cached = loadCachedMember();
    setMember(cached && cached.id === s.memberId ? cached : memberFromSession(s));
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
    const saved = loadMemberSession();
    if (!saved) {
      return { error: i18n.t("memberPortal:errors.loginFailed"), notFound: false };
    }
    setSession(saved);
    setMember(remember(m));
    void fetchPortalProfile()
      .then((profile) => {
        if (profile) setMember(remember(profile));
      })
      .catch(() => {
        // Keep the login payload if the profile refresh fails.
      });
    return { error: null, notFound: false };
  };

  const join = async (input: WalkInInput) => {
    let { member: m, error, status } = await registerWalkIn(input);
    if ((!m || error) && (status === 409 || (status !== undefined && status >= 500))) {
      const recovered = await loginMemberByPhone(input.phone);
      if (recovered.member) {
        m = recovered.member;
        error = null;
      }
    }
    if (error || !m) return error || i18n.t("memberPortal:errors.registerError");
    const saved = loadMemberSession();
    if (!saved) return i18n.t("memberPortal:errors.registerError");
    setSession(saved);
    setMember(remember(m));
    void fetchPortalProfile()
      .then((profile) => {
        if (!profile) return;
        setMember(
          remember({
            ...profile,
            awaitingApproval: Boolean(profile.awaitingApproval || m.awaitingApproval),
          }),
        );
      })
      .catch(() => {
        // The register payload is enough to open the portal.
      });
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
