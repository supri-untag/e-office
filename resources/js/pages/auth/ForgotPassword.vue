<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import AuthLayout from "@/layouts/AuthLayout.vue";
import FormErrors from "@/components/FormErrors.vue";
defineProps<{ status?: string }>();
const form = useForm({ email: "" });
</script>
<template>
    <Head title="Lupa kata sandi" /><AuthLayout
        title="Atur ulang kata sandi"
        description="Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru."
        ><p
            v-if="status"
            role="status"
            class="mb-5 rounded-md border p-3 text-xs"
        >
            {{ status }}
        </p>
        <form class="space-y-6" @submit.prevent="form.post('/forgot-password')">
            <FormErrors :errors="form.errors" />
            <div class="auth-field">
                <label for="email" class="auth-label">Alamat email</label
                ><input
                    id="email" class="auth-input"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    required
                />
            </div>
            <button
                :disabled="form.processing"
                class="auth-submit"
            >
                {{
                    form.processing ? "Mengirim…" : "Kirim tautan pemulihan"
                }}</button
            ><Link
                href="/login"
                class="auth-link block text-center"
                >Kembali ke halaman masuk</Link
            >
        </form></AuthLayout
    >
</template>
