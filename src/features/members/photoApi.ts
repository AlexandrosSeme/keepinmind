import { ApiError } from "@/shared/api/apiError";
import { LARAVEL_API_URL, LARAVEL_TOKEN_KEY } from "@/shared/api/httpClient";

function authHeaders(): Headers {
  const headers = new Headers({ Accept: "application/json" });
  const token = localStorage.getItem(LARAVEL_TOKEN_KEY);
  if (token) headers.set("Authorization", `Bearer ${token}`);
  return headers;
}

async function photoResponse(memberId: number, init: RequestInit): Promise<Response> {
  if (!LARAVEL_API_URL) {
    throw new ApiError(0, "VITE_LARAVEL_API_URL is not set in .env");
  }
  const response = await fetch(`${LARAVEL_API_URL}/members/${memberId}/photo`, init);
  if (!response.ok && response.status !== 404) {
    const payload = (await response.json().catch(() => null)) as { message?: string } | null;
    throw new ApiError(
      response.status,
      payload?.message ?? `Photo request failed (${response.status})`,
    );
  }
  return response;
}

/** Shrinks a photo in the browser before upload. The server shrinks it again. */
async function compressImage(file: File): Promise<File> {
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

  const maxSide = 480;
  const scale = Math.min(1, maxSide / Math.max(image.width, image.height, 1));
  const canvas = document.createElement("canvas");
  canvas.width = Math.max(1, Math.round(image.width * scale));
  canvas.height = Math.max(1, Math.round(image.height * scale));
  const context = canvas.getContext("2d");
  if (!context) throw new Error("Could not compress the photo");
  context.drawImage(image, 0, 0, canvas.width, canvas.height);

  const blob = await new Promise<Blob | null>((resolve) =>
    canvas.toBlob(resolve, "image/jpeg", 0.7),
  );
  if (!blob) throw new Error("Could not compress the photo");
  return new File([blob], "photo.jpg", { type: "image/jpeg" });
}

/** Stores the file on the member. Returns true when the server accepted it. */
export async function uploadMemberPhoto(memberId: number, file: File): Promise<boolean> {
  const payload = await compressImage(file);
  const body = new FormData();
  body.append("photo", payload);
  const response = await photoResponse(memberId, {
    method: "POST",
    headers: authHeaders(),
    body,
  });
  dropMemberPhoto(memberId);
  return response.ok;
}

/** Removes the stored photo. */
export async function deleteMemberPhoto(memberId: number): Promise<boolean> {
  const response = await photoResponse(memberId, {
    method: "DELETE",
    headers: authHeaders(),
  });
  dropMemberPhoto(memberId);
  return response.ok;
}

const photoUrls = new Map<number, Promise<string | null>>();
const photoListeners = new Map<number, Set<() => void>>();

/** Downloads the private photo with the login token and caches a blob URL. */
export function loadMemberPhotoUrl(memberId: number): Promise<string | null> {
  const cached = photoUrls.get(memberId);
  if (cached) return cached;

  const pending = photoResponse(memberId, { headers: authHeaders() })
    .then(async (response) => {
      if (!response.ok) return null;
      const blob = await response.blob();
      return blob.size > 0 ? URL.createObjectURL(blob) : null;
    })
    .catch(() => null)
    .then((url) => {
      if (!url) photoUrls.delete(memberId);
      return url;
    });

  photoUrls.set(memberId, pending);
  return pending;
}

export function subscribeMemberPhoto(memberId: number, listener: () => void): () => void {
  const set = photoListeners.get(memberId) ?? new Set();
  set.add(listener);
  photoListeners.set(memberId, set);
  return () => set.delete(listener);
}

/** Drops the cached blob so the next view fetches the new file. */
export function dropMemberPhoto(memberId: number): void {
  const pending = photoUrls.get(memberId);
  photoUrls.delete(memberId);
  pending?.then((url) => {
    if (url) URL.revokeObjectURL(url);
  });
  photoListeners.get(memberId)?.forEach((listener) => listener());
}
