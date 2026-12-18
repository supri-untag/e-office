<script setup lang="ts">
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ArrowRight, Eye, EyeOff, LoaderCircle } from "@lucide/vue";
import AuthLayout from "@/layouts/AuthLayout.vue";
import FormErrors from "@/components/FormErrors.vue";

const form = useForm({ email: "", password: "", remember: false });
const showPassword = ref(false);
function submit() {
    form.post("/login", { onFinish: () => form.reset("password") });
}
</script>

<template>
    <Head title="Masuk" />
    <AuthLayout title="Selamat datang!" description="Masuk untuk mengelola surat dan disposisi Anda.">
        <form class="space-y-6" @submit.prevent="submit">
            <FormErrors :errors="form.errors" />
            <div class="auth-field">
                <label for="email" class="auth-label">Alamat email</label>
                <input id="email" v-model="form.email" type="email" autocomplete="username" required autofocus placeholder="nama@untagsmg.ac.id" class="auth-input" :aria-invalid="!!form.errors.email" />
            </div>
            <div class="auth-field">
                <label for="password" class="auth-label">Kata sandi</label>
                <div class="relative">
                    <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required placeholder="Masukkan kata sandi" class="auth-input auth-input-password" :aria-invalid="!!form.errors.password" />
                    <button type="button" class="absolute top-1/2 right-3 flex size-8 -translate-y-1/2 items-center justify-center rounded-full text-[#75819a] hover:bg-[#f0f4ff] hover:text-[#4f6bed]" :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" :aria-pressed="showPassword" @click="showPassword = !showPassword">
                        <component :is="showPassword ? EyeOff : Eye" class="size-[17px] stroke-[1.5]" />
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pb-1">
                <label class="flex cursor-pointer items-center gap-2.5 text-xs font-normal text-[#65718a]"><input v-model="form.remember" type="checkbox" />Ingat saya</label>
                <Link href="/forgot-password" class="auth-link">Lupa kata sandi?</Link>
            </div>
            <button type="submit" :disabled="form.processing" class="auth-submit">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                <span>{{ form.processing ? "Memeriksa akun…" : "Masuk ke SIPADU" }}</span>
                <ArrowRight v-if="!form.processing" class="size-4 stroke-[1.5]" />
            </button>
        </form>
    </AuthLayout>
</template>
