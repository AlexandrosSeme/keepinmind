import React from "react";
import { QRCodeSVG } from "qrcode.react";
import { Printer } from "lucide-react";
import { useTranslation } from "react-i18next";
import { PageHeader } from "@/shared/ui";

const portalUrl = () => `${window.location.origin}/member`;

/** One printed QR for the front desk. It opens the member portal and is not a door pass. */
const PortalQrPage: React.FC = () => {
  const { t } = useTranslation("qrCodes");
  const url = portalUrl();

  return (
    <div>
      <PageHeader
        title={t("portalPoster.title")}
        actions={
          <button type="button" className="btn btn-primary d-print-none" onClick={() => window.print()}>
            <Printer size={16} className="me-2" />
            {t("portalPoster.print")}
          </button>
        }
      />

      <div className="card border-0 shadow-sm">
        <div className="card-body text-center py-5">
          <p className="text-muted mb-4 d-print-none">{t("portalPoster.subtitle")}</p>
          <div className="d-inline-block bg-white p-3 border rounded">
            <QRCodeSVG value={url} size={280} level="M" includeMargin />
          </div>
          <p className="mt-4 mb-1 fw-semibold">{url}</p>
          <p className="text-muted mb-0">{t("portalPoster.door")}</p>
          <p className="text-muted mb-0">{t("portalPoster.steps")}</p>
        </div>
      </div>
    </div>
  );
};

export default PortalQrPage;
