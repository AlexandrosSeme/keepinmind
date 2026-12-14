import {
  api,
  ApiError,
  getOrNull,
  LARAVEL_API_URL,
  LARAVEL_TOKEN_KEY,
  laravelRequest,
  query,
} from "@/shared/api/httpClient";
import {
  hasPermission,
  isListedStaffRole,
  isStaffRole,
  manageableRoles,
} from "./permissions";
import {
  MIN_PASSWORD_LENGTH,
  StaffAuthError,
  type NewStaffUser,
  type StaffUser,
  type StaffUserUpdate,
} from "./types";

/**
 * Staff accounts in the `staff` collection of the local JSON API (db/db.json).
 * json-server has no auth, so passwords are stored in plain text and the role
 * rules below are enforced only here in the client. Fine for local use only.
 */

interface StaffRecord extends StaffUser {
  password: string;
}

const SESSION_KEY = "km.staff.session";
const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

interface LaravelUser {
  id: number;
  name: string;
  email: string;
  last_sign_in_at: string | null;
  created_at: string;
  role?: { slug?: string } | null;
}

/** Laravel slugs that this UI does not have are mapped onto the closest staff role. */
function toStaffUser(user: LaravelUser): StaffUser | null {
  const slug = user.role?.slug;
  const role =
    slug === "admin" || slug === "trainer"
      ? slug
      : slug === "manager"
        ? "owner"
        : slug === "receptionist"
          ? "accountant"
          : null;
  if (!role || !isStaffRole(role)) return null;
  return {
    id: user.id,
    email: user.email,
    fullName: user.name,
    role,
    createdAt: user.created_at,
    lastSignInAt: user.last_sign_in_at,
  };
}

const toUser = (r: StaffRecord): StaffUser => ({
  id: r.id,
  email: r.email,
  fullName: r.fullName,
  role: r.role,
  createdAt: r.createdAt,
  lastSignInAt: r.lastSignInAt,
});

const normalizeEmail = (email: string) => email.trim().toLowerCase();

/** Maps network/API failures to a friendly error code. */
async function call<T>(action: () => Promise<T>): Promise<T> {
  try {
    return await action();
  } catch (error) {
    if (error instanceof StaffAuthError) throw error;
    if (error instanceof ApiError && error.status === 404) {
      throw new StaffAuthError("not_found");
    }
    if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
      throw new StaffAuthError(error.status === 401 ? "not_signed_in" : "forbidden");
    }
    throw new StaffAuthError("api_unavailable");
  }
}

const findByEmail = (email: string) =>
  api.get<StaffRecord[]>(`/staff${query({ email: normalizeEmail(email) })}`);

function checkPassword(password: string) {
  if (password.length < MIN_PASSWORD_LENGTH) {
    throw new StaffAuthError("weak_password");
  }
}

/** Throws unless `actor` may manage users with `role`. */
function assertCanManage(actor: StaffUser, role: StaffUser["role"]) {
  if (
    !hasPermission(actor.role, "staff.manage") ||
    !manageableRoles(actor.role).includes(role)
  ) {
    throw new StaffAuthError("forbidden");
  }
}

// ==================== SESSION ====================

export async function getSessionUser(): Promise<StaffUser | null> {
  if (LARAVEL_API_URL) {
    if (!localStorage.getItem(LARAVEL_TOKEN_KEY)) return null;
    try {
      const body = await laravelRequest<{ data: LaravelUser }>("GET", "/auth/me");
      const user = toStaffUser(body.data);
      if (!user) localStorage.removeItem(LARAVEL_TOKEN_KEY);
      return user;
    } catch {
      localStorage.removeItem(LARAVEL_TOKEN_KEY);
      return null;
    }
  }

  const id = Number(localStorage.getItem(SESSION_KEY));
  if (!id) return null;
  const record = await getOrNull<StaffRecord>(`/staff/${id}`).catch(() => null);
  if (!record || !isStaffRole(record.role)) {
    localStorage.removeItem(SESSION_KEY);
    return null;
  }
  return toUser(record);
}

export const signIn = (email: string, password: string) =>
  call(async () => {
    if (LARAVEL_API_URL) {
      try {
        const body = await laravelRequest<{
          data: { token: string; user: LaravelUser };
        }>("POST", "/auth/login", {
          email: normalizeEmail(email),
          password,
          device_name: "keepinmind",
        });
        localStorage.setItem(LARAVEL_TOKEN_KEY, body.data.token);
        let user = toStaffUser(body.data.user);
        if (!user) {
          const me = await laravelRequest<{ data: LaravelUser }>("GET", "/auth/me");
          user = toStaffUser(me.data);
        }
        if (!user) {
          localStorage.removeItem(LARAVEL_TOKEN_KEY);
          throw new StaffAuthError("forbidden");
        }
        return user;
      } catch (error) {
        if (error instanceof StaffAuthError) throw error;
        if (error instanceof ApiError && (error.status === 401 || error.status === 422)) {
          throw new StaffAuthError("invalid_credentials");
        }
        throw error;
      }
    }

    const [record] = await findByEmail(email);
    if (!record || record.password !== password || !isStaffRole(record.role)) {
      throw new StaffAuthError("invalid_credentials");
    }
    const updated = await api.patch<StaffRecord>(`/staff/${record.id}`, {
      lastSignInAt: new Date().toISOString(),
    });
    localStorage.setItem(SESSION_KEY, String(record.id));
    return toUser(updated);
  });

export function signOut() {
  const token = localStorage.getItem(LARAVEL_TOKEN_KEY);
  localStorage.removeItem(SESSION_KEY);
  localStorage.removeItem(LARAVEL_TOKEN_KEY);
  if (token && LARAVEL_API_URL) {
    void fetch(`${LARAVEL_API_URL}/auth/logout`, {
      method: "POST",
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
      },
    }).catch(() => undefined);
  }
}

export const changeOwnPassword = (
  actor: StaffUser,
  currentPassword: string,
  newPassword: string,
) =>
  call(async () => {
    const record = await api.get<StaffRecord>(`/staff/${actor.id}`);
    if (record.password !== currentPassword) {
      throw new StaffAuthError("wrong_password");
    }
    checkPassword(newPassword);
    await api.patch(`/staff/${actor.id}`, { password: newPassword });
  });

// ==================== USER MANAGEMENT ====================

export const listStaff = (actor: StaffUser) =>
  call(async () => {
    if (!hasPermission(actor.role, "staff.manage")) {
      throw new StaffAuthError("forbidden");
    }
    const records = await api.get<StaffRecord[]>("/staff");
    return records
      .filter((r) => isListedStaffRole(r.role))
      .map(toUser)
      .sort((a, b) => a.email.localeCompare(b.email));
  });

export const createStaff = (actor: StaffUser, input: NewStaffUser) =>
  call(async () => {
    assertCanManage(actor, input.role);
    const email = normalizeEmail(input.email);
    if (!EMAIL_RE.test(email)) throw new StaffAuthError("invalid_email");
    checkPassword(input.password);
    // GET /users ignores ?email= and returns every staff account. Match the
    // address itself; an existing admin must not block a new email.
    const taken = (await findByEmail(email)).some(
      (record) => normalizeEmail(record.email) === email,
    );
    if (taken) throw new StaffAuthError("already_exists");
    try {
      const created = await api.post<StaffRecord>("/staff", {
        email,
        password: input.password,
        fullName: input.fullName.trim() || null,
        role: input.role,
        createdAt: new Date().toISOString(),
        lastSignInAt: null,
      });
      return toUser(created);
    } catch (error) {
      if (error instanceof ApiError && error.status === 422) {
        const text = error.message.toLowerCase();
        if (text.includes("email")) throw new StaffAuthError("already_exists");
        if (text.includes("password")) throw new StaffAuthError("weak_password");
      }
      throw error;
    }
  });

export const updateStaff = (actor: StaffUser, update: StaffUserUpdate) =>
  call(async () => {
    const target = await api.get<StaffRecord>(`/staff/${update.id}`);
    const isSelf = actor.id === update.id;
    if (isSelf) {
      if (update.role !== target.role) {
        throw new StaffAuthError("cannot_change_own_role");
      }
    } else {
      assertCanManage(actor, target.role);
      assertCanManage(actor, update.role);
    }

    const changes: Partial<StaffRecord> = {
      fullName: update.fullName.trim() || null,
      role: update.role,
    };
    if (update.password) {
      // Own password changes go through changeOwnPassword (needs the current one).
      if (isSelf) throw new StaffAuthError("forbidden");
      checkPassword(update.password);
      changes.password = update.password;
    }
    return toUser(
      await api.patch<StaffRecord>(`/staff/${update.id}`, changes),
    );
  });

export const deleteStaff = (actor: StaffUser, id: number) =>
  call(async () => {
    if (actor.id === id) throw new StaffAuthError("cannot_delete_self");
    const target = await api.get<StaffRecord>(`/staff/${id}`);
    assertCanManage(actor, target.role);
    await api.delete(`/staff/${id}`);
  });
