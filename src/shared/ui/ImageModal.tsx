import React from "react";
import { useTranslation } from "react-i18next";
import { X } from "lucide-react";
import Modal from "./Modal";
import "./ImageModal.scss";

interface ImageModalProps {
  title: string;
  src: string;
  alt?: string;
  onClose: () => void;
}

const ImageModal: React.FC<ImageModalProps> = ({
  title,
  src,
  alt = "",
  onClose,
}) => {
  const { t } = useTranslation();
  return (
    <Modal
      title={title}
      onClose={onClose}
      size="lg"
      centered
      dark
      className="km-image-modal"
      bodyClassName="p-0"
    >
      <button
        type="button"
        className="km-image-modal__close"
        onClick={onClose}
        aria-label={t("actions.close")}
      >
        <X size={18} />
      </button>
      <img src={src} alt={alt} className="img-fluid w-100 km-image-modal__img" />
    </Modal>
  );
};

export default ImageModal;
