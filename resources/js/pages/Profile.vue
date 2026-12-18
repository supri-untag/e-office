<script setup lang="ts">
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { UserRound, LockKeyhole } from "@lucide/vue";
import AppLayout from "@/layouts/AppLayout.vue";
import FormErrors from "@/components/FormErrors.vue";
import { Button } from "@/components/ui/button";
import type { SharedProps } from "@/types";
import { initials } from "@/lib/format";
const user = usePage<SharedProps>().props.auth.user!;
const form = useForm({
    name: user.name,
    current_password: "",
    password: "",
    password_confirmation: "",
});
function save() {
    form.post("/profile", {
        preserveScroll: true,
        onSuccess: () =>
            form.reset("current_password", "password", "password_confirmation"),
    });
}
</script>
<template>
    <Head title="Profil saya" /><AppLayout title="Profil saya"
        ><div class="flex-1 overflow-y-auto p-5 md:p-8">
            <div class="max-w-2xl">
                <p class="section-label mb-2">Pengaturan akun</p>
                <h1 class="page-heading">Profil saya</h1>
                <p class="mt-2 mb-7 text-xs text-muted-foreground">
                    Kelola identitas dan keamanan akun Anda.
                </p>
                <form class="space-y-5" @submit.prevent="save">
                    <FormErrors :errors="form.errors" />
                    <section class="surface p-6">
                        <div class="mb-6 flex items-center gap-4">
                            <span
                                class="flex size-12 items-center justify-center rounded-full bg-accent text-lg font-semibold text-primary"
                                >{{ initials(user.name) }}</span
                            >
                            <div>
                                <p class="text-sm font-semibold">
                                    {{ user.name }}
                                </p>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{ user.roles.join(", ") }} ·
                                    {{ user.unit || "Tanpa unit" }}
                                </p>
                            </div>
                        </div>
                        <div class="field">
                            <label for="profile-name">Nama lengkap</label
                            ><input
                                id="profile-name"
                                v-model="form.name"
                                required
                                maxlength="255"
                            />
                        </div>
                        <div class="field mt-5">
                            <label for="profile-email">Alamat email</label
                            ><input
                                id="profile-email"
                                :value="user.email"
                                type="email"
                                disabled
                            />
                            <p class="text-[10px] text-muted-foreground">
                                Hubungi administrator untuk mengubah email,
                                unit, atau peran.
                            </p>
                        </div>
                    </section>
                    <section class="surface space-y-5 p-6">
                        <div class="flex items-center gap-2">
                            <LockKeyhole class="size-4 text-primary" />
                            <h2 class="text-sm font-semibold">
                                Ganti kata sandi
                            </h2>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Kosongkan bagian ini jika hanya mengubah nama.
                        </p>
                        <div class="field">
                            <label for="current-password"
                                >Kata sandi saat ini</label
                            ><input
                                id="current-password"
                                v-model="form.current_password"
                                type="password"
                                autocomplete="current-password"
                            />
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="field">
                                <label for="new-password">Kata sandi baru</label
                                ><input
                                    id="new-password"
                                    v-model="form.password"
                                    type="password"
                                    minlength="12"
                                    autocomplete="new-password"
                                />
                            </div>
                            <div class="field">
                                <label for="repeat-password"
                                    >Ulangi kata sandi baru</label
                                ><input
                                    id="repeat-password"
                                    v-model="form.password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                />
                            </div>
                        </div>
                        <p class="text-[10px] text-muted-foreground">
                            Minimal 12 karakter dengan huruf dan angka. Sesi
                            lain akan dicabut.
                        </p>
                    </section>
                    <div class="flex justify-end">
                        <Button :disabled="form.processing">{{
                            form.processing ? "Menyimpan…" : "Simpan profil"
                        }}</Button>
                    </div>
                </form>
            </div>
        </div></AppLayout
    >
</template>
