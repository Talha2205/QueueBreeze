import AuthLayoutTemplate from '@/layouts/auth/auth-split-layout';

export default function AuthLayout({
    children,
    title,
    description,
    wide,
}: {
    children: React.ReactNode;
    title: string;
    description: string;
    wide?: boolean;
}) {
    return (
        <AuthLayoutTemplate title={title} description={description} wide={wide}>
            {children}
        </AuthLayoutTemplate>
    );
}
