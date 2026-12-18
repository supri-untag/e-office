<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import {
    Bell,
    Sun,
    Moon,
    Menu,
    PanelLeftClose,
    PanelLeftOpen,
    ChevronRight,
    CheckCheck,
    Mail,
} from "@lucide/vue";
import { Toaster, toast } from "vue-sonner";
import "vue-sonner/style.css";
import AppSidebar from "@/components/AppSidebar.vue";
import Modal from "@/components/Modal.vue";
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetDescription,
} from "@/components/ui/sheet";
import type { Notice, SharedProps } from "@/types";
import { date } from "@/lib/format";
const props = defineProps<{
    title: string;
    folder?: string;
    counts?: Record<string, number>;
}>();
const emit = defineEmits<{ compose: [] }>();
const page = usePage<SharedProps>();
const mobileNav = ref(false),
    notificationsOpen = ref(false),
    helpOpen = ref(false),
    collapsed = ref(false),
    dark = ref(false);
const today = new Intl.DateTimeFormat("id-ID", {
    weekday: "short",
    day: "numeric",
    month: "long",
    year: "numeric",
    timeZone: "Asia/Jakarta",
}).format(new Date());
watch(
    () => page.props.flash?.success,
    (message) => {
        if (message) toast.success(message);
    },
    { immediate: true },
);
function compose() {
    mobileNav.value = false;
    if (page.component === "Mail") emit("compose");
    else router.visit("/letters/inbox?compose=1");
}
function toggleSidebar() {
    collapsed.value = !collapsed.value;
    localStorage.setItem("eoffice-sidebar", String(collapsed.value));
}
function openNotice(notice: Notice) {
    notificationsOpen.value = false;
    router.post(
        "/notifications/read",
        { id: notice.id },
        {
            preserveScroll: true,
            onSuccess: () => {
                router.post(`/letters/${notice.data.letter_uuid}/read`, {
                    folder: notice.data.kind.startsWith("disposition")
                        ? "dispositions"
                        : "inbox",
                });
            },
        },
    );
}
function toggleTheme() {
    dark.value = !dark.value;
    document.documentElement.classList.toggle("dark", dark.value);
    localStorage.setItem("eoffice-theme", dark.value ? "dark" : "light");
}
let disconnect: (() => void) | undefined;
onMounted(async () => {
    collapsed.value = localStorage.getItem("eoffice-sidebar") === "true";
    dark.value = document.documentElement.classList.contains("dark");
    if (import.meta.env.VITE_REVERB_APP_KEY && page.props.auth.user) {
        const [{ default: Echo }, { default: Pusher }] = await Promise.all([
            import("laravel-echo"),
            import("pusher-js"),
        ]);
        const token = document.cookie
            .split("; ")
            .find((cookie) => cookie.startsWith("XSRF-TOKEN="))
            ?.split("=")
            .slice(1)
            .join("=");
        const echo = new Echo({
            broadcaster: "reverb",
            client: new Pusher(import.meta.env.VITE_REVERB_APP_KEY, {
                wsHost: import.meta.env.VITE_REVERB_HOST ?? location.hostname,
                wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
                wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
                forceTLS: import.meta.env.VITE_REVERB_SCHEME === "https",
                enabledTransports: ["ws", "wss"],
                cluster: "",
                channelAuthorization: {
                    endpoint: "/broadcasting/auth",
                    transport: "ajax",
                    headers: {
                        "X-XSRF-TOKEN": decodeURIComponent(token ?? ""),
                    },
                },
            }),
        });
        echo.private(`users.${page.props.auth.user.id}`).listen(
            "MailboxUpdated",
            () => {
                router.reload({
                    only: [
                        "letters",
                        "counts",
                        "selected",
                        "notifications",
                        "unreadNotifications",
                    ],
                });
            },
        );
        disconnect = () => echo.disconnect();
    }
});
onUnmounted(() => disconnect?.());
</script>
<template>
    <div class="workspace-shell flex h-dvh overflow-hidden bg-secondary">
        <aside
            class="hidden shrink-0 transition-[width] duration-150 motion-reduce:transition-none lg:block"
            :class="collapsed ? 'w-[88px]' : 'w-[248px]'"
        >
            <AppSidebar
                :folder="folder"
                :counts="counts"
                :collapsed="collapsed"
                @compose="compose"
                @help="helpOpen = true"
            />
        </aside>
        <div class="flex min-w-0 flex-1 flex-col">
            <header
                class="flex h-20 shrink-0 items-center justify-between gap-3 border-b bg-card px-4 md:px-6"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        class="icon-button lg:hidden"
                        aria-label="Buka navigasi"
                        @click="mobileNav = true"
                    >
                        <Menu class="size-5" /></button
                    ><button
                        class="icon-button hidden lg:inline-flex"
                        :aria-label="
                            collapsed ? 'Perluas navigasi' : 'Ciutkan navigasi'
                        "
                        @click="toggleSidebar"
                    >
                        <component
                            :is="collapsed ? PanelLeftOpen : PanelLeftClose"
                            class="size-4"
                        /></button
                    ><span
                        class="hidden text-xs text-muted-foreground sm:inline"
                        >Ruang kerja</span
                    ><ChevronRight
                        class="hidden size-3 text-muted-foreground sm:block"
                    /><span
                        class="truncate text-xs font-semibold text-primary"
                        >{{ title }}</span
                    >
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <span
                        class="mr-4 hidden text-[11px] text-muted-foreground xl:block"
                        >{{ today }}</span><button
                        class="icon-button"
                        :aria-label="
                            dark ? 'Gunakan tema terang' : 'Gunakan tema gelap'
                        "
                        @click="toggleTheme"
                    >
                        <component
                            :is="dark ? Sun : Moon"
                            class="size-4"
                        /></button
                    ><button
                        class="icon-button relative"
                        aria-label="Buka notifikasi"
                        @click="notificationsOpen = true"
                    >
                        <Bell class="size-[18px]" /><span
                            v-if="page.props.unreadNotifications"
                            class="absolute top-0 right-0 flex min-w-3.5 items-center justify-center rounded-full bg-primary px-1 text-[8px] leading-3.5 text-white"
                            >{{ page.props.unreadNotifications }}</span
                        >
                    </button>
                </div>
            </header>
            <main
                id="main"
                class="relative flex min-h-0 min-w-0 flex-1 flex-col"
                :class="page.component === 'Mail' && 'p-3 md:p-5'"
            >
                <slot />
            </main>
        </div>
        <Sheet v-model:open="mobileNav"
            ><SheetContent
                side="left"
                class="w-[280px] border-none bg-[var(--sidebar-background)] p-0 [&>button]:text-white [&>button]:opacity-100"
                ><SheetHeader class="sr-only"
                    ><SheetTitle>Navigasi SIPADU</SheetTitle
                    ><SheetDescription
                        >Folder surat, disposisi, dan
                        administrasi.</SheetDescription
                    ></SheetHeader
                ><AppSidebar
                    :folder="folder"
                    :counts="counts"
                    @compose="compose"
                    @navigate="mobileNav = false"
                    @help="helpOpen = true" /></SheetContent></Sheet
        ><Sheet v-model:open="notificationsOpen"
            ><SheetContent class="w-full sm:max-w-md"
                ><SheetHeader
                    ><SheetTitle>Notifikasi</SheetTitle
                    ><SheetDescription
                        >Perkembangan surat dan disposisi
                        Anda.</SheetDescription
                    ></SheetHeader
                >
                <div class="overflow-y-auto px-4">
                    <button
                        v-if="page.props.unreadNotifications"
                        class="my-4 flex items-center gap-2 text-xs text-primary"
                        @click="
                            router.post(
                                '/notifications/read',
                                {},
                                { preserveScroll: true },
                            )
                        "
                    >
                        <CheckCheck class="size-4" />Tandai semua dibaca</button
                    ><button
                        v-for="notice in page.props.notifications"
                        :key="notice.id"
                        class="flex w-full gap-3 border-b py-4 text-left"
                        @click="openNotice(notice)"
                    >
                        <span
                            class="mt-1 flex size-8 shrink-0 items-center justify-center rounded-full bg-accent text-primary"
                            ><Mail class="size-4" /></span
                        ><span
                            ><span
                                class="text-xs"
                                :class="!notice.read_at && 'font-semibold'"
                                >{{ notice.data.title }}</span
                            ><span
                                class="mt-1 block text-[10px] text-muted-foreground"
                                >{{ date(notice.created_at, true) }}</span
                            ></span
                        >
                    </button>
                    <div
                        v-if="!page.props.notifications.length"
                        class="empty-state"
                    >
                        <Bell class="mb-4 size-8 text-muted-foreground" />
                        <p class="font-medium">Belum ada notifikasi</p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Surat dan penugasan baru akan muncul di sini.
                        </p>
                    </div>
                </div></SheetContent
            ></Sheet
        ><Modal
            v-model:open="helpOpen"
            title="Menggunakan SIPADU"
            description="Panduan singkat persuratan Fakultas Hukum."
            ><ol class="space-y-4 text-sm">
                <li>
                    <b>1. Kirim surat.</b>
                    <p
                        class="mt-1 text-xs leading-relaxed text-muted-foreground"
                    >
                        Pilih Buat surat, isi perihal, penerima, dan pengantar
                        atau lampiran. Simpan draft untuk dilanjutkan nanti.
                    </p>
                </li>
                <li>
                    <b>2. Tindak lanjuti disposisi.</b>
                    <p
                        class="mt-1 text-xs leading-relaxed text-muted-foreground"
                    >
                        Buka Disposisi masuk, mulai proses, lalu laporkan
                        hasilnya untuk ditinjau pemberi disposisi.
                    </p>
                </li>
                <li>
                    <b>3. Kelola kotak surat.</b>
                    <p
                        class="mt-1 text-xs leading-relaxed text-muted-foreground"
                    >
                        Gunakan tanda penting dan arsip pribadi. Pengarsipan
                        tidak menghapus surat dari penerima lain.
                    </p>
                </li>
            </ol></Modal
        ><Toaster
            position="bottom-right"
            rich-colors
            :theme="dark ? 'dark' : 'light'"
        />
    </div>
</template>
