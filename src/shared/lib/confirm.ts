import Swal from "sweetalert2";
import "sweetalert2/dist/sweetalert2.min.css";

interface ConfirmWarningOptions {
  title: string;
  text: string;
  confirmText: string;
  cancelText: string;
}

/** Warning dialog used before a destructive action. */
export async function confirmWarning({
  title,
  text,
  confirmText,
  cancelText,
}: ConfirmWarningOptions): Promise<boolean> {
  const result = await Swal.fire({
    icon: "warning",
    title,
    text,
    showCancelButton: true,
    confirmButtonText: confirmText,
    cancelButtonText: cancelText,
    confirmButtonColor: "#d63b3b",
    cancelButtonColor: "#6b6b6b",
    reverseButtons: true,
    focusCancel: true,
  });
  return result.isConfirmed;
}

export async function alertError(title: string, text: string): Promise<void> {
  await Swal.fire({
    icon: "error",
    title,
    text,
    confirmButtonColor: "#d4a800",
  });
}
