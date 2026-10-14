import { useAppearance } from '@/hooks/use-appearance';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

function Toaster(props: ToasterProps) {
    const { appearance } = useAppearance();

    return <Sonner theme={appearance} className="toaster group" richColors closeButton {...props} />;
}

export { Toaster };
