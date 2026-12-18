<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import { Send, Save, Paperclip, X, LoaderCircle } from "@lucide/vue";
import { Button } from "@/components/ui/button";
import Modal from "@/components/Modal.vue";
import RecipientPicker from "@/components/RecipientPicker.vue";
import FormErrors from "@/components/FormErrors.vue";
import type { LetterDetail, Person, Position } from "@/types";
import { fileSize, newKey } from "@/lib/format";
const props = defineProps<{
    open: boolean;
    categories: { id: number; name: string }[];
    directory: Person[];
    positions: Position[];
    draft?: LetterDetail | null;
    reply?: LetterDetail | null;
}>();
const emit = defineEmits<{ "update:open": [value: boolean] }>();
const confirmSend = ref(false),
    ccOpen = ref(false);
const positionError = ref("");
const form = useForm({
    subject: "",
    body: "",
    number: "",
    letter_date: "",
    category: "Umum",
    priority: "normal",
    confidentiality: "biasa",
    recipient_ids: [] as number[],
    cc_ids: [] as number[],
    position_ids: [] as number[],
    attachments: [] as File[],
    intent: "draft",
    idempotency_key: newKey(),
    reply_to_uuid: null as string | null,
});
function positionHolder(id: number): number | undefined {
    const position = props.positions.find((position) => position.id === id);
    return position?.assignments.length === 1
        ? position.assignments[0].user_id
        : undefined;
}
const selectedRecipientIds = computed({
    get: () => [
        ...new Set([
            ...form.recipient_ids,
            ...form.position_ids.flatMap((id) => {
                const holder = positionHolder(id);
                return holder === undefined ? [] : [holder];
            }),
        ]),
    ],
    set: (ids: number[]) => {
        form.position_ids = form.position_ids.filter((id) => {
            const holder = positionHolder(id);
            return holder === undefined || ids.includes(holder);
        });
        const positionHolders = form.position_ids.map(positionHolder);
        form.recipient_ids = ids.filter((id) => !positionHolders.includes(id));
    },
});
const selectedPeople = computed(() =>
    props.directory.filter((person) =>
        selectedRecipientIds.value.includes(person.id),
    ),
);
function choosePosition(event: Event) {
    const select = event.target as HTMLSelectElement;
    const id = Number(select.value);
    select.value = "";
    positionError.value = "";
    if (!id) return;
    const holder = positionHolder(id);
    if (
        holder === undefined ||
        !props.directory.some((person) => person.id === holder)
    ) {
        positionError.value =
            "Jabatan ini belum memiliki satu pemegang aktif. Pilih penerima melalui nama.";
        return;
    }
    if (!form.position_ids.includes(id)) form.position_ids.push(id);
    form.recipient_ids = form.recipient_ids.filter(
        (recipientId) => recipientId !== holder,
    );
}
watch(
    () => props.open,
    (open) => {
        if (!open) return;
        form.reset();
        form.clearErrors();
        positionError.value = "";
        form.idempotency_key = newKey();
        if (props.draft) {
            const draft = props.draft;
            Object.assign(form, {
                subject: draft.subject,
                body: draft.body ?? "",
                number: draft.number ?? "",
                letter_date: draft.letter_date?.slice(0, 10) ?? "",
                category: draft.category,
                priority: draft.priority,
                confidentiality: draft.confidentiality,
                recipient_ids: [
                    ...(draft.draft_recipients?.recipient_ids ?? []),
                ],
                cc_ids: [...(draft.draft_recipients?.cc_ids ?? [])],
                position_ids: [...(draft.draft_recipients?.position_ids ?? [])],
                idempotency_key: draft.idempotency_key,
            });
        } else if (props.reply) {
            form.subject = `Re: ${props.reply.subject}`;
            form.recipient_ids = [props.reply.sender_id];
            form.reply_to_uuid = props.reply.uuid;
        }
        ccOpen.value = form.cc_ids.length > 0;
    },
);
function chooseFiles(event: Event) {
    const files = (event.target as HTMLInputElement).files;
    if (files) form.attachments.push(...Array.from(files));
}
function save(intent: "draft" | "send") {
    form.intent = intent;
    confirmSend.value = false;
    form.post(props.draft ? `/letters/${props.draft.uuid}` : "/letters", {
        forceFormData: true,
        onSuccess: () => emit("update:open", false),
    });
}
</script>
<template>
    <Modal
        :open="open"
        :title="
            draft
                ? 'Lanjutkan draft'
                : reply
                  ? 'Balas surat'
                  : 'Buat surat baru'
        "
        description="Surat dikirim langsung ke penerima yang Anda pilih."
        wide
        @update:open="!form.processing && emit('update:open', $event)"
        ><form class="space-y-5" @submit.prevent="confirmSend = true">
            <FormErrors :errors="form.errors" />
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="field min-w-0">
                    <label>Penerima <span class="text-primary">*</span></label
                    ><RecipientPicker
                        v-model="selectedRecipientIds"
                        :people="directory"
                    />
                </div>
                <div class="field min-w-0">
                    <label id="recipient-position-label"
                        >Jabatan dan unit penerima</label
                    >
                    <div
                        aria-labelledby="recipient-position-label"
                        aria-live="polite"
                        class="min-h-10 space-y-3 rounded-xl border bg-secondary/40 px-3 py-2 text-xs"
                    >
                        <p
                            v-if="!selectedPeople.length"
                            class="text-muted-foreground"
                        >
                            Otomatis mengikuti penerima yang dipilih.
                        </p>
                        <div
                            v-for="person in selectedPeople"
                            :key="person.id"
                            class="space-y-1"
                        >
                            <p
                                v-if="selectedPeople.length > 1"
                                class="font-medium break-words"
                            >
                                {{ person.name }}
                            </p>
                            <template v-if="person.positions?.length">
                                <div
                                    v-for="position in person.positions"
                                    :key="position.id"
                                >
                                    <p class="font-medium text-primary">
                                        {{ position.name }}
                                    </p>
                                    <p class="text-muted-foreground">
                                        {{
                                            position.unit?.name ??
                                            person.unit?.name ??
                                            "Unit belum ditetapkan"
                                        }}
                                    </p>
                                </div>
                            </template>
                            <template v-else>
                                <p class="text-muted-foreground">
                                    Belum memiliki jabatan
                                </p>
                                <p class="text-muted-foreground">
                                    {{
                                        person.unit?.name ??
                                        "Unit belum ditetapkan"
                                    }}
                                </p>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
            <details class="space-y-2 text-xs">
                <summary class="w-fit cursor-pointer text-primary">
                    Pilih penerima melalui jabatan
                </summary>
                <div class="field">
                    <label for="destination-position">Tujuan jabatan</label>
                    <select id="destination-position" @change="choosePosition">
                        <option value="">Pilih jabatan…</option>
                        <option
                            v-for="position in positions"
                            :key="position.id"
                            :value="position.id"
                        >
                            {{ position.name }}
                        </option>
                    </select>
                    <p
                        v-if="positionError"
                        role="alert"
                        class="text-destructive"
                    >
                        {{ positionError }}
                    </p>
                </div>
            </details>
            <div v-if="form.position_ids.length" class="flex flex-wrap gap-2">
                <span
                    v-for="id in form.position_ids"
                    :key="id"
                    class="flex items-center gap-2 rounded bg-accent px-2 py-1 text-xs text-primary"
                    >{{ positions.find((p) => p.id === id)?.name
                    }}<button
                        type="button"
                        aria-label="Hapus jabatan"
                        @click="
                            form.position_ids = form.position_ids.filter(
                                (value) => value !== id,
                            )
                        "
                    >
                        <X class="size-3" /></button
                ></span>
            </div>
            <button
                v-if="!ccOpen"
                type="button"
                class="text-xs text-primary"
                @click="ccOpen = true"
            >
                + Tambahkan tembusan
            </button>
            <div v-if="ccOpen" class="field">
                <label
                    >Tembusan
                    <span class="font-normal text-muted-foreground"
                        >(informasi, bukan penugasan)</span
                    ></label
                ><RecipientPicker
                    v-model="form.cc_ids"
                    :people="directory"
                    label="Pilih penerima tembusan"
                />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="number"
                        >Nomor surat
                        <span class="font-normal text-muted-foreground"
                            >(opsional)</span
                        ></label
                    ><input
                        id="number"
                        v-model="form.number"
                        placeholder="Nomor sesuai dokumen"
                        maxlength="255"
                    />
                </div>
                <div class="field">
                    <label for="letter-date">Tanggal surat</label
                    ><input
                        id="letter-date"
                        v-model="form.letter_date"
                        type="date"
                    />
                </div>
            </div>
            <div class="field">
                <label for="subject"
                    >Perihal <span class="text-primary">*</span></label
                ><input
                    id="subject"
                    v-model="form.subject"
                    required
                    maxlength="255"
                    placeholder="Tuliskan perihal surat"
                />
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div class="field">
                    <label for="category">Kategori</label
                    ><select id="category" v-model="form.category">
                        <option
                            v-for="category in categories"
                            :key="category.id"
                            :value="category.name"
                        >
                            {{ category.name }}
                        </option>
                    </select>
                </div>
                <div class="field">
                    <label for="priority">Prioritas</label
                    ><select id="priority" v-model="form.priority">
                        <option value="normal">Normal</option>
                        <option value="penting">Penting</option>
                        <option value="segera">Segera</option>
                    </select>
                </div>
                <div class="field">
                    <label for="confidentiality">Kerahasiaan</label
                    ><select
                        id="confidentiality"
                        v-model="form.confidentiality"
                    >
                        <option value="biasa">Biasa</option>
                        <option value="terbatas">Terbatas</option>
                        <option value="rahasia">Rahasia</option>
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="body">Isi pengantar</label
                ><textarea
                    id="body"
                    v-model="form.body"
                    rows="7"
                    placeholder="Yth. Bapak/Ibu,&#10;&#10;Tuliskan pengantar dan informasi surat di sini…"
                />
            </div>
            <div class="rounded-md border border-dashed bg-secondary/40 p-4">
                <label class="flex cursor-pointer items-center gap-3"
                    ><span
                        class="flex size-9 items-center justify-center rounded-md border bg-background"
                        ><Paperclip
                            class="size-4 text-muted-foreground" /></span
                    ><span
                        ><span class="block text-xs font-medium"
                            >Tambahkan lampiran</span
                        ><span
                            class="mt-1 block text-[10px] font-normal text-muted-foreground"
                            >PDF, DOCX, XLSX, JPG, PNG · Maks. 20 MB/berkas,
                            total 50 MB</span
                        ></span
                    ><input
                        type="file"
                        multiple
                        accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png"
                        class="sr-only"
                        @change="chooseFiles"
                /></label>
                <div
                    v-for="(file, index) in form.attachments"
                    :key="index"
                    class="mt-3 flex items-center justify-between gap-2 rounded border bg-background px-3 py-2 text-xs"
                >
                    <span class="truncate"
                        >{{ file.name }}
                        <span class="text-muted-foreground"
                            >· {{ fileSize(file.size) }}</span
                        ></span
                    ><button
                        type="button"
                        :aria-label="`Hapus ${file.name}`"
                        @click="form.attachments.splice(index, 1)"
                    >
                        <X class="size-3.5" />
                    </button>
                </div>
                <p
                    v-if="draft?.attachments.length"
                    class="mt-3 text-xs text-muted-foreground"
                >
                    {{ draft.attachments.length }} lampiran tersimpan tetap
                    disertakan.
                </p>
            </div>
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t pt-5"
            >
                <p class="text-[10px] text-muted-foreground">
                    {{
                        form.progress
                            ? `Mengunggah ${form.progress.percentage}%`
                            : "Periksa kembali penerima sebelum mengirim."
                    }}
                </p>
                <div class="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="save('draft')"
                        ><Save class="size-4" />Simpan draft</Button
                    ><Button type="submit" :disabled="form.processing"
                        ><LoaderCircle
                            v-if="form.processing"
                            class="size-4 animate-spin"
                        /><Send v-else class="size-4" />Kirim surat</Button
                    >
                </div>
            </div>
        </form></Modal
    ><Modal
        v-model:open="confirmSend"
        title="Kirim surat ini?"
        description="Surat yang sudah dikirim tidak dapat diedit. Pastikan penerima dan lampiran sudah sesuai."
        ><p class="mb-5 text-sm font-medium">
            {{ form.subject || "Perihal belum diisi" }}
        </p>
        <div class="flex justify-end gap-2">
            <Button variant="outline" @click="confirmSend = false"
                >Periksa kembali</Button
            ><Button @click="save('send')"
                ><Send class="size-4" />Ya, kirim surat</Button
            >
        </div></Modal
    >
</template>
