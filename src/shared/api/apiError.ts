export class ApiError extends Error {
  readonly status: number;
  readonly errors: Record<string, string[]> | null;

  constructor(
    status: number,
    message: string,
    errors: Record<string, string[]> | null = null,
  ) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}
