export interface Person {
    id: number;
    name: string;
    email?: string;
    unit_id?: number;
    unit?: { name: string } | null;
    positions?: PositionSummary[];
}
export interface Snapshot {
    position?: string | null;
    name: string;
    unit?: string;
    email?: string;
}
export interface OfficeUser extends Omit<Person, "unit"> {
    uuid: string;
    unit: string | null;
    roles: string[];
    permissions: string[];
}
export interface Notice {
    id: string;
    data: { letter_uuid: string; title: string; kind: string };
    read_at: string | null;
    created_at: string;
}
export interface SharedProps {
    [key: string]: unknown;
    auth: { user: OfficeUser | null };
    notifications: Notice[];
    unreadNotifications: number;
    flash: { success?: string };
}
export interface Pagination<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}
export interface Attachment {
    uuid: string;
    original_name: string;
    mime: string;
    size: number;
    scan_status: string;
}
export interface Action {
    id: number;
    code: string;
    name: string;
}
export interface PositionSummary {
    id: number;
    name: string;
    unit_id: number;
    unit?: { name: string } | null;
}
export interface Position extends PositionSummary {
    assignments: { user_id: number }[];
}
export interface DispositionResponse {
    id: number;
    body: string;
    review_status: string | null;
    review_note: string | null;
    created_at: string;
    reviewed_at: string | null;
    attachments: Attachment[];
}
export interface Assignment {
    id: number;
    user_id: number;
    recipient_snapshot: Snapshot;
    actions: Action[];
    instruction: string | null;
    status: string;
    due_at: string | null;
    responses: DispositionResponse[];
}
export interface Disposition {
    id: number;
    uuid: string;
    created_by: number;
    creator_snapshot: Snapshot;
    instruction: string | null;
    issued_at: string;
    depth: number;
    recipients: Assignment[];
}
export interface Delivery {
    id: number;
    kind: string;
    actor_id: number;
    note: string | null;
    recipients: {
        user_id: number;
        role: string;
        recipient_snapshot: Snapshot;
        read_at: string | null;
    }[];
}
export interface Letter {
    uuid: string;
    subject: string;
    number: string | null;
    sender_snapshot: Snapshot;
    external_sender: string | null;
    status: string;
    priority: string;
    confidentiality: string;
    category: string;
    sent_at: string | null;
    created_at: string;
    excerpt: string;
    unread: boolean;
    starred: boolean;
    archived: boolean;
    attachments_count: number;
}
export interface LetterDetail extends Letter {
    origin_type: string;
    body: string | null;
    letter_date: string | null;
    mine: boolean;
    sender_id: number;
    idempotency_key: string;
    draft_recipients: {
        recipient_ids?: number[];
        cc_ids?: number[];
        position_ids?: number[];
    } | null;
    attachments: Attachment[];
    dispositions: Disposition[];
    deliveries: Delivery[];
    activities: {
        id: number;
        action: string;
        actor_snapshot: Snapshot;
        created_at: string;
    }[];
    registrations: { agenda_number: string; received_at: string }[];
    can: {
        edit: boolean;
        forward: boolean;
        reply: boolean;
        disposition: boolean;
    };
}
export const folderLabels: Record<string, string> = {
    inbox: "Surat masuk",
    sent: "Surat terkirim",
    drafts: "Draft",
    starred: "Penting",
    archive: "Arsip pribadi",
    dispositions: "Disposisi masuk",
    "dispositions-out": "Disposisi keluar",
    "in-progress": "Dalam proses",
    completed: "Disposisi selesai",
};
export const statusLabels: Record<string, string> = {
    pending: "Belum dibaca",
    read: "Sudah dibaca",
    in_progress: "Dalam proses",
    submitted: "Menunggu verifikasi",
    completed: "Selesai",
    revision: "Perlu perbaikan",
    cancelled: "Dibatalkan",
};
