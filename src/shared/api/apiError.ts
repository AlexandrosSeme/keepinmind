export class ApiError extends Error {
  readonly status: number;
  readonly errors: Record<string, string[]> | null;
  readonly code: string | null;

  constructor(
    status: number,
    message: string,
    errors: Record<string, string[]> | null = null,
    code: string | null = null,
  ) {
    super(message);
    this.status = status;
    this.errors = errors;
    this.code = code;
  }
}
