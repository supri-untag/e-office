<script setup lang="ts">
import { Link, router, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import {
    Inbox,
    Send,
    FilePenLine,
    Star,
    Archive,
    ClipboardList,
    CornerDownRight,
    CircleCheck,
    BookOpen,
    UsersRound,
    Building2,
    ShieldCheck,
    ListChecks,
    Settings2,
    Plus,
    ChevronDown,
    LogOut,
    HelpCircle,
} from "@lucide/vue";
import type { SharedProps } from "@/types";
import { initials } from "@/lib/format";
const props = defineProps<{
    folder?: string;
    counts?: Record<string, number>;
    collapsed?: boolean;
}>();
defineEmits<{ compose: []; navigate: []; help: [] }>();
const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);
const can = (permission: string) =>
    user.value?.permissions.includes(permission);
const mailNav = [
    { key: "inbox", label: "Surat masuk", icon: Inbox },
    { key: "sent", label: "Terkirim", icon: Send },
    { key: "drafts", label: "Draft", icon: FilePenLine },
    { key: "starred", label: "Penting", icon: Star },
    { key: "archive", label: "Arsip pribadi", icon: Archive },
];
const dispositionNav = [
    { key: "dispositions", label: "Disposisi masuk", icon: ClipboardList },
    {
        key: "dispositions-out",
        label: "Disposisi keluar",
        icon: CornerDownRight,
    },
    { key: "in-progress", label: "Dalam proses", icon: ListChecks },
    { key: "completed", label: "Selesai", icon: CircleCheck },
];
const adminNav = [
    { key: "categories", label: "Klasifikasi surat", icon: BookOpen },
    { key: "users", label: "Pengguna", icon: UsersRound },
    { key: "units", label: "Unit organisasi", icon: Building2 },
    { key: "positions", label: "Jabatan", icon: BookOpen },
    { key: "actions", label: "Tindakan disposisi", icon: ListChecks },
    { key: "roles", label: "Role & permission", icon: ShieldCheck },
];
</script>
<template>
    <div class="workspace-sidebar relative flex h-full flex-col">
        <Link
            href="/letters/inbox"
            class="flex h-20 shrink-0 items-center gap-3 border-b border-white/20 px-5"
            aria-label="SIPADU Fakultas Hukum"
            ><img
                src="/branding/icon.png"
                alt="Universitas 17 Agustus 1945 Semarang"
                class="size-11 shrink-0 rounded-xl bg-white p-1 object-contain"
            />
            <div v-if="!collapsed">
                <p class="text-[21px] font-bold leading-tight tracking-tight">
                    SIPADU
                </p>
                <p class="mt-0.5 text-[10px] font-medium text-white">
                    FAKULTAS HUKUM · UNTAG
                </p>
            </div></Link
        >
        <div class="px-4 pt-5 pb-4">
            <button
                v-if="can('letters.create')"
                class="sidebar-compose"
                :title="collapsed ? 'Buat surat' : undefined"
                aria-label="Buat surat"
                @click="$emit('compose')"
            >
                <Plus class="size-4" /><span v-if="!collapsed">Buat surat</span>
            </button>
        </div>
        <nav
            aria-label="Navigasi utama"
            class="flex-1 overflow-y-auto px-3 pb-4"
        >
            <p v-if="!collapsed" class="section-label px-3 pt-1 pb-2">
                Kotak surat
            </p>
            <Link
                v-for="item in mailNav"
                :key="item.key"
                :href="
                    item.key === 'inbox'
                        ? '/letters/inbox'
                        : `/mail/${item.key}`
                "
                :class="[
                    'nav-item',
                    folder === item.key && 'nav-active',
                    collapsed && 'justify-center px-2',
                ]"
                :title="collapsed ? item.label : undefined"
                :aria-label="item.label"
                @click="$emit('navigate')"
                ><component :is="item.icon" class="size-[17px] shrink-0" /><span
                    v-if="!collapsed"
                    class="flex-1"
                    >{{ item.label }}</span
                ><span
                    v-if="!collapsed && counts?.[item.key]"
                    class="sidebar-count min-w-5 text-center"
                    :class="
                        folder === item.key ? 'bg-primary/10' : 'bg-black/10'
                    "
                    >{{ counts[item.key] }}</span
                ></Link
            >
            <div class="my-4 border-t border-white/20" />
            <p v-if="!collapsed" class="section-label px-3 pb-2">Disposisi</p>
            <Link
                v-for="item in dispositionNav"
                :key="item.key"
                :href="`/mail/${item.key}`"
                :class="[
                    'nav-item',
                    folder === item.key && 'nav-active',
                    collapsed && 'justify-center px-2',
                ]"
                :title="collapsed ? item.label : undefined"
                :aria-label="item.label"
                @click="$emit('navigate')"
                ><component :is="item.icon" class="size-[17px] shrink-0" /><span
                    v-if="!collapsed"
                    class="flex-1"
                    >{{ item.label }}</span
                ><span
                    v-if="!collapsed && counts?.[item.key]"
                    class="sidebar-count bg-black/10"
                    >{{ counts[item.key] }}</span
                ></Link
            ><template v-if="can('officer.view_register')"
                ><div class="my-4 border-t border-white/20" />
                <p v-if="!collapsed" class="section-label px-3 pb-2">
                    Administrasi surat
                </p>
                <Link
                    href="/officer/registrations"
                    :class="[
                        'nav-item',
                        page.url.startsWith('/officer/registrations') &&
                            'nav-active',
                        collapsed && 'justify-center px-2',
                    ]"
                    @click="$emit('navigate')"
                    ><BookOpen class="size-[17px]" /><span v-if="!collapsed"
                        >Buku agenda</span
                    ></Link
                ></template
            ><template v-if="can('masters.manage')"
                ><div class="my-4 border-t border-white/20" />
                <p v-if="!collapsed" class="section-label px-3 pb-2">
                    Administrator
                </p>
                <Link
                    v-for="item in adminNav"
                    :key="item.key"
                    :href="`/admin/${item.key}`"
                    :class="[
                        'nav-item',
                        page.url.startsWith(`/admin/${item.key}`) &&
                            'nav-active',
                        collapsed && 'justify-center px-2',
                    ]"
                    :title="collapsed ? item.label : undefined"
                    :aria-label="item.label"
                    @click="$emit('navigate')"
                    ><component :is="item.icon" class="size-[17px]" /><span
                        v-if="!collapsed"
                        >{{ item.label }}</span
                    ></Link
                ></template
            ><Link
                v-if="can('audit.view')"
                href="/admin/audit"
                :class="[
                    'nav-item',
                    page.url.startsWith('/admin/audit') && 'nav-active',
                    collapsed && 'justify-center px-2',
                ]"
                ><ShieldCheck class="size-[17px]" /><span v-if="!collapsed"
                    >Jejak audit</span
                ></Link
            >
            <Link
                v-if="can('reports.view_unit')"
                href="/officer/reports"
                :class="[
                    'nav-item',
                    page.url.startsWith('/officer/reports') && 'nav-active',
                    collapsed && 'justify-center px-2',
                ]"
                ><BookOpen class="size-[17px]" /><span v-if="!collapsed"
                    >Laporan unit</span
                ></Link
            >
        </nav>
        <div class="shrink-0 border-t border-white/20 p-3">
            <button
                class="nav-item"
                :class="collapsed && 'justify-center px-2'"
                @click="$emit('help')"
            >
                <HelpCircle class="size-[17px]" /><span v-if="!collapsed"
                    >Panduan singkat</span
                ></button
            ><Link
                href="/profile"
                :aria-label="`Profil ${user?.name ?? ''}`"
                :title="user?.name"
                class="mt-2 flex items-center gap-2.5 rounded-xl p-2 hover:bg-white/10"
                ><span
                    class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-[10px] font-semibold text-[#405bd9]"
                    >{{ initials(user?.name ?? "") }}</span
                ><span v-if="!collapsed" class="min-w-0 flex-1"
                    ><span class="block truncate text-xs font-semibold">{{
                        user?.name
                    }}</span
                    ><span
                        class="mt-0.5 block truncate text-[10px] text-white"
                        >{{ user?.roles.join(", ") }}</span
                    ></span
                ><Settings2
                    v-if="!collapsed"
                    class="size-3.5 text-white" /></Link
            ><button
                class="nav-item mt-1"
                :class="collapsed && 'justify-center px-2'"
                @click="router.post('/logout')"
            >
                <LogOut class="size-4" /><span v-if="!collapsed">Keluar</span>
            </button>
        </div>
    </div>
</template>
