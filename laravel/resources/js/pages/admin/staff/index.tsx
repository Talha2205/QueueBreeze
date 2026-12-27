import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { tr } from '@/lib/tr';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';

export interface StaffMember {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'receptionist';
    is_active: boolean;
}

export default function StaffIndex({ members }: { members: StaffMember[] }) {
    const { auth } = usePage<SharedData>().props;

    return (
        <AppLayout breadcrumbs={[{ title: 'Staff', href: '/admin/staff' }]}>
            <Head title={tr('Staff')} />
            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-semibold tracking-tight">{tr('Staff')}</h1>
                    <Button asChild>
                        <Link href="/admin/staff/create">
                            <Plus className="size-4" /> {tr('Add staff member')}
                        </Link>
                    </Button>
                </div>
                <Card className="py-2">
                    <CardContent className="px-2">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{tr('Name')}</TableHead>
                                    <TableHead>{tr('Login email')}</TableHead>
                                    <TableHead>{tr('Role')}</TableHead>
                                    <TableHead>{tr('Status')}</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {members.map((member) => (
                                    <TableRow key={member.id} className={member.is_active ? undefined : 'opacity-60'}>
                                        <TableCell className="font-medium">
                                            {member.name}
                                            {member.id === auth.user.id && (
                                                <span className="text-muted-foreground ms-1.5 text-xs">{tr('(you)')}</span>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">{member.email}</TableCell>
                                        <TableCell>
                                            <Badge variant={member.role === 'admin' ? 'default' : 'secondary'}>
                                                {member.role === 'admin' ? tr('Admin') : tr('Receptionist')}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>{member.is_active ? tr('Active') : tr('Deactivated')}</TableCell>
                                        <TableCell className="text-end">
                                            <Button variant="ghost" size="sm" asChild>
                                                <Link href={`/admin/staff/${member.id}/edit`}>{tr('Edit')}</Link>
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
