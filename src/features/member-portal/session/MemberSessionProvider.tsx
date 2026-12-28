import { useCallback, useEffect, useState, type ReactNode } from "react";
import type { Member } from "@/features/members";
import { ApiError } from "@/shared/api/httpClient";
import i18n from "@/shared/i18n";
import { identifyMember } from "@/shared/lib/umami";
import {
  clearMemberSession,
  fetchPortalProfile,
  loadCachedMember,
  loadMemberSession,
  loginMemberByOtp,
  loginMemberByPhone,
  memberFromSession,
  registerWalkIn,
  setupMemberPin,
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

  const refreshMember = useCallback(async () => {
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
        setMember((current) => {
          const next = remember(m);
          return current && JSON.stringify(current) === JSON.stringify(next)
            ? current
            : next;
        });
        return;
      }
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        clearMemberSession();
        setSession(null);
        setMember(null);
        return;
      }
      if (error instanceof ApiError && error.status === 403) {
        const cached = loadCachedMember();
        if (cached?.awaitingDeviceApproval) {
          setMember(cached);
          return;
        }
        clearMemberSession();
        setSession(null);
        setMember(null);
        return;
      }
    }
    const cached = loadCachedMember();
    setMember(cached && cached.id === s.memberId ? cached : memberFromSession(s));
  }, []);

  useEffect(() => {
    (async () => {
      setLoading(true);
      await refreshMember();
      setLoading(false);
    })();
  }, [refreshMember]);

  useEffect(() => {
    if (member) identifyMember(member);
  }, [member]);

  const applyLogin = async (result: {
    member: import("@/features/members").Member | null;
    error: string | null;
    notFound: boolean;
    needsPinSetup: boolean;
  }) => {
    if (result.notFound) {
      return {
        error: result.error || i18n.t("memberPortal:errors.notFound"),
        notFound: true,
        needsPinSetup: false,
      };
    }
    if (result.needsPinSetup) {
      return { error: null, notFound: false, needsPinSetup: true };
    }
    if (result.error || !result.member) {
      return {
        error: result.error || i18n.t("memberPortal:errors.loginFailed"),
        notFound: false,
        needsPinSetup: false,
      };
    }
    const saved = loadMemberSession();
    if (!saved) {
      return { error: i18n.t("memberPortal:errors.loginFailed"), notFound: false, needsPinSetup: false };
    }
    setSession(saved);
    setMember(remember(result.member));
    void fetchPortalProfile()
      .then((profile) => {
        if (profile) setMember(remember(profile));
      })
      .catch(() => {
        // Keep the login payload if the profile refresh fails.
      });
    return { error: null, notFound: false, needsPinSetup: false };
  };

  const login = async (phone: string, pin: string) => applyLogin(await loginMemberByPhone(phone, pin));

  const loginWithOtp = async (phone: string, code: string) =>
    applyLogin(await loginMemberByOtp(phone, code));

  const setupPin = async (phone: string, pin: string, pinConfirmation: string) =>
    applyLogin(await setupMemberPin(phone, pin, pinConfirmation));

  const join = async (input: WalkInInput) => {
    const registered = await registerWalkIn(input);
    let { member: m, error } = registered;
    const { status } = registered;
    if ((!m || error) && status !== undefined && status >= 500) {
      const recovered = await loginMemberByPhone(input.phone, input.pin);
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
      value={{ session, member, loading, login, loginWithOtp, setupPin, join, logout, refreshMember }}
    >
      {children}
    </MemberSessionContext.Provider>
  );
}
