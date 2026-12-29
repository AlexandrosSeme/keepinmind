import React from "react";
import { QRCodeSVG } from "qrcode.react";
import { Printer } from "lucide-react";
import { useTranslation } from "react-i18next";
import { MelosMark } from "@/shared/ui";
import "./PortalQrPage.scss";

const portalUrl = () => `${window.location.origin}/member`;

/** Front-desk tablet poster. Members scan it to open the portal. It is not a door pass. */
const PortalQrPage: React.FC = () => {
  const { t } = useTranslation("qrCodes");
  const url = portalUrl();

  return (
    <div className="km-portal-qr">
      <header className="km-portal-qr__brand">
        <div className="km-portal-qr__melos">
          <MelosMark className="km-portal-qr__mark" />
          <span>Melos</span>
        </div>
        <div className="km-portal-qr__gym" aria-label="Colosseum Gym">
          <img
            className="km-portal-qr__gym-mark"
            src="/brand/colosseum-mark.png?v=2"
            alt=""
          />
          <span>Colosseum Gym</span>
        </div>
        <button
          type="button"
          className="km-portal-qr__print d-print-none"
          onClick={() => window.print()}
        >
          <Printer size={16} />
          {t("portalPoster.print")}
        </button>
      </header>

      <section className="km-portal-qr__stage">
        <p className="km-portal-qr__kicker">{t("portalPoster.kicker")}</p>
        <h1>{t("portalPoster.title")}</h1>
        <p className="km-portal-qr__lead">{t("portalPoster.subtitle")}</p>

        <div className="km-portal-qr__code">
          <QRCodeSVG value={url} size={420} level="M" includeMargin />
        </div>

        <p className="km-portal-qr__url">{url}</p>
        <ol className="km-portal-qr__steps">
          <li>{t("portalPoster.stepScan")}</li>
          <li>{t("portalPoster.stepInstall")}</li>
          <li>{t("portalPoster.stepSignIn")}</li>
          <li>{t("portalPoster.stepDoor")}</li>
        </ol>
        <p className="km-portal-qr__note">{t("portalPoster.door")}</p>
      </section>
    </div>
  );
};

export default PortalQrPage;
