type UmamiClient = {
  identify: (id: string, data?: Record<string, string>) => void;
};

const LIVE_HOSTS = new Set(["colosseum.melos.gr", "melos.gr", "www.melos.gr"]);

function umami(): UmamiClient | undefined {
  return (window as Window & { umami?: UmamiClient }).umami;
}

function onLiveSite(): boolean {
  return LIVE_HOSTS.has(window.location.hostname);
}

/** Waits for the deferred Umami script, then tags the visit with a person. */
function identify(id: string, data: Record<string, string>): void {
  if (!onLiveSite()) return;

  const send = () => {
    umami()?.identify(id, data);
  };

  if (umami()) {
    send();
    return;
  }

  let tries = 0;
  const timer = window.setInterval(() => {
    tries += 1;
    if (umami()) {
      window.clearInterval(timer);
      send();
      return;
    }
    if (tries >= 40) window.clearInterval(timer);
  }, 250);
}

export function identifyStaff(user: {
  id: number;
  fullName: string | null;
  email: string;
  role: string;
}): void {
  identify(`staff:${user.id}`, {
    name: user.fullName?.trim() || user.email,
    role: user.role,
    kind: "staff",
  });
}

export function identifyMember(member: { id: number; name: string }): void {
  identify(`member:${member.id}`, {
    name: member.name.trim() || `member:${member.id}`,
    role: "member",
    kind: "member",
  });
}
