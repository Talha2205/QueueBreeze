import { MessagingNotice } from '@/components/messaging-notice';
import { ComposeForm, type ComposePatient } from '@/components/notifications/compose-form';
import { HistoryTable, type HistoryFilters } from '@/components/notifications/history-table';
import { PageHeader } from '@/components/page-header';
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
            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <PageHeader title="Notifications" description="Send patients a message and check what was delivered to whom." />
                <MessagingNotice />
                <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]">
                    <div className="xl:sticky xl:top-6">
                        <ComposeForm patients={patients} />
                    </div>
                    <HistoryTable logs={logs} filters={filters} />
                </div>
            </div>
        </AppLayout>
    );
}
