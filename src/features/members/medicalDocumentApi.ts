import { ApiError } from "@/shared/api/apiError";
import { LARAVEL_API_URL, LARAVEL_TOKEN_KEY } from "@/shared/api/httpClient";

const MAX_SIDE = 1000;
const JPEG_QUALITY = 0.5;
const MAX_PAGES = 4;

function authHeaders(): Headers {
  const headers = new Headers({ Accept: "application/json" });
  const token = localStorage.getItem(LARAVEL_TOKEN_KEY);
  if (token) headers.set("Authorization", `Bearer ${token}`);
  return headers;
}

async function documentResponse(path: string, init: RequestInit): Promise<Response> {
  if (!LARAVEL_API_URL) {
    throw new ApiError(0, "VITE_LARAVEL_API_URL is not set in .env");
  }
  const response = await fetch(`${LARAVEL_API_URL}${path}`, init);
  if (!response.ok && response.status !== 404) {
    const payload = (await response.json().catch(() => null)) as { message?: string } | null;
    throw new ApiError(
      response.status,
      payload?.message ?? `Medical document request failed (${response.status})`,
    );
  }
  return response;
}

function canvasJpeg(canvas: HTMLCanvasElement, name: string): Promise<File> {
  return new Promise((resolve, reject) => {
    canvas.toBlob(
      (blob) => {
        if (!blob) {
          reject(new Error("Could not compress the document"));
          return;
        }
        resolve(new File([blob], name, { type: "image/jpeg" }));
      },
      "image/jpeg",
      JPEG_QUALITY,
    );
  });
}

async function imageToJpeg(file: File, name: string): Promise<File> {
  const dataUrl = await new Promise<string>((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(String(reader.result));
    reader.onerror = () => reject(new Error("Failed to read file"));
    reader.readAsDataURL(file);
  });
  const image = await new Promise<HTMLImageElement>((resolve, reject) => {
    const img = document.createElement("img");
    img.onload = () => resolve(img);
    img.onerror = () => reject(new Error("Failed to load image"));
    img.src = dataUrl;
  });
  const scale = Math.min(1, MAX_SIDE / Math.max(image.width, image.height, 1));
  const canvas = document.createElement("canvas");
  canvas.width = Math.max(1, Math.round(image.width * scale));
  canvas.height = Math.max(1, Math.round(image.height * scale));
  const context = canvas.getContext("2d");
  if (!context) throw new Error("Could not compress the document");
  context.fillStyle = "#fff";
  context.fillRect(0, 0, canvas.width, canvas.height);
  context.drawImage(image, 0, 0, canvas.width, canvas.height);
  return canvasJpeg(canvas, name);
}

/** Renders each PDF page to a small JPEG so the original file is never stored. */
async function pdfToJpegs(file: File): Promise<File[]> {
  const pdfjs = await import("pdfjs-dist");
  const worker = await import("pdfjs-dist/build/pdf.worker.min.mjs?url");
  pdfjs.GlobalWorkerOptions.workerSrc = worker.default;
  const pdf = await pdfjs.getDocument({ data: await file.arrayBuffer() }).promise;
  const count = Math.min(pdf.numPages, MAX_PAGES);
  const pages: File[] = [];

  for (let index = 1; index <= count; index += 1) {
    const page = await pdf.getPage(index);
    const base = page.getViewport({ scale: 1 });
    const scale = Math.min(1.5, MAX_SIDE / Math.max(base.width, base.height, 1));
    const viewport = page.getViewport({ scale });
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(viewport.width));
    canvas.height = Math.max(1, Math.round(viewport.height));
    const context = canvas.getContext("2d");
    if (!context) throw new Error("Could not read the PDF");
    context.fillStyle = "#fff";
    context.fillRect(0, 0, canvas.width, canvas.height);
    await page.render({ canvas, viewport }).promise;
    pages.push(await canvasJpeg(canvas, `page-${index}.jpg`));
  }

  if (pages.length === 0) throw new Error("The PDF has no pages");
  return pages;
}

/** Shrinks a doctor note before upload. PDFs become JPEG pages. */
export async function compressMedicalDocument(file: File): Promise<File[]> {
  if (file.type === "application/pdf" || file.name.toLowerCase().endsWith(".pdf")) {
    return pdfToJpegs(file);
  }
  return [await imageToJpeg(file, "doctor-note.jpg")];
}

export async function uploadMedicalDocument(memberId: number, file: File): Promise<number> {
  const pages = await compressMedicalDocument(file);
  const body = new FormData();
  pages.forEach((page) => body.append("pages[]", page));
  const response = await documentResponse(`/members/${memberId}/medical-document`, {
    method: "POST",
    headers: authHeaders(),
    body,
  });
  if (!response.ok) {
    throw new ApiError(response.status, "Medical document upload failed");
  }
  const payload = (await response.json()) as { data?: { medical_document_pages?: number } };
  return payload.data?.medical_document_pages ?? pages.length;
}

export async function deleteMedicalDocument(memberId: number): Promise<void> {
  const response = await documentResponse(`/members/${memberId}/medical-document`, {
    method: "DELETE",
    headers: authHeaders(),
  });
  if (!response.ok) {
    throw new ApiError(response.status, "Medical document delete failed");
  }
}

export async function loadMedicalDocumentUrl(
  memberId: number,
  page: number,
  revision = 0,
): Promise<string | null> {
  const response = await documentResponse(`/members/${memberId}/medical-document/${page}?v=${revision}`, {
    headers: authHeaders(),
  });
  if (!response.ok) return null;
  const blob = await response.blob();
  return blob.size > 0 ? URL.createObjectURL(blob) : null;
}
