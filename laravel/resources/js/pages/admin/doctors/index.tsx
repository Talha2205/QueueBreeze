import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

export interface AdminDoctor {
    id: number;
    name: string;
    specialty: string | null;
    token_prefix: string;
    avg_consultation_minutes: number;
    is_available_today: boolean;
    is_active: boolean;
}

export default function DoctorsIndex({ doctors }: { doctors: AdminDoctor[] }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Doctors', href: '/admin/doctors' }]}>
            <Head title="Doctors" />
            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-semibold tracking-tight">Doctors</h1>
                    <Button asChild>
                        <Link href="/admin/doctors/create">
                            <Plus className="size-4" /> Add doctor
                        </Link>
                    </Button>
                </div>
                <Card className="py-2">
                    <CardContent className="px-2">
                        {doctors.length === 0 ? (
                            <p className="text-muted-foreground py-10 text-center text-sm">
                                No doctors yet. Add your first doctor to start taking tokens.
                            </p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Name</TableHead>
                                        <TableHead>Specialty</TableHead>
                                        <TableHead>Prefix</TableHead>
                                        <TableHead>Avg. visit</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {doctors.map((doctor) => (
                                        <TableRow key={doctor.id} className={doctor.is_active ? undefined : 'opacity-60'}>
                                            <TableCell className="font-medium">{doctor.name}</TableCell>
                                            <TableCell className="text-muted-foreground">{doctor.specialty ?? '—'}</TableCell>
                                            <TableCell className="font-mono font-bold">{doctor.token_prefix}</TableCell>
                                            <TableCell className="tabular-nums">{doctor.avg_consultation_minutes} min</TableCell>
                                            <TableCell className="space-x-1">
                                                {!doctor.is_active ? (
                                                    <Badge variant="outline">Inactive</Badge>
                                                ) : doctor.is_available_today ? (
                                                    <Badge
                                                        variant="outline"
                                                        className="border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300"
                                                    >
                                                        Taking tokens
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="outline">Paused today</Badge>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Button variant="ghost" size="sm" asChild>
                                                    <Link href={`/admin/doctors/${doctor.id}/edit`}>Edit</Link>
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
