<script setup lang="ts">
import { watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import { Button } from "@/components/ui/button";
import Modal from "@/components/Modal.vue";
import FormErrors from "@/components/FormErrors.vue";
import RecipientPicker from "@/components/RecipientPicker.vue";
import type { Person, LetterDetail } from "@/types";
import { newKey } from "@/lib/format";
const props = defineProps<{
    open: boolean;
    letter: LetterDetail;
    directory: Person[];
}>();
const emit = defineEmits<{ "update:open": [value: boolean] }>();
const form = useForm({
    recipient_ids: [] as number[],
    note: "",
    idempotency_key: newKey(),
});
watch(
    () => props.open,
    (value) => {
        if (value) {
            form.reset();
            form.clearErrors();
            form.idempotency_key = newKey();
        }
    },
);
function submit() {
    form.post(`/letters/${props.letter.uuid}/forward`, {
        onSuccess: () => emit("update:open", false),
    });
}
</script>
<template>
    <Modal
        :open="open"
        title="Teruskan surat"
        description="Penerima mendapat dokumen asli dan pengantar Anda. Catatan disposisi lain tetap privat."
        @update:open="emit('update:open', $event)"
        ><form class="space-y-5" @submit.prevent="submit">
            <p class="rounded-md bg-secondary p-3 text-xs font-medium">
                {{ letter.subject }}
            </p>
            <FormErrors :errors="form.errors" />
            <div class="field">
                <label>Penerima</label
                ><RecipientPicker
                    v-model="form.recipient_ids"
                    :people="directory"
                />
            </div>
            <div class="field">
                <label for="forward-note">Pengantar</label
                ><textarea
                    id="forward-note"
                    v-model="form.note"
                    rows="4"
                    placeholder="Tambahkan pengantar untuk penerima…"
                />
            </div>
            <div class="flex justify-end">
                <Button :disabled="form.processing">{{
                    form.processing ? "Meneruskan…" : "Teruskan surat"
                }}</Button>
            </div>
        </form></Modal
    >
</template>
