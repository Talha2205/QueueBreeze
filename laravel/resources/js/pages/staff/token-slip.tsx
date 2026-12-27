import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { localizeWait } from '@/lib/locale';
import { tr } from '@/lib/tr';
import { Head, Link } from '@inertiajs/react';
import { ExternalLink, Printer } from 'lucide-react';

interface Props {
    entry: {
        id: number;
        public_id: string;
        token_number: string;
        patient_name: string;
        doctor_id: number;
        doctor_name: string;
        clinic_name: string;
        joined_at: string;
        tracking_url: string;
    };
    status: { position: number | null; ahead: number; waitText: string };
}

export default function TokenSlip({ entry, status }: Props) {
    return (
        <AppLayout
            breadcrumbs={[
                { title: entry.doctor_name, href: `/doctors/${entry.doctor_id}/queue` },
                { title: `Slip ${entry.token_number}`, href: '#' },
            ]}
        >
            <Head title={tr('Token slip {0}', entry.token_number)} />
            <div className="flex flex-col items-center gap-6 p-4">
                <div id="token-slip" className="w-72 rounded-lg border-2 border-dashed bg-white p-5 text-center text-black">
                    <p className="font-semibold">{entry.clinic_name}</p>
                    <p className="text-sm">{entry.doctor_name}</p>
                    <p className="my-2 font-mono text-5xl font-bold">{entry.token_number}</p>
                    <p>{entry.patient_name}</p>
                    {status.position !== null && <p className="text-sm">{tr('{0} ahead · est. {1}', status.ahead, localizeWait(status.waitText))}</p>}
                    <img className="mx-auto my-2 size-32" src={`/q/${entry.public_id}/qr.png`} alt="" />
                    <p className="text-[10px] break-all">{tr('Track live: {0}', entry.tracking_url)}</p>
                    <p dir="ltr" className="text-xs">
                        {entry.joined_at}
                    </p>
                </div>
                <div className="flex flex-wrap justify-center gap-2 print:hidden">
                    <Button onClick={() => window.print()}>
                        <Printer className="size-4" /> {tr('Print slip')}
                    </Button>
                    <Button variant="outline" asChild>
                        <a href={entry.tracking_url} target="_blank" rel="noreferrer">
                            <ExternalLink className="size-4" /> {tr('Open patient page')}
                        </a>
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={`/doctors/${entry.doctor_id}/queue`}>{tr('Back to queue')}</Link>
                    </Button>
                </div>
            </div>
        </AppLayout>
    );
}
