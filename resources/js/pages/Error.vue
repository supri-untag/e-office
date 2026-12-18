<script setup lang="ts">
import { computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import { ArrowLeft, ShieldAlert } from "@lucide/vue";
const props = defineProps<{ status: number }>();
const message = computed(
    () =>
        ({
            403: [
                "Akses dibatasi",
                "Akun Anda tidak memiliki izin untuk membuka halaman atau dokumen ini.",
            ],
            404: [
                "Halaman tidak ditemukan",
                "Halaman yang Anda tuju tidak tersedia.",
            ],
            419: [
                "Sesi telah berakhir",
                "Muat ulang halaman dan masuk kembali untuk melanjutkan.",
            ],
            429: [
                "Terlalu banyak permintaan",
                "Tunggu sebentar sebelum mencoba kembali.",
            ],
            503: [
                "Aplikasi sedang dipelihara",
                "Silakan kembali beberapa saat lagi.",
            ],
        })[props.status] ?? ["Terjadi kendala", "Silakan mencoba kembali."],
);
</script>
<template>
    <Head :title="message[0]" />
    <main
        class="flex min-h-dvh items-center justify-center bg-secondary/40 p-6"
    >
        <div class="max-w-md text-center">
            <img
                src="/branding/icon.png"
                alt="UNTAG Semarang"
                class="mx-auto mb-8 size-14 object-contain"
            />
            <p class="section-label mb-3">SIPADU · {{ status }}</p>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ message[0] }}
            </h1>
            <p class="mt-4 text-sm leading-7 text-muted-foreground">
                {{ message[1] }}
            </p>
            <Link
                :href="status === 419 ? '/login' : '/letters/inbox'"
                class="mt-7 inline-flex items-center gap-2 rounded-full bg-primary px-4 py-2.5 text-xs font-medium text-primary-foreground"
                ><ArrowLeft class="size-4" />{{
                    status === 419 ? "Masuk kembali" : "Kembali ke kotak surat"
                }}</Link
            >
        </div>
    </main>
</template>
