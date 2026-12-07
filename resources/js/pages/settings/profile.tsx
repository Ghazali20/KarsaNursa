import { Form, Head, usePage } from '@inertiajs/react';

import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
};

export default function Profile() {
    const { auth } = usePage<PageProps>().props;
    const role = (auth.user as { role?: string }).role;

    const roleLabel =
        role === 'employer'
            ? 'Pemilik UMKM'
            : role === 'worker'
              ? 'Pekerja'
              : 'Administrator';

    const initials = auth.user.name
        .split(' ')
        .map((part) => part[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();

    return (
        <>
            <Head title="Pengaturan Profil" />

            <h1 className="sr-only">Pengaturan Profil</h1>

            <div className="space-y-6 rounded-2xl bg-[#21477F] p-6 text-white shadow-md sm:p-8">
                {/* Kartu Identitas Ringkas */}
                <div className="flex items-center gap-4 rounded-xl border border-white/15 bg-white/10 p-4">
                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white text-base font-bold text-[#21477F] shadow-sm">
                        {initials}
                    </div>
                    <div className="min-w-0 flex-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="truncate text-sm font-semibold text-white">
                                {auth.user.name}
                            </p>
                            <span className="inline-flex items-center rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-medium text-white">
                                {roleLabel}
                            </span>
                        </div>
                        <p className="truncate text-xs text-white/80">
                            {auth.user.email}
                        </p>
                    </div>
                </div>

                <div className="space-y-1">
                    <h3 className="text-base font-semibold text-white">
                        Profil Saya
                    </h3>
                    <p className="text-sm text-white/80">
                        Perbarui nama lengkap dan alamat email yang terhubung
                        dengan akun KarsaNursa.
                    </p>
                </div>

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-5"
                >
                    {({ processing, recentlySuccessful, errors }) => (
                        <>
                            {/* NAMA PENGGUNA */}
                            <div className="grid gap-2">
                                <Label
                                    htmlFor="name"
                                    className="font-medium text-white"
                                >
                                    Nama Lengkap
                                </Label>

                                <Input
                                    id="name"
                                    className="mt-1 block h-10 w-full rounded-xl border-white/25 bg-white text-slate-900 placeholder:text-slate-400 focus:border-white focus:ring-white"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Masukkan nama lengkap"
                                />

                                <InputError
                                    className="mt-1 text-red-200"
                                    message={errors.name}
                                />
                            </div>

                            {/* ALAMAT EMAIL */}
                            <div className="grid gap-2">
                                <Label
                                    htmlFor="email"
                                    className="font-medium text-white"
                                >
                                    Alamat Email
                                </Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block h-10 w-full rounded-xl border-white/25 bg-white text-slate-900 placeholder:text-slate-400 focus:border-white focus:ring-white"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Masukkan alamat email"
                                />

                                <InputError
                                    className="mt-1 text-red-200"
                                    message={errors.email}
                                />
                            </div>

                            {/* TOMBOL SIMPAN */}
                            <div className="flex items-center gap-4 pt-2">
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    data-test="update-profile-button"
                                    className="rounded-xl bg-white px-5 font-semibold text-[#21477F] hover:bg-slate-100"
                                >
                                    {processing
                                        ? 'Menyimpan...'
                                        : 'Simpan Perubahan'}
                                </Button>

                                {recentlySuccessful && (
                                    <p className="text-sm font-medium text-emerald-300">
                                        ✓ Perubahan berhasil disimpan.
                                    </p>
                                )}
                            </div>
                        </>
                    )}
                </Form>

                <Separator className="my-6 bg-white/15" />

                {/* FITUR HAPUS AKUN TETAP DIPERTAHANKAN */}
                <DeleteUser />
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Pengaturan Profil',
            href: edit(),
        },
    ],
};
