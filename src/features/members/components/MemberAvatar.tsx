import React from "react";
import { User } from "lucide-react";
import { surnameFirst } from "@/shared/lib/personName";
import { useMemberPhoto } from "../hooks/useMemberPhoto";
import type { Member } from "../types";
import "./MemberAvatar.scss";

interface MemberAvatarProps {
  member: Pick<Member, "id" | "name" | "photo_url">;
  onPhotoClick?: (photoUrl: string) => void;
  /** Compact avatar for dense lists such as the live check-in feed. */
  size?: "md" | "sm";
}

const MemberAvatar: React.FC<MemberAvatarProps> = ({ member, onPhotoClick, size = "md" }) => {
  const src = useMemberPhoto(member.photo_url ? member.id : undefined);
  const compact = size === "sm";
  const sizeClass = compact ? " km-member-avatar--sm" : " me-3";

  if (!src) {
    return (
      <div className={`km-avatar-soft rounded-circle d-flex flex-center km-member-avatar${sizeClass}`}>
        <User size={compact ? 9 : 10} className="text-primary" />
      </div>
    );
  }

  return (
    <img
      src={src}
      alt={surnameFirst(member.name)}
      className={`rounded-circle km-member-avatar km-member-avatar--photo${sizeClass}`}
      onClick={(event) => {
        if (!onPhotoClick) return;
        event.stopPropagation();
        onPhotoClick(src);
      }}
    />
  );
};

export default MemberAvatar;
