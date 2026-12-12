import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import { CountrySelect } from '@/components/country-select';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';

type RegisterForm = {
    clinic_name: string;
    country: string;
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
};

/** The visitor's country from their browser language (en-GB → GB), as a starting guess. */
function guessCountry(): string {
    const region = typeof navigator === 'undefined' ? undefined : navigator.language.split('-')[1];
    return region && /^[A-Z]{2}$/.test(region) ? region : 'PK';
}

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm<RegisterForm>({
        clinic_name: '',
        country: guessCountry(),
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout title="Register your clinic" description="Create your clinic and the admin account you’ll use to run it." wide>
            <Head title="Register" />
            <form className="flex flex-col gap-8" onSubmit={submit}>
                <fieldset className="grid gap-5 sm:grid-cols-2">
                    <legend className="font-display mb-4 text-sm font-semibold">Your clinic</legend>
                    <div className="grid gap-2">
                        <Label htmlFor="clinic_name">Clinic name</Label>
                        <Input
                            id="clinic_name"
                            type="text"
                            required
                            autoFocus
                            autoComplete="organization"
                            value={data.clinic_name}
                            onChange={(e) => setData('clinic_name', e.target.value)}
                            disabled={processing}
                            placeholder="City Care Clinic"
                        />
                        <InputError message={errors.clinic_name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="country">Country</Label>
                        <CountrySelect id="country" value={data.country} onChange={(country) => setData('country', country)} disabled={processing} />
                        <InputError message={errors.country} />
                    </div>
                    <p className="text-muted-foreground -mt-2 text-xs sm:col-span-2">
                        Patient numbers typed without a country code are read as numbers from this country.
                    </p>
                </fieldset>

                <fieldset className="grid gap-5 sm:grid-cols-2">
                    <legend className="font-display mb-4 text-sm font-semibold">Your admin login</legend>
                    <div className="grid gap-2">
                        <Label htmlFor="name">Your name</Label>
                        <Input
                            id="name"
                            type="text"
                            required
                            autoComplete="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            disabled={processing}
                            placeholder="Full name"
                        />
                        <InputError message={errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            required
                            autoComplete="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            disabled={processing}
                            placeholder="you@clinic.com"
                        />
                        <InputError message={errors.email} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="password">Password</Label>
                        <Input
                            id="password"
                            type="password"
                            required
                            autoComplete="new-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            disabled={processing}
                            placeholder="At least 8 characters"
                        />
                        <InputError message={errors.password} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">Confirm password</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            required
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            disabled={processing}
                            placeholder="Type it again"
                        />
                        <InputError message={errors.password_confirmation} />
                    </div>
                </fieldset>

                <div className="flex flex-wrap items-center justify-between gap-4">
                    <p className="text-muted-foreground text-sm">
                        Already registered?{' '}
                        <TextLink href={route('login')} className="text-primary font-semibold">
                            Log in
                        </TextLink>
                    </p>
                    <Button type="submit" size="lg" disabled={processing}>
                        {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                        Create clinic account
                    </Button>
                </div>
            </form>
        </AuthLayout>
    );
}
