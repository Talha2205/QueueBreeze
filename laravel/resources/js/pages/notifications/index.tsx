import { ComposeForm, type ComposePatient } from '@/components/notifications/compose-form';
import { HistoryTable, type HistoryFilters } from '@/components/notifications/history-table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type NotificationLogRow, type Paginated } from '@/types';
import { Head, usePoll } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Notifications', href: '/notifications' }];

interface Props {
    logs: Paginated<NotificationLogRow>;
    patients: ComposePatient[];
    filters: HistoryFilters;
}

export default function NotificationsIndex({ logs, patients, filters }: Props) {
    usePoll(10000, { only: ['logs', 'patients'] });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Notifications" />
            <div className="grid flex-1 items-start gap-4 p-4 xl:grid-cols-[minmax(0,380px)_minmax(0,1fr)]">
                <ComposeForm patients={patients} />
                <HistoryTable logs={logs} filters={filters} />
            </div>
        </AppLayout>
    );
}
