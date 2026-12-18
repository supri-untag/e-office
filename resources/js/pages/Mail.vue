<script setup lang="ts">
import { computed, defineAsyncComponent, onMounted, ref } from "vue";
import { Head, router, usePage, usePoll } from "@inertiajs/vue3";
import { useMediaQuery } from "@vueuse/core";
import { SplitterGroup, SplitterPanel, SplitterResizeHandle } from "reka-ui";
import {
    Search,
    SlidersHorizontal,
    RefreshCw,
    Inbox,
    MailOpen,
    Paperclip,
    Star,
    ArrowUpRight,
    X,
    Mail,
    FileText as FileTextIcon,
} from "@lucide/vue";
import AppLayout from "@/layouts/AppLayout.vue";
import LetterDetailPanel from "@/components/LetterDetail.vue";
import ComposeForm from "@/components/ComposeForm.vue";
import DispositionForm from "@/components/DispositionForm.vue";
import ForwardForm from "@/components/ForwardForm.vue";
import PaginationControl from "@/components/Pagination.vue";
import { Button } from "@/components/ui/button";
import { folderLabels } from "@/types";
import type {
    Action,
    Attachment,
    Letter,
    LetterDetail,
    Pagination,
    Person,
    Position,
} from "@/types";
import { initials, shortDate } from "@/lib/format";
const PdfPreview = defineAsyncComponent(
    () => import("@/components/PdfPreview.vue"),
);
const props = defineProps<{
    folder: string;
    letters: Pagination<Letter>;
    selected: LetterDetail | null;
    counts: Record<string, number>;
    categories: { id: number; name: string }[];
    directory: Person[];
    positions: Position[];
    actions: Action[];
    filters: {
        q?: string;
        unread?: string;
        priority?: string;
        from?: string;
        to?: string;
    };
}>(); // All mailbox data comes from authorized server queries.
const page = usePage();
const search = ref(props.filters.q ?? ""),
    unread = ref(props.filters.unread === "1"),
    filterOpen = ref(false),
    priority = ref(props.filters.priority ?? ""),
    from = ref(props.filters.from ?? ""),
    to = ref(props.filters.to ?? "");
const composeOpen = ref(false),
    forwardOpen = ref(false),
    dispositionOpen = ref(false),
    previewOpen = ref(false),
    previewAttachment = ref<Attachment | null>(null),
    draft = ref<LetterDetail | null>(null),
    reply = ref<LetterDetail | null>(null),
    parentId = ref<number | null>(null),
    refreshing = ref(false);
const desktop = useMediaQuery("(min-width: 768px)");
const title = computed(() => folderLabels[props.folder]);
const description = computed(
    () =>
        ({
            inbox: "Surat yang ditujukan kepada Anda.",
            sent: "Surat yang sudah Anda kirim.",
            drafts: "Surat tersimpan yang belum dikirim.",
            starred: "Surat yang Anda tandai penting.",
            archive: "Arsip pribadi dalam satu tempat.",
            dispositions: "Penugasan yang memerlukan tindak lanjut.",
            "dispositions-out": "Pantau penugasan yang Anda berikan.",
            "in-progress": "Disposisi yang sedang ditindaklanjuti.",
            completed: "Penugasan yang telah diverifikasi.",
        })[props.folder],
);
const activeFilters = computed(
    () => !!(priority.value || from.value || to.value),
);
usePoll(15000, {
    only: [
        "letters",
        "counts",
        "selected",
        "notifications",
        "unreadNotifications",
    ],
});
onMounted(() => {
    if (new URLSearchParams(location.search).get("compose")) openCompose();
});
function openCompose(mode: "new" | "edit" | "reply" = "new") {
    draft.value = mode === "edit" ? props.selected : null;
    reply.value = mode === "reply" ? props.selected : null;
    composeOpen.value = true;
}
function applyFilters() {
    router.get(
        `/mail/${props.folder}`,
        {
            q: search.value || undefined,
            unread: unread.value ? 1 : undefined,
            priority: priority.value || undefined,
            from: from.value || undefined,
            to: to.value || undefined,
        },
        { preserveState: true, preserveScroll: true },
    );
}
function openLetter(letter: Letter) {
    router.post(
        `/letters/${letter.uuid}/read`,
        { folder: props.folder },
        { preserveScroll: true },
    );
}
function refresh() {
    refreshing.value = true;
    router.reload({ onFinish: () => (refreshing.value = false) });
}
function disposition(id: number | null) {
    parentId.value = id;
    dispositionOpen.value = true;
}
function preview(file: Attachment) {
    previewAttachment.value = file;
    previewOpen.value = true;
}
</script>
<template>
    <Head :title="title" /><AppLayout
        :title="title"
        :folder="folder"
        :counts="counts"
        @compose="openCompose()"
        ><SplitterGroup
            direction="horizontal"
            auto-save-id="eoffice-mail-panel-width"
            class="workspace-mail h-full min-h-0 overflow-hidden rounded-2xl border bg-card"
            ><SplitterPanel
                :default-size="38"
                :min-size="27"
                :max-size="65"
                :class="[
                    selected && !desktop ? '!hidden' : '',
                    !desktop && '!basis-full',
                ]"
                ><section class="flex h-full min-w-0 flex-col bg-card">
                    <div class="shrink-0 border-b px-5 pt-6 pb-5">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <h1
                                    class="truncate text-[23px] font-semibold tracking-tight text-primary"
                                >
                                    {{ title }}
                                </h1>
                                <span
                                    class="rounded-full bg-accent px-2.5 py-1 text-[11px] font-medium text-primary tabular-nums"
                                    >{{ letters.total }}</span
                                >
                            </div>
                            <button
                                class="icon-button"
                                aria-label="Muat ulang daftar"
                                title="Muat ulang"
                                @click="refresh"
                            >
                                <RefreshCw
                                    class="size-3.5"
                                    :class="refreshing && 'animate-spin'"
                                />
                            </button>
                        </div>
                        <p
                            class="mt-2 text-[11px] leading-5 text-muted-foreground"
                        >
                            {{ description }}
                        </p>
                        <form
                            class="relative mt-5"
                            role="search"
                            @submit.prevent="applyFilters"
                        >
                            <Search
                                class="absolute top-3 left-3 size-3.5 text-muted-foreground"
                            /><input
                                v-model="search"
                                class="h-10 w-full rounded-full bg-secondary/40 pl-9 pr-10 text-xs"
                                placeholder="Cari perihal, nomor, atau pengirim…"
                                aria-label="Cari surat"
                            /><button
                                v-if="search"
                                type="button"
                                class="absolute top-1.5 right-1.5 icon-button size-7"
                                aria-label="Hapus pencarian"
                                @click="
                                    search = '';
                                    applyFilters();
                                "
                            >
                                <X class="size-3" />
                            </button>
                        </form>
                        <div
                            class="mt-4 flex items-center justify-between gap-2"
                        >
                            <div
                                class="flex rounded-full bg-secondary p-1 text-[11px]"
                            >
                                <button
                                    class="rounded-full px-3 py-1.5 transition-colors"
                                    :class="
                                        !unread
                                            ? 'bg-card font-medium shadow-xs'
                                            : 'text-muted-foreground'
                                    "
                                    @click="
                                        unread = false;
                                        applyFilters();
                                    "
                                >
                                    Semua surat</button
                                ><button
                                    class="rounded-full px-3 py-1.5 transition-colors"
                                    :class="
                                        unread
                                            ? 'bg-card font-medium shadow-xs'
                                            : 'text-muted-foreground'
                                    "
                                    @click="
                                        unread = true;
                                        applyFilters();
                                    "
                                >
                                    Belum dibaca<span
                                        v-if="
                                            folder === 'inbox' && counts.unread
                                        "
                                        class="ml-1.5 text-[10px]"
                                        >{{ counts.unread }}</span
                                    >
                                </button>
                            </div>
                            <button
                                class="icon-button"
                                :class="
                                    (filterOpen || activeFilters) &&
                                    'bg-accent text-primary'
                                "
                                aria-label="Filter surat"
                                :aria-expanded="filterOpen"
                                @click="filterOpen = !filterOpen"
                            >
                                <SlidersHorizontal class="size-3.5" />
                            </button>
                        </div>
                        <form
                            v-if="filterOpen"
                            class="mt-4 grid grid-cols-2 gap-3 rounded-md border bg-secondary/30 p-3"
                            @submit.prevent="applyFilters"
                        >
                            <div class="field col-span-2">
                                <label for="filter-priority">Prioritas</label
                                ><select
                                    id="filter-priority"
                                    v-model="priority"
                                    class="text-xs"
                                >
                                    <option value="">Semua prioritas</option>
                                    <option value="normal">Normal</option>
                                    <option value="penting">Penting</option>
                                    <option value="segera">Segera</option>
                                </select>
                            </div>
                            <div class="field min-w-0">
                                <label for="filter-from">Dari tanggal</label
                                ><input
                                    id="filter-from"
                                    v-model="from"
                                    type="date"
                                    class="w-full text-xs"
                                />
                            </div>
                            <div class="field min-w-0">
                                <label for="filter-to">Sampai tanggal</label
                                ><input
                                    id="filter-to"
                                    v-model="to"
                                    type="date"
                                    class="w-full text-xs"
                                />
                            </div>
                            <div
                                class="col-span-2 flex items-center justify-between"
                            >
                                <button
                                    type="button"
                                    class="text-[11px] text-muted-foreground"
                                    @click="
                                        priority = '';
                                        from = '';
                                        to = '';
                                        applyFilters();
                                    "
                                >
                                    Reset filter</button
                                ><Button type="submit" size="sm"
                                    >Terapkan</Button
                                >
                            </div>
                        </form>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <div
                            v-if="!letters.data.length"
                            class="empty-state h-full"
                        >
                            <span
                                class="mb-5 flex size-14 items-center justify-center rounded-xl border bg-secondary/50"
                                ><Inbox class="size-6 text-muted-foreground/60"
                            /></span>
                            <p class="text-sm font-medium">
                                {{
                                    search || unread || activeFilters
                                        ? "Tidak ada surat yang sesuai"
                                        : "Belum ada surat di sini"
                                }}
                            </p>
                            <p
                                class="mt-2 max-w-[240px] text-xs leading-6 text-muted-foreground"
                            >
                                {{
                                    search || unread || activeFilters
                                        ? "Coba kata kunci lain atau sesuaikan filter pencarian."
                                        : "Surat dan aktivitas Anda akan ditampilkan setelah mulai menggunakan SIPADU."
                                }}
                            </p>
                            <button
                                v-if="!search && !unread && !activeFilters"
                                class="mt-5 flex items-center gap-1 text-xs font-medium text-primary"
                                @click="openCompose()"
                            >
                                Buat surat pertama<ArrowUpRight
                                    class="size-3.5"
                                />
                            </button>
                        </div>
                        <article
                            v-for="letter in letters.data"
                            :key="letter.uuid"
                            class="group relative border-b transition-colors"
                            :class="
                                selected?.uuid === letter.uuid
                                    ? 'bg-accent/65'
                                    : 'hover:bg-secondary/50'
                            "
                        >
                            <span
                                v-if="selected?.uuid === letter.uuid"
                                class="absolute inset-y-0 left-0 w-[3px] bg-primary"
                            /><button
                                class="block w-full px-5 py-4 text-left"
                                :aria-label="`${letter.unread ? 'Belum dibaca: ' : ''}${letter.subject}`"
                                @click="openLetter(letter)"
                            >
                                <div class="flex items-center gap-2">
                                    <span
                                        class="flex size-7 shrink-0 items-center justify-center rounded-full bg-secondary text-[9px] font-semibold text-muted-foreground"
                                        >{{
                                            initials(
                                                letter.sender_snapshot.name,
                                            )
                                        }}</span
                                    >
                                    <p
                                        class="min-w-0 flex-1 truncate text-[11px]"
                                        :class="
                                            letter.unread
                                                ? 'font-semibold'
                                                : 'font-medium'
                                        "
                                    >
                                        {{ letter.sender_snapshot.name }}
                                    </p>
                                    <time
                                        class="shrink-0 text-[10px] text-muted-foreground"
                                        >{{
                                            shortDate(
                                                letter.sent_at ??
                                                    letter.created_at,
                                            )
                                        }}</time
                                    >
                                </div>
                                <div class="mt-3 flex items-start gap-2">
                                    <span
                                        v-if="letter.unread"
                                        class="mt-[5px] size-1.5 shrink-0 rounded-full bg-primary"
                                    />
                                    <h2
                                        class="line-clamp-2 pr-5 text-[13px] leading-5"
                                        :class="
                                            letter.unread
                                                ? 'font-semibold'
                                                : 'font-medium'
                                        "
                                    >
                                        {{ letter.subject }}
                                    </h2>
                                </div>
                                <p
                                    v-if="letter.number"
                                    class="mt-1.5 truncate text-[10px] text-muted-foreground"
                                >
                                    {{ letter.number }}
                                </p>
                                <p
                                    class="mt-2 line-clamp-2 text-[11px] leading-5 text-muted-foreground"
                                >
                                    {{
                                        letter.excerpt ||
                                        "Lihat dokumen terlampir."
                                    }}
                                </p>
                                <div
                                    class="mt-3 flex flex-wrap items-center gap-2"
                                >
                                    <span
                                        class="rounded border bg-background/70 px-1.5 py-0.5 text-[9px] text-muted-foreground"
                                        >{{ letter.category }}</span><span
                                        v-if="letter.priority !== 'normal'"
                                        class="rounded border border-primary/15 bg-accent px-1.5 py-0.5 text-[9px] font-medium text-primary"
                                        >{{
                                            letter.priority === "segera"
                                                ? "Segera"
                                                : "Penting"
                                        }}</span
                                    ><span
                                        v-if="letter.attachments_count"
                                        class="ml-auto flex items-center gap-1 text-[10px] text-muted-foreground"
                                        ><Paperclip class="size-3" />{{
                                            letter.attachments_count
                                        }}</span
                                    >
                                </div></button
                            ><button
                                class="absolute top-[67px] right-4 text-muted-foreground/50 opacity-0 transition-opacity group-hover:opacity-100 focus:opacity-100"
                                :class="
                                    letter.starred &&
                                    '!text-amber-500 !opacity-100'
                                "
                                :aria-label="
                                    letter.starred
                                        ? 'Hapus tanda penting'
                                        : 'Tandai penting'
                                "
                                @click="
                                    router.post(
                                        `/letters/${letter.uuid}/mailbox`,
                                        { action: 'star' },
                                        { preserveScroll: true },
                                    )
                                "
                            >
                                <Star
                                    class="size-3.5"
                                    :class="letter.starred && 'fill-amber-400'"
                                />
                            </button>
                        </article>
                    </div>
                    <PaginationControl
                        :items="letters"
                        class="shrink-0 border-t"
                    /></section></SplitterPanel
            ><SplitterResizeHandle
                v-if="desktop"
                class="relative z-10 w-px bg-border transition-colors hover:w-1 hover:bg-primary/40 focus:bg-primary"
                aria-label="Ubah lebar daftar surat"
            /><SplitterPanel
                v-if="desktop || selected"
                :min-size="35"
                :class="!desktop && '!basis-full'"
                ><LetterDetailPanel
                    v-if="selected"
                    :letter="selected"
                    :folder="folder"
                    @reply="openCompose('reply')"
                    @edit="openCompose('edit')"
                    @forward="forwardOpen = true"
                    @disposition="disposition"
                    @preview="preview"
                />
                <div
                    v-else
                    class="flex h-full flex-col items-center justify-center bg-secondary/50 px-8 text-center dark:bg-background"
                >
                    <div
                        class="relative mb-7 flex size-24 items-center justify-center rounded-2xl border bg-card"
                    >
                        <MailOpen
                            class="size-10 stroke-[1.25] text-primary/65"
                        /><span
                            class="absolute -right-2 -bottom-2 flex size-8 items-center justify-center rounded-lg border bg-card"
                            ><FileTextIcon class="size-4 text-muted-foreground"
                        /></span>
                    </div>
                    <h2
                        class="text-xl font-semibold tracking-tight text-primary"
                    >
                        Ruang untuk setiap surat.
                    </h2>
                    <p
                        class="mt-3 max-w-[310px] text-xs leading-6 text-muted-foreground"
                    >
                        Pilih surat dari daftar untuk membaca isi, melihat
                        lampiran, dan menindaklanjuti disposisi.
                    </p>
                    <div
                        class="mt-8 flex items-center gap-2 border-t pt-5 text-[10px] text-muted-foreground"
                    >
                        <Mail class="size-3.5" />Persuratan & disposisi ·
                        Fakultas Hukum UNTAG
                    </div>
                </div></SplitterPanel
            ></SplitterGroup
        ><ComposeForm
            v-model:open="composeOpen"
            :directory="directory"
            :categories="categories"
            :positions="positions"
            :draft="draft"
            :reply="reply" /><template v-if="selected"
            ><ForwardForm
                v-model:open="forwardOpen"
                :letter="selected"
                :directory="directory" /><DispositionForm
                v-model:open="dispositionOpen"
                :letter="selected"
                :directory="directory"
                :positions="positions"
                :actions="actions"
                :parent-id="parentId" /></template
        ><PdfPreview
            v-if="previewOpen"
            v-model:open="previewOpen"
            :attachment="previewAttachment"
    /></AppLayout>
</template>
