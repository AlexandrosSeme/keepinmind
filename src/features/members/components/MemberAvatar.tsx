import React from "react";
import { User } from "lucide-react";
import { surnameFirst } from "@/shared/lib/personName";
import { useMemberPhoto } from "../hooks/useMemberPhoto";
import type { Member } from "../types";
import "./MemberAvatar.scss";

interface MemberAvatarProps {
  member: Pick<Member, "id" | "name" | "photo_url">;
  onPhotoClick?: (photoUrl: string) => void;
}

const MemberAvatar: React.FC<MemberAvatarProps> = ({ member, onPhotoClick }) => {
  const src = useMemberPhoto(member.photo_url ? member.id : undefined);

  if (!src) {
    return (
      <div className="km-avatar-soft rounded-circle d-flex flex-center me-3 km-member-avatar">
        <User size={10} className="text-primary" />
      </div>
    );
  }

  return (
    <img
      src={src}
      alt={surnameFirst(member.name)}
      className="rounded-circle me-3 km-member-avatar km-member-avatar--photo"
      onClick={() => onPhotoClick?.(src)}
    />
  );
};

export default MemberAvatar;
