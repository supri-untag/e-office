export const date = (value?: string | null, time = false): string =>
    value
        ? new Intl.DateTimeFormat("id-ID", {
              day: "numeric",
              month: "short",
              year: "numeric",
              ...(time ? { hour: "2-digit", minute: "2-digit" } : {}),
              timeZone: "Asia/Jakarta",
          }).format(new Date(value)) + (time ? " WIB" : "")
        : "—";
export const shortDate = (value: string): string =>
    new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        timeZone: "Asia/Jakarta",
    }).format(new Date(value));
export const initials = (name: string): string =>
    name
        .split(" ")
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join("")
        .toUpperCase();
export const fileSize = (size: number): string =>
    size < 1048576
        ? `${Math.max(1, Math.round(size / 1024))} KB`
        : `${(size / 1048576).toFixed(1)} MB`;
export const newKey = (): string => crypto.randomUUID();
export const overdue = (assignment: {
    due_at: string | null;
    status: string;
}): boolean =>
    !!assignment.due_at &&
    new Date(assignment.due_at) < new Date() &&
    !["completed", "cancelled"].includes(assignment.status);
