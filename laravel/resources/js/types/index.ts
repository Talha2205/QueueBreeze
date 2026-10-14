import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
    clinic: { id: number; name: string; slug: string; country: string } | null;
}

export interface Flash {
    success?: string | null;
    error?: string | null;
    /** A wa.me / whatsapp:// link for a message staff just wrote, ready to open. */
    whatsapp?: string | null;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: Flash;
    firebase: FirebaseWebConfig | null;
    messaging: MessagingStatus | null;
    [key: string]: unknown;
}

/** Whether SMS messages actually leave the app (see HandleInertiaRequests). WhatsApp is always sent by staff. */
export interface MessagingStatus {
    sms_driver: 'log' | 'android';
    sms_url: boolean;
    push_mode: 'log' | 'live';
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    role: 'admin' | 'receptionist';
    is_active: boolean;
    clinic_id: number;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

export type NotificationChannel = 'SMS' | 'WHATSAPP' | 'PUSH';
export type NotificationStatus = 'QUEUED' | 'SENT' | 'FAILED' | 'PENDING_MANUAL' | 'SENT_MANUAL' | 'DISMISSED';
export type NotificationType = 'JOINED' | 'APPROACHING' | 'CALLED' | 'SKIPPED' | 'RECALLED' | 'CANCELLED' | 'MANUAL';

export const NOTIFICATION_TYPE_LABELS: Record<NotificationType, string> = {
    JOINED: 'Joined',
    APPROACHING: 'Turn approaching',
    CALLED: 'Called in',
    SKIPPED: 'Skipped',
    RECALLED: 'Back in queue',
    CANCELLED: 'Cancelled',
    MANUAL: 'Manual',
};

/** A WhatsApp message waiting for the receptionist to send it from the clinic's own WhatsApp. */
export interface WhatsAppQueueRow {
    id: number;
    type: NotificationType;
    type_label: string;
    token_number: string | null;
    patient_name: string | null;
    recipient: string;
    body: string;
    url: string;
    created_at: string;
}

export type SmsGatewayStatus = 'log' | 'online' | 'offline';

export interface NotificationLogRow {
    id: number;
    channel: NotificationChannel;
    type: NotificationType;
    status: NotificationStatus;
    attempts: number;
    recipient: string;
    body: string;
    provider_response: string | null;
    logged_only: boolean;
    token_number: string | null;
    patient_name: string | null;
    sent_by: string | null;
    created_at: string;
}

export type QueueStatus = 'WAITING' | 'CALLED' | 'IN_PROGRESS' | 'COMPLETED' | 'SKIPPED' | 'CANCELLED';

export interface FirebaseWebConfig {
    apiKey: string;
    authDomain?: string;
    projectId: string;
    messagingSenderId: string;
    appId: string;
    vapidKey: string;
}
