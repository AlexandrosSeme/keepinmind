import React from "react";
import { announcementDisplayText, looksLikeHtml, sanitizeAnnouncementHtml } from "../lib/html";

const AnnouncementBody: React.FC<{ html: string; className?: string }> = ({
  html,
  className = "",
}) => {
  if (!looksLikeHtml(html)) {
    return (
      <p className={`mb-0 km-announcement-plain ${className}`.trim()}>
        {announcementDisplayText(html)}
      </p>
    );
  }

  return (
    <div
      className={`km-announcement-body ${className}`.trim()}
      dangerouslySetInnerHTML={{ __html: sanitizeAnnouncementHtml(html) }}
    />
  );
};

export default AnnouncementBody;
