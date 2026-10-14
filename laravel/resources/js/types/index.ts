import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
    clinic: { id: number; name: string; slug: string; country: string } | null;
}

export interface Flash {
    success?: string | null;
    error?: string | null;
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

/** Whether SMS and WhatsApp messages actually leave the app (see HandleInertiaRequests). */
export interface MessagingStatus {
    mode: 'log' | 'live';
    twilio: boolean;
    sms_from: boolean;
    whatsapp_from: boolean;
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
export type NotificationStatus = 'QUEUED' | 'SENT' | 'FAILED';
export type NotificationType = 'JOINED' | 'APPROACHING' | 'CALLED' | 'MANUAL';

export interface NotificationLogRow {
    id: number;
    channel: NotificationChannel;
    type: NotificationType;
    status: NotificationStatus;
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
