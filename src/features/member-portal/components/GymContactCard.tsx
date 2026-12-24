import React from "react";
import { Building2, ChevronRight, Mail, MapPin, Phone } from "lucide-react";
import { useTranslation } from "react-i18next";
import type { PortalGymContact } from "../api";
import { MemberCardTitle } from "./MemberHeading";

function telHref(phone: string): string {
  return `tel:${phone.replace(/[^\d+]/g, "")}`;
}

function mapsHref(address: string): string {
  return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
}

const GymContactCard: React.FC<{ gym: PortalGymContact }> = ({ gym }) => {
  const { t } = useTranslation("memberPortal");

  if (!gym.phone && !gym.email && !gym.address && !gym.name) return null;

  return (
    <div className="mp-card">
      <MemberCardTitle icon={Building2}>{gym.name || t("profile.gym")}</MemberCardTitle>
      <div className="mp-contact-list">
        {gym.phone && (
          <a className="mp-contact-row" href={telHref(gym.phone)}>
            <span className="mp-contact-row__icon" aria-hidden="true">
              <Phone size={16} />
            </span>
            <span className="mp-contact-row__body">
              <small>{t("profile.gymPhone")}</small>
              <strong>{gym.phone}</strong>
            </span>
            <ChevronRight size={16} className="mp-contact-row__chevron" />
          </a>
        )}
        {gym.email && (
          <a className="mp-contact-row" href={`mailto:${gym.email}`}>
            <span className="mp-contact-row__icon" aria-hidden="true">
              <Mail size={16} />
            </span>
            <span className="mp-contact-row__body">
              <small>{t("profile.gymEmail")}</small>
              <strong>{gym.email}</strong>
            </span>
            <ChevronRight size={16} className="mp-contact-row__chevron" />
          </a>
        )}
        {gym.address && (
          <a
            className="mp-contact-row"
            href={mapsHref(gym.address)}
            target="_blank"
            rel="noreferrer"
          >
            <span className="mp-contact-row__icon" aria-hidden="true">
              <MapPin size={16} />
            </span>
            <span className="mp-contact-row__body">
              <small>{t("profile.gymAddress")}</small>
              <strong>{gym.address}</strong>
            </span>
            <ChevronRight size={16} className="mp-contact-row__chevron" />
          </a>
        )}
      </div>
    </div>
  );
};

export default GymContactCard;
