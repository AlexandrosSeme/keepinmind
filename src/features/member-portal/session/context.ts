import { createContext } from "react";
import type { Member } from "@/features/members";
import type { MemberSession, WalkInInput } from "../api";

export interface MemberLoginOutcome {
  error: string | null;
  notFound: boolean;
  needsPinSetup: boolean;
}

export interface MemberSessionContextValue {
  session: MemberSession | null;
  member: Member | null;
  loading: boolean;
  login: (phone: string, pin: string) => Promise<MemberLoginOutcome>;
  loginWithOtp: (phone: string, code: string) => Promise<MemberLoginOutcome>;
  setupPin: (phone: string, pin: string, pinConfirmation: string) => Promise<MemberLoginOutcome>;
  join: (input: WalkInInput) => Promise<string | null>;
  logout: () => void;
  refreshMember: () => Promise<void>;
}

export const MemberSessionContext = createContext<
  MemberSessionContextValue | undefined
>(undefined);
