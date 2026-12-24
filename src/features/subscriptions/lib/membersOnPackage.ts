import type { Member } from "@/features/members/types";
import type { Package } from "../types";

export function memberOnPackage(member: Member, pkg: Package): boolean {
  if (member.planId != null) return member.planId === pkg.id;
  return member.package === pkg.name;
}

export function membersOnPackage(members: Member[], pkg: Package): Member[] {
  return members.filter((member) => memberOnPackage(member, pkg));
}

export function activeMembersOnPackage(members: Member[], pkg: Package): Member[] {
  return membersOnPackage(members, pkg).filter((member) => member.status !== "expired");
}
