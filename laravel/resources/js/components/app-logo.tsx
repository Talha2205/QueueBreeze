import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import AppLogoIcon from './app-logo-icon';

export default function AppLogo() {
    const { auth } = usePage<SharedData>().props;

    return (
        <>
            <div className="bg-sidebar-primary text-sidebar-primary-foreground flex aspect-square size-9 items-center justify-center rounded-lg">
                <AppLogoIcon className="size-6 fill-current" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="font-display truncate text-base leading-none font-bold text-white">QueueBreeze</span>
                {auth.clinic && <span className="text-sidebar-foreground/70 mt-1 truncate text-xs">{auth.clinic.name}</span>}
            </div>
        </>
    );
}
