<script setup lang="ts">
import { Head, useForm } from "@inertiajs/vue3";
import AuthLayout from "@/layouts/AuthLayout.vue";
import FormErrors from "@/components/FormErrors.vue";
const props = defineProps<{ email: string; token: string }>();
const form = useForm({
    email: props.email,
    token: props.token,
    password: "",
    password_confirmation: "",
});
</script>
<template>
    <Head title="Kata sandi baru" /><AuthLayout
        title="Buat kata sandi baru"
        description="Gunakan minimal 12 karakter dengan kombinasi huruf dan angka."
        ><form class="space-y-6" @submit.prevent="form.post('/reset-password')">
            <FormErrors :errors="form.errors" />
            <div class="auth-field">
                <label for="email" class="auth-label">Email</label
                ><input id="email" class="auth-input" v-model="form.email" type="email" readonly />
            </div>
            <div class="auth-field">
                <label for="password" class="auth-label">Kata sandi baru</label
                ><input
                    id="password" class="auth-input"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    required
                    minlength="12"
                />
            </div>
            <div class="auth-field">
                <label for="confirmation" class="auth-label">Ulangi kata sandi</label
                ><input
                    id="confirmation" class="auth-input"
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                />
            </div>
            <button
                :disabled="form.processing"
                class="auth-submit"
            >
                {{ form.processing ? "Menyimpan…" : "Simpan kata sandi" }}
            </button>
        </form></AuthLayout
    >
</template>
