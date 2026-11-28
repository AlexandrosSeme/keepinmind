/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Laravel API, proxied by Vite. Example: /laravel/api/v1 */
  readonly VITE_LARAVEL_API_URL?: string;
}
