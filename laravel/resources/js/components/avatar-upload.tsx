import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';
import { type User } from '@/types';
import { router } from '@inertiajs/react';
import { Camera, LoaderCircle } from 'lucide-react';
import { type ChangeEvent, useRef, useState } from 'react';

const UPLOAD_SIZE = 512;

/** Crops the middle square and shrinks it, so a full-size phone photo stays far below the server's upload limit. */
async function toSquareJpeg(file: File): Promise<File> {
    const bitmap = await createImageBitmap(file);
    const side = Math.min(bitmap.width, bitmap.height);
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = UPLOAD_SIZE;

    const context = canvas.getContext('2d');
    if (!context) throw new Error('Canvas is not available');
    context.fillStyle = '#fff';
    context.fillRect(0, 0, UPLOAD_SIZE, UPLOAD_SIZE);
    context.imageSmoothingQuality = 'high';
    context.drawImage(bitmap, (bitmap.width - side) / 2, (bitmap.height - side) / 2, side, side, 0, 0, UPLOAD_SIZE, UPLOAD_SIZE);
    bitmap.close();

    const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
    if (!blob) throw new Error('The picture could not be converted');

    return new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
}

/** Profile picture with change and remove buttons. Both save straight away, separately from the form below it. */
export default function AvatarUpload({ user }: { user: User }) {
    const getInitials = useInitials();
    const input = useRef<HTMLInputElement>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string>();

    const options = {
        preserveScroll: true,
        // Keeps unsaved edits to the name and email.
        preserveState: true,
        onError: (errors: Record<string, string>) => setError(errors.avatar ?? 'The picture could not be saved. Try again.'),
        onFinish: () => setBusy(false),
    };

    const upload = async (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];
        event.target.value = ''; // so the same file can be picked again
        if (!file) return;

        setError(undefined);
        setBusy(true);

        let avatar: File;
        try {
            avatar = await toSquareJpeg(file);
        } catch {
            setError('This picture could not be read. Choose a JPG, PNG or WebP picture.');
            setBusy(false);
            return;
        }

        router.post(route('profile.avatar.update'), { avatar }, options);
    };

    const remove = () => {
        setError(undefined);
        setBusy(true);
        router.delete(route('profile.avatar.destroy'), options);
    };

    return (
        <div className="grid gap-2">
            <div className="flex items-center gap-4">
                <Avatar className="size-20">
                    <AvatarImage src={user.avatar ?? undefined} alt="Your profile picture" />
                    <AvatarFallback className="bg-token text-token-foreground text-2xl font-semibold">{getInitials(user.name)}</AvatarFallback>
                </Avatar>

                <div className="space-y-2">
                    <div className="flex flex-wrap gap-2">
                        <Button type="button" variant="outline" size="sm" disabled={busy} onClick={() => input.current?.click()}>
                            {busy ? <LoaderCircle className="animate-spin" /> : <Camera />}
                            {user.avatar ? 'Change picture' : 'Add picture'}
                        </Button>
                        {user.avatar && (
                            <Button type="button" variant="ghost" size="sm" disabled={busy} onClick={remove}>
                                Remove
                            </Button>
                        )}
                    </div>
                    <p className="text-muted-foreground text-xs">JPG, PNG or WebP. Saved as soon as you choose it.</p>
                </div>

                <input
                    ref={input}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    className="hidden"
                    aria-label="Profile picture"
                    onChange={upload}
                />
            </div>

            <InputError message={error} />
        </div>
    );
}
