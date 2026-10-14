import { SVGAttributes } from 'react';

/** Three queued figures moving forward: the QueueBreeze mark. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <circle cx="7" cy="9" r="3" opacity="0.45" />
            <rect x="4" y="13" width="6" height="12" rx="3" opacity="0.45" />
            <circle cx="16" cy="9" r="3" opacity="0.7" />
            <rect x="13" y="13" width="6" height="12" rx="3" opacity="0.7" />
            <circle cx="25" cy="9" r="3" />
            <rect x="22" y="13" width="6" height="12" rx="3" />
        </svg>
    );
}
