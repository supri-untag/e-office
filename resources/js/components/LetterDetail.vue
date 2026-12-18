<script setup lang="ts">
import { ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import {
    Archive,
    Star,
    Reply,
    Forward,
    ClipboardList,
    Paperclip,
    Download,
    FileText,
    Shield,
    Printer,
    ArrowLeft,
    FilePenLine,
    Trash2,
    CheckCheck,
    Clock3,
} from "@lucide/vue";
import { TabsRoot, TabsList, TabsTrigger, TabsContent } from "reka-ui";
import { Button } from "@/components/ui/button";
import AssignmentCard from "@/components/AssignmentCard.vue";
import Modal from "@/components/Modal.vue";
import type { Attachment, LetterDetail } from "@/types";
import { date, fileSize, initials } from "@/lib/format";
const props = defineProps<{ letter: LetterDetail; folder: string }>();
const emit = defineEmits<{
    reply: [];
    forward: [];
    disposition: [parentId: number | null];
    edit: [];
    preview: [attachment: Attachment];
}>();
const tab = ref("letter"),
    deleteOpen = ref(false);
watch(
    () => props.letter.uuid,
    () => (tab.value = "letter"),
);
function mailbox(action: string) {
    router.post(
        `/letters/${props.letter.uuid}/mailbox`,
        { action },
        { preserveScroll: true },
    );
}
function removeDraft() {
    router.delete(`/letters/${props.letter.uuid}`, {
        onSuccess: () => (deleteOpen.value = false),
    });
}
</script>
<template>
    <div class="flex h-full min-w-0 flex-col bg-card">
        <div
            class="flex h-[57px] shrink-0 items-center justify-between gap-2 border-b px-4 md:px-6"
        >
            <div class="flex items-center gap-1">
                <button
                    class="icon-button md:hidden"
                    aria-label="Kembali ke daftar surat"
                    @click="router.visit(`/mail/${folder}`)"
                >
                    <ArrowLeft class="size-4" /></button
                ><button
                    class="icon-button"
                    :aria-label="
                        letter.archived
                            ? 'Keluarkan dari arsip'
                            : 'Arsipkan surat'
                    "
                    :title="
                        letter.archived ? 'Keluarkan dari arsip' : 'Arsipkan'
                    "
                    @click="mailbox('archive')"
                >
                    <Archive class="size-4" /></button
                ><button
                    class="icon-button"
                    :aria-label="
                        letter.starred
                            ? 'Hapus tanda penting'
                            : 'Tandai penting'
                    "
                    :title="
                        letter.starred
                            ? 'Hapus tanda penting'
                            : 'Tandai penting'
                    "
                    @click="mailbox('star')"
                >
                    <Star
                        class="size-4"
                        :class="
                            letter.starred && 'fill-amber-400 text-amber-500'
                        "
                    /></button
                ><template v-if="letter.can.edit"
                    ><span class="mx-2 h-4 border-l" /><button
                        class="icon-button"
                        aria-label="Hapus draft"
                        title="Hapus draft"
                        @click="deleteOpen = true"
                    >
                        <Trash2 class="size-4" /></button
                ></template>
            </div>
            <div class="flex items-center gap-2">
                <span
                    v-if="letter.confidentiality !== 'biasa'"
                    class="hidden items-center gap-1.5 text-[10px] text-muted-foreground sm:flex"
                    ><Shield class="size-3" />{{ letter.confidentiality }}</span
                ><Button v-if="letter.can.edit" size="sm" @click="emit('edit')"
                    ><FilePenLine class="size-3.5" />Edit draft</Button
                ><Button
                    v-if="letter.can.disposition"
                    size="sm"
                    @click="emit('disposition', null)"
                    ><ClipboardList class="size-3.5" />Disposisi</Button
                >
            </div>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto">
            <div class="border-b px-5 py-6 md:px-7">
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <span class="section-label">{{
                        letter.status === "draft"
                            ? "DRAFT · BELUM DIKIRIM"
                            : "SURAT " +
                              (letter.origin_type === "external"
                                  ? "EKSTERNAL"
                                  : "INTERNAL")
                    }}</span
                    ><span
                        v-if="letter.priority !== 'normal'"
                        class="status-badge border-primary/15 bg-accent text-primary"
                        >{{
                            letter.priority === "segera" ? "Segera" : "Penting"
                        }}</span
                    >
                </div>
                <h1
                    class="text-[21px] leading-8 font-semibold tracking-[-.025em]"
                >
                    {{ letter.subject }}
                </h1>
                <p class="mt-2 text-[11px] text-muted-foreground">
                    {{ letter.number || "Tanpa nomor surat"
                    }}<span class="mx-2">·</span>{{ letter.category }}
                </p>
                <div class="mt-6 flex items-center gap-3">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full border bg-secondary text-[11px] font-semibold text-muted-foreground"
                        >{{ initials(letter.sender_snapshot.name) }}</span
                    >
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold">
                            {{ letter.sender_snapshot.name }}
                        </p>
                        <p
                            class="mt-1 truncate text-[10px] text-muted-foreground"
                        >
                            {{
                                letter.sender_snapshot.unit ||
                                letter.external_sender ||
                                "Pengguna SIPADU"
                            }}
                        </p>
                    </div>
                    <time
                        class="text-right text-[10px] leading-5 text-muted-foreground"
                        >{{
                            date(letter.sent_at ?? letter.created_at, true)
                        }}</time
                    >
                </div>
            </div>
            <TabsRoot v-model="tab"
                ><TabsList
                    class="sticky top-0 z-10 flex gap-6 border-b bg-card px-5 md:px-7"
                    aria-label="Detail surat"
                    ><TabsTrigger
                        v-for="item in [
                            { key: 'letter', label: 'Isi surat' },
                            { key: 'dispositions', label: 'Disposisi' },
                            { key: 'history', label: 'Riwayat' },
                        ]"
                        :key="item.key"
                        :value="item.key"
                        class="border-b-2 border-transparent py-3.5 text-xs text-muted-foreground transition-colors data-[state=active]:border-primary data-[state=active]:font-semibold data-[state=active]:text-primary"
                        >{{ item.label
                        }}<span
                            v-if="
                                item.key === 'dispositions' &&
                                letter.dispositions.length
                            "
                            class="ml-1.5 rounded bg-secondary px-1.5 text-[10px]"
                            >{{ letter.dispositions.length }}</span
                        ></TabsTrigger
                    ></TabsList
                ><TabsContent value="letter" class="outline-none"
                    ><div class="space-y-6 p-5 md:p-7">
                        <dl
                            class="grid grid-cols-[100px_1fr] gap-x-3 gap-y-3 text-[11px]"
                        >
                            <dt class="text-muted-foreground">Tanggal surat</dt>
                            <dd>{{ date(letter.letter_date) }}</dd>
                            <template
                                v-for="registration in letter.registrations"
                                :key="registration.agenda_number"
                                ><dt class="text-muted-foreground">
                                    Nomor agenda
                                </dt>
                                <dd>{{ registration.agenda_number }}</dd>
                                <dt class="text-muted-foreground">Diterima</dt>
                                <dd>
                                    {{ date(registration.received_at, true) }}
                                </dd></template
                            ><template
                                v-for="delivery in letter.deliveries"
                                :key="delivery.id"
                                ><dt class="text-muted-foreground">
                                    {{
                                        delivery.kind === "direct"
                                            ? "Kepada"
                                            : delivery.kind === "disposition"
                                              ? "Tujuan disposisi"
                                              : "Diteruskan ke"
                                    }}
                                </dt>
                                <dd>
                                    <span
                                        v-for="(
                                            recipient, index
                                        ) in delivery.recipients"
                                        :key="recipient.user_id"
                                        >{{ index ? ", " : ""
                                        }}{{ recipient.recipient_snapshot.name
                                        }}<span
                                            v-if="recipient.role === 'cc'"
                                            class="text-muted-foreground"
                                        >
                                            (tembusan)</span
                                        ></span
                                    >
                                    <p
                                        v-if="delivery.note"
                                        class="mt-2 whitespace-pre-wrap rounded-md bg-secondary p-3 leading-5"
                                    >
                                        {{ delivery.note }}
                                    </p>
                                </dd></template
                            >
                        </dl>
                        <div class="border-t pt-6">
                            <div
                                v-if="letter.body"
                                class="whitespace-pre-wrap text-[13px] leading-7"
                            >
                                {{ letter.body }}
                            </div>
                            <p v-else class="text-xs text-muted-foreground">
                                Informasi surat tersedia pada dokumen terlampir.
                            </p>
                        </div>
                        <div
                            v-if="letter.attachments.length"
                            class="border-t pt-5"
                        >
                            <p
                                class="mb-3 flex items-center gap-2 text-xs font-medium"
                            >
                                <Paperclip class="size-3.5" />Lampiran<span
                                    class="text-muted-foreground"
                                    >({{ letter.attachments.length }})</span
                                >
                            </p>
                            <div class="space-y-2">
                                <div
                                    v-for="attachment in letter.attachments"
                                    :key="attachment.uuid"
                                    class="flex items-center gap-3 rounded-lg border p-3"
                                >
                                    <span
                                        class="flex size-10 shrink-0 items-center justify-center rounded bg-accent text-primary"
                                        ><FileText class="size-5" /></span
                                    ><button
                                        class="min-w-0 flex-1 text-left"
                                        @click="emit('preview', attachment)"
                                    >
                                        <span
                                            class="block truncate text-xs font-medium"
                                            >{{
                                                attachment.original_name
                                            }}</span
                                        ><span
                                            class="mt-1 block text-[10px] text-muted-foreground"
                                            >{{ fileSize(attachment.size)
                                            }}<span
                                                v-if="
                                                    attachment.mime ===
                                                    'application/pdf'
                                                "
                                            >
                                                · Klik untuk pratinjau</span
                                            ></span
                                        ></button
                                    ><a
                                        :href="`/attachments/${attachment.uuid}`"
                                        class="icon-button"
                                        :aria-label="`Unduh ${attachment.original_name}`"
                                        ><Download class="size-4"
                                    /></a>
                                </div>
                            </div>
                        </div>
                        <div
                            v-if="letter.can.reply || letter.can.forward"
                            class="flex flex-wrap gap-2 border-t pt-5"
                        >
                            <Button
                                v-if="letter.can.reply"
                                variant="outline"
                                @click="emit('reply')"
                                ><Reply class="size-3.5" />Balas surat</Button
                            ><Button
                                v-if="letter.can.forward"
                                variant="outline"
                                @click="emit('forward')"
                                ><Forward class="size-3.5" />Teruskan</Button
                            >
                        </div>
                    </div></TabsContent
                ><TabsContent
                    value="dispositions"
                    class="p-5 outline-none md:p-7"
                    ><div
                        v-if="!letter.dispositions.length"
                        class="empty-state"
                    >
                        <ClipboardList
                            class="mb-4 size-8 text-muted-foreground/60"
                        />
                        <p class="text-sm font-medium">
                            Belum ada disposisi untuk Anda
                        </p>
                        <p
                            class="mt-2 max-w-xs text-xs leading-6 text-muted-foreground"
                        >
                            Penugasan yang terkait dengan akun Anda akan
                            ditampilkan di sini.
                        </p>
                        <Button
                            v-if="letter.can.disposition"
                            class="mt-5"
                            size="sm"
                            @click="emit('disposition', null)"
                            >Buat disposisi</Button
                        >
                    </div>
                    <div v-else class="space-y-6">
                        <section
                            v-for="disposition in letter.dispositions"
                            :key="disposition.id"
                        >
                            <div
                                class="mb-4 flex items-start justify-between gap-3"
                            >
                                <div>
                                    <p class="text-xs font-semibold">
                                        {{ disposition.creator_snapshot.name }}
                                    </p>
                                    <p
                                        class="mt-1 text-[10px] text-muted-foreground"
                                    >
                                        {{
                                            date(disposition.issued_at, true)
                                        }}
                                        · Tingkat {{ disposition.depth }}
                                    </p>
                                </div>
                                <a
                                    :href="`/dispositions/${disposition.uuid}/print`"
                                    target="_blank"
                                    rel="noopener"
                                    class="flex items-center gap-1.5 text-[11px] text-muted-foreground hover:text-primary"
                                    ><Printer class="size-3.5" />Cetak</a
                                >
                            </div>
                            <p
                                v-if="disposition.instruction"
                                class="mb-4 rounded-md border-l-2 border-primary bg-secondary/60 p-3 text-xs leading-6 whitespace-pre-wrap"
                            >
                                {{ disposition.instruction }}
                            </p>
                            <div class="space-y-3">
                                <AssignmentCard
                                    v-for="assignment in disposition.recipients"
                                    :key="assignment.id"
                                    :assignment="assignment"
                                    :disposition="disposition"
                                    @delegate="emit('disposition', $event)"
                                />
                            </div>
                        </section></div></TabsContent
                ><TabsContent value="history" class="p-5 outline-none md:p-7"
                    ><p class="section-label mb-6">Aktivitas surat</p>
                    <ol class="ml-2 border-l">
                        <li
                            v-for="activity in letter.activities"
                            :key="activity.id"
                            class="relative pb-7 pl-6"
                        >
                            <span
                                class="absolute top-1 -left-[4.5px] size-2 rounded-full bg-primary ring-4 ring-background"
                            />
                            <p class="text-xs font-medium">
                                {{ activity.action }}
                            </p>
                            <p class="mt-1 text-[11px] text-muted-foreground">
                                {{ activity.actor_snapshot.name }}
                            </p>
                            <p class="mt-1 text-[10px] text-muted-foreground">
                                {{ date(activity.created_at, true) }}
                            </p>
                        </li>
                    </ol>
                    <section
                        v-if="letter.mine && letter.status === 'sent'"
                        class="mt-3 border-t pt-5"
                    >
                        <p class="section-label mb-4">Status baca penerima</p>
                        <div
                            v-for="delivery in letter.deliveries"
                            :key="delivery.id"
                        >
                            <div
                                v-for="recipient in delivery.recipients"
                                :key="recipient.user_id"
                                class="flex items-center justify-between gap-4 border-b py-3 text-xs"
                            >
                                <span>{{
                                    recipient.recipient_snapshot.name
                                }}</span
                                ><span
                                    class="flex items-center gap-1.5 text-[10px] text-muted-foreground"
                                    ><component
                                        :is="
                                            recipient.read_at
                                                ? CheckCheck
                                                : Clock3
                                        "
                                        class="size-3.5"
                                    />{{
                                        recipient.read_at
                                            ? date(recipient.read_at, true)
                                            : "Belum dibaca"
                                    }}</span
                                >
                            </div>
                        </div>
                    </section></TabsContent
                ></TabsRoot
            >
        </div>
    </div>
    <Modal
        v-model:open="deleteOpen"
        title="Hapus draft?"
        description="Draft akan dihapus dari daftar Anda. Riwayat aktivitas tetap disimpan."
        ><div class="flex justify-end gap-2">
            <Button variant="outline" @click="deleteOpen = false">Batal</Button
            ><Button variant="destructive" @click="removeDraft"
                >Hapus draft</Button
            >
        </div></Modal
    >
</template>
