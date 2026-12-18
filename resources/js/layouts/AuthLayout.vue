<script setup lang="ts">
import { ArrowRight, Mail, ClipboardList } from "@lucide/vue";

defineProps<{ title: string; description: string }>();
</script>

<template>
    <div class="auth-shell relative grid min-h-dvh bg-white lg:grid-cols-2">
        <aside class="auth-visual relative hidden flex-col overflow-hidden text-white lg:flex">
            <div class="auth-art pointer-events-none absolute inset-0" aria-hidden="true">
                <span class="auth-disc" />
                <span class="auth-pill" />
                <span class="auth-top-disc" />
                <span class="auth-small-ring" />
                <span class="auth-dot-grid auth-dots-top" />
                <span class="auth-dot-grid auth-dots-bottom" />
                <span class="auth-floating-disc" />
                <span class="auth-cross" />
                <span class="auth-bottom-orbit"><span /></span>
            </div>

            <header class="auth-institution relative z-10 flex items-center gap-3.5">
                <img src="/branding/icon.png" alt="Logo UNTAG Semarang" class="size-12 shrink-0 object-contain xl:size-14" />
                <div>
                    <p class="text-base font-semibold tracking-tight">Fakultas Hukum</p>
                    <p class="mt-1 text-[11px] leading-5 xl:text-xs">Universitas 17 Agustus 1945 Semarang</p>
                </div>
            </header>

            <section class="auth-introduction relative z-10">
                <p class="mb-5 text-sm font-medium xl:text-base">Sistem Persuratan dan Disposisi Terpadu</p>
                <h1 class="auth-headline font-semibold tracking-[-0.045em]">
                    Surat terkelola.<br />
                    <span class="font-normal">Koordinasi terjaga.</span>
                </h1>
                <span class="mt-8 block h-px w-44 bg-white/70" aria-hidden="true" />
                <div class="mt-7 flex flex-wrap gap-x-6 gap-y-3 text-[11px] xl:text-xs">
                    <span class="flex items-center gap-2"><Mail class="size-4 stroke-[1.5]" />Persuratan digital</span>
                    <span class="flex items-center gap-2"><ClipboardList class="size-4 stroke-[1.5]" />Disposisi & tindak lanjut</span>
                </div>
            </section>

            <footer class="auth-visual-footer relative z-10 mt-auto text-[10px] leading-5">
                © {{ new Date().getFullYear() }} Fakultas Hukum UNTAG Semarang
            </footer>
        </aside>

        <div class="auth-bridge pointer-events-none absolute z-20 hidden items-center justify-center rounded-full border-[12px] border-white text-white lg:flex" aria-hidden="true">
            <ArrowRight class="size-10 stroke-[1.25]" />
        </div>

        <main class="auth-main flex min-w-0 flex-col bg-white">
            <header class="flex shrink-0 justify-center px-6 pt-6 sm:px-10 lg:pt-8">
                <img src="/branding/institutional-logos.png" alt="Logo UNTAG Semarang, Diktisaintek Berdampak, akreditasi Unggul, Kampus Nasionalis Pancasilais, dan From Stable to Sustainable" class="h-auto w-full max-w-[400px] object-contain" />
            </header>
            <div class="flex flex-1 items-center justify-center px-6 pt-10 pb-8 sm:px-12 lg:px-14 xl:px-20">
                <div class="auth-form-content w-full max-w-[400px]">
                    <div class="mb-10 flex items-center gap-3 lg:hidden">
                        <img src="/branding/icon.png" alt="Logo UNTAG Semarang" class="size-11 object-contain" />
                        <div>
                            <p class="text-xl font-semibold tracking-tight text-[#24304b]">SIPADU</p>
                            <p class="mt-0.5 text-[10px] text-[#65718a]">Fakultas Hukum UNTAG Semarang</p>
                        </div>
                    </div>

                    <p class="mb-3 hidden text-[11px] font-semibold tracking-[0.16em] text-[#75819a] lg:block">SIPADU</p>
                    <h2 class="auth-form-title font-semibold tracking-[-0.045em]">{{ title }}</h2>
                    <p class="mt-3 mb-8 max-w-[360px] text-[13px] leading-6 text-[#65718a]">{{ description }}</p>
                    <slot />

                    <p class="mt-7 text-center text-[11px] leading-6 text-[#65718a]">
                        Belum memiliki akun?<br />
                        <span class="font-medium text-[#334155]">Hubungi administrator fakultas untuk akses.</span>
                    </p>
                </div>
            </div>

            <footer class="px-6 pb-6 text-center text-[9px] leading-5 text-[#78849b] lg:hidden">
                © {{ new Date().getFullYear() }} Fakultas Hukum UNTAG Semarang
            </footer>
        </main>
    </div>
</template>

<style scoped>
.auth-shell {
    --auth-blue: #4f6bed;
    --primary: var(--auth-blue);
    --foreground: #24304b;
    --background: #fff;
    --secondary: #f4f7ff;
    --border: #dce2ef;
    --muted: #65718a;
    color: #24304b;
    color-scheme: light;
}
.auth-visual {
    min-height: 760px;
    background: var(--auth-blue);
}
.auth-institution { padding: 52px 9.5% 0; }
.auth-introduction { padding: 88px 9.5% 205px; }
.auth-headline { font-size: clamp(34px, 3.7vw, 56px); line-height: 1.23; }
.auth-visual-footer { padding: 0 9.5% 30px; }
.auth-form-title { color: var(--auth-blue); font-size: clamp(30px, 3vw, 44px); line-height: 1.2; }
.auth-bridge {
    top: 47%; left: 50%; width: 112px; height: 112px;
    transform: translate(-50%, -50%);
    background: linear-gradient(135deg, #48bfd5, #a1e6ed);
}
.auth-disc {
    position: absolute; top: 17%; left: -29%; width: 520px; height: 520px;
    border-radius: 50%; background: linear-gradient(145deg, #ffffff26, #ffffff00 75%);
}
.auth-pill {
    position: absolute; top: -34px; left: 56%; width: 60px; height: 180px;
    border-radius: 0 0 50px 50px;
    background: linear-gradient(180deg, #ffffff00 12%, #ffffffcc);
}
.auth-top-disc {
    position: absolute; top: -64px; left: 70%; width: 124px; height: 124px;
    border-radius: 50%; background: white;
}
.auth-small-ring {
    position: absolute; top: 108px; left: 73%; width: 25px; height: 25px;
    border: 2px solid white; border-radius: 50%;
}
.auth-dot-grid {
    position: absolute; width: 74px; height: 40px;
    background-image: radial-gradient(circle, #fff 1.5px, transparent 2px);
    background-size: 15px 13px;
}
.auth-dots-top { top: 143px; right: 7%; }
.auth-dots-bottom { bottom: 74px; left: 10%; }
.auth-floating-disc {
    position: absolute; bottom: 178px; left: 7%; width: 56px; height: 56px;
    border-radius: 50%; background: linear-gradient(135deg, #48bfd5, #a1e6ed);
}
.auth-cross {
    position: absolute; bottom: 130px; left: 31%; width: 26px; height: 26px; transform: rotate(45deg);
}
.auth-cross::before, .auth-cross::after { position: absolute; content: ''; background: white; }
.auth-cross::before { top: 11px; width: 26px; height: 3px; }
.auth-cross::after { left: 11px; width: 3px; height: 26px; }
.auth-bottom-orbit {
    position: absolute; bottom: -205px; left: 42%; width: 330px; height: 330px;
    border: 1.5px solid #ffffffc9; border-radius: 50%;
}
.auth-bottom-orbit > span {
    position: absolute; inset: 46px; border-radius: 50%;
    background: linear-gradient(135deg, #43bfd6, #9ae4ec);
}
.auth-bottom-orbit::after {
    position: absolute; top: 20px; right: 38px; content: ''; width: 28px; height: 28px;
    border-radius: 50%; background: linear-gradient(135deg, #48bfd5, #a1e6ed);
}
.auth-shell :deep(.auth-field) { display: flex; flex-direction: column; gap: 10px; }
.auth-shell :deep(.auth-label) { color: #24304b; font-size: 13px; font-weight: 600; }
.auth-shell :deep(.auth-input) {
    width: 100%; min-height: 50px; border: 1px solid #bfc9dc; border-radius: 999px;
    padding: 13px 21px; background: #fff; color: #24304b;
    font-size: 13px; box-shadow: none;
}
.auth-shell :deep(.auth-input::placeholder) { color: #78849b; }
.auth-shell :deep(.auth-input:focus) { border-color: var(--auth-blue); box-shadow: 0 0 0 3px #4f6bed14; }
.auth-shell :deep(.auth-input[aria-invalid=true]) { border-color: #b42335; }
.auth-shell :deep(.auth-input[readonly]) { background: #f6f8fc; }
.auth-shell :deep(.auth-input-password) { padding-right: 52px; }
.auth-shell :deep(.auth-submit) {
    display: inline-flex; min-height: 50px; width: 100%; align-items: center; justify-content: center; gap: 10px;
    padding: 13px 24px; border: none; border-radius: 999px;
    background: var(--auth-blue); color: #fff; font-size: 13px; font-weight: 500;
    transition: background-color 150ms;
}
.auth-shell :deep(.auth-submit:hover) { background: #405bd9; }
.auth-shell :deep(.auth-submit:disabled) { cursor: wait; opacity: 0.65; }
.auth-shell :deep(.auth-link) { color: #405bd9; font-size: 12px; font-weight: 500; }
.auth-shell :deep(.auth-link:hover) { text-decoration: underline; }
.auth-shell :deep(input[type=checkbox]) {
    appearance: none; display: grid; width: 18px; height: 18px; padding: 0;
    place-content: center; flex-shrink: 0; border: 1px solid #aab5cc; border-radius: 50%;
    background: white; box-shadow: none;
}
.auth-shell :deep(input[type=checkbox]:checked) { border-color: var(--auth-blue); background: var(--auth-blue); }
.auth-shell :deep(input[type=checkbox]:checked)::after { content: ''; width: 8px; height: 5px; transform: rotate(-45deg) translateY(-1px); border-bottom: 1.5px solid white; border-left: 1.5px solid white; }
@media (min-width: 1600px) {
    .auth-institution { padding-top: 64px; }
    .auth-introduction { padding-top: 110px; }
}
@media (min-width: 1024px) and (max-height: 800px) {
    .auth-visual { min-height: 700px; }
    .auth-introduction { padding-top: 66px; padding-bottom: 185px; }
    .auth-institution { padding-top: 40px; }
}
@media (max-width: 1023px) {
    .auth-main { min-height: 100dvh; }
    .auth-form-title { font-size: 34px; }
}
@media (prefers-reduced-motion: reduce) {
    .auth-shell :deep(.auth-submit) { transition: none; }
}
</style>
