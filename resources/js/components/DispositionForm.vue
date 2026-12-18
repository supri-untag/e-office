<script setup lang="ts">
import { ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import { ClipboardList } from "@lucide/vue";
import { Button } from "@/components/ui/button";
import Modal from "@/components/Modal.vue";
import FormErrors from "@/components/FormErrors.vue";
import RecipientPicker from "@/components/RecipientPicker.vue";
import type { Action, LetterDetail, Person, Position } from "@/types";
import { newKey } from "@/lib/format";
const props = defineProps<{
    open: boolean;
    letter: LetterDetail;
    directory: Person[];
    positions: Position[];
    actions: Action[];
    parentId: number | null;
}>();
const emit = defineEmits<{ "update:open": [value: boolean] }>();
const selected = ref<number[]>([]),
    positionError = ref("");
const form = useForm({
    idempotency_key: newKey(),
    parent_recipient_id: null as number | null,
    instruction: "",
    recipients: [] as {
        user_id: number;
        actions: number[];
        instruction: string;
        due_at: string;
    }[],
});
watch(
    () => props.open,
    (value) => {
        if (value) {
            form.reset();
            form.clearErrors();
            form.idempotency_key = newKey();
            form.parent_recipient_id = props.parentId;
            selected.value = [];
            positionError.value = "";
        }
    },
);
watch(selected, (ids) => {
    form.recipients = ids.map(
        (id) =>
            form.recipients.find((recipient) => recipient.user_id === id) ?? {
                user_id: id,
                actions: [],
                instruction: "",
                due_at: "",
            },
    );
});
function choosePosition(event: Event) {
    const input = event.target as HTMLSelectElement,
        position = props.positions.find(
            (position) => position.id === Number(input.value),
        );
    input.value = "";
    positionError.value = "";
    if (!position) return;
    if (position.assignments.length !== 1) {
        positionError.value =
            "Jabatan belum memiliki satu pemegang aktif. Pilih pengguna langsung.";
        return;
    }
    const id = position.assignments[0].user_id;
    if (!selected.value.includes(id)) selected.value = [...selected.value, id];
}
function submit() {
    form.post(`/letters/${props.letter.uuid}/dispositions`, {
        onSuccess: () => emit("update:open", false),
    });
}
</script>
<template>
    <Modal
        :open="open"
        :title="parentId ? 'Disposisi lanjutan' : 'Buat disposisi'"
        description="Tetapkan penerima, tindakan, dan instruksi untuk setiap penugasan."
        wide
        @update:open="emit('update:open', $event)"
        ><form class="space-y-5" @submit.prevent="submit">
            <div class="rounded-md border bg-secondary/40 p-4">
                <p class="section-label">Surat yang didisposisikan</p>
                <p class="mt-2 text-sm font-semibold">{{ letter.subject }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ letter.number || "Tanpa nomor" }} ·
                    {{ letter.sender_snapshot.name }}
                </p>
            </div>
            <FormErrors :errors="form.errors" />
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="field">
                    <label>Kepada pengguna</label
                    ><RecipientPicker v-model="selected" :people="directory" />
                </div>
                <div class="field">
                    <label for="disposition-position">Atau pilih jabatan</label
                    ><select id="disposition-position" @change="choosePosition">
                        <option value="">Pilih jabatan…</option>
                        <option
                            v-for="position in positions"
                            :key="position.id"
                            :value="position.id"
                        >
                            {{ position.name }}
                        </option>
                    </select>
                    <p v-if="positionError" class="field-error">
                        {{ positionError }}
                    </p>
                </div>
            </div>
            <div class="field">
                <label for="instruction">Catatan umum</label
                ><textarea
                    id="instruction"
                    v-model="form.instruction"
                    rows="3"
                    placeholder="Instruksi umum untuk seluruh penerima…"
                />
            </div>
            <div
                v-for="(recipient, index) in form.recipients"
                :key="recipient.user_id"
                class="surface p-4"
            >
                <p class="mb-4 text-sm font-semibold">
                    <span class="mr-2 text-muted-foreground">{{
                        String(index + 1).padStart(2, "0")
                    }}</span
                    >{{
                        directory.find(
                            (person) => person.id === recipient.user_id,
                        )?.name
                    }}
                </p>
                <p class="mb-3 text-xs font-medium">
                    Untuk / tindakan <span class="text-primary">*</span>
                </p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label
                        v-for="action in actions"
                        :key="action.id"
                        class="flex items-center gap-2.5 text-xs font-normal"
                        ><input
                            v-model="recipient.actions"
                            type="checkbox"
                            :value="action.id"
                        />{{ action.name }}</label
                    >
                </div>
                <div class="mt-5 grid gap-4 sm:grid-cols-[1fr_180px]">
                    <div class="field">
                        <label :for="`instruction-${index}`"
                            >Instruksi khusus</label
                        ><textarea
                            :id="`instruction-${index}`"
                            v-model="recipient.instruction"
                            rows="2"
                            placeholder="Wajib jika memilih Lainnya"
                        />
                    </div>
                    <div class="field">
                        <label :for="`due-${index}`">Tenggat (opsional)</label
                        ><input
                            :id="`due-${index}`"
                            v-model="recipient.due_at"
                            type="date"
                        />
                        <p class="text-[10px] text-muted-foreground">
                            Batas akhir pukul 23.59 WIB.
                        </p>
                    </div>
                </div>
            </div>
            <p
                v-if="!form.recipients.length"
                class="rounded-md border border-dashed p-6 text-center text-xs text-muted-foreground"
            >
                Pilih penerima untuk menetapkan tindakan disposisi.
            </p>
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t pt-4"
            >
                <span class="text-[10px] text-muted-foreground">{{
                    parentId
                        ? "Tugas induk tetap perlu diselesaikan."
                        : "Otorisasi dicatat menggunakan akun dan waktu sistem."
                }}</span
                ><Button :disabled="form.processing || !form.recipients.length"
                    ><ClipboardList class="size-4" />{{
                        form.processing ? "Mengirim…" : "Kirim disposisi"
                    }}</Button
                >
            </div>
        </form></Modal
    >
</template>
