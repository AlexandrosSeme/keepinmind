import { useEffect, useState } from "react";
import { loadMemberPhotoUrl, subscribeMemberPhoto } from "../photoApi";

/** Blob URL for a member photo, or null while it loads or when there is none. */
export function useMemberPhoto(memberId?: number): string | null {
  const [src, setSrc] = useState<string | null>(null);
  const [revision, setRevision] = useState(0);

  useEffect(() => {
    if (!memberId) return;
    return subscribeMemberPhoto(memberId, () => setRevision((value) => value + 1));
  }, [memberId]);

  useEffect(() => {
    if (!memberId) {
      setSrc(null);
      return;
    }

    let active = true;
    loadMemberPhotoUrl(memberId).then((url) => {
      if (active) setSrc(url);
    });

    return () => {
      active = false;
    };
  }, [memberId, revision]);

  return src;
}
