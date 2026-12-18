<script setup lang="ts">
import { computed, ref } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import {
    Clock3,
    CornerDownRight,
    Paperclip,
    Check,
    RotateCcw,
} from "@lucide/vue";
import { Button } from "@/components/ui/button";
import FormErrors from "@/components/FormErrors.vue";
import Modal from "@/components/Modal.vue";
import type { Assignment, Disposition, SharedProps } from "@/types";
import { statusLabels } from "@/types";
import { date, overdue } from "@/lib/format";
const props = defineProps<{
    assignment: Assignment;
    disposition: Disposition;
}>();
const emit = defineEmits<{ delegate: [id: number] }>();
const user = usePage<SharedProps>().props.auth.user!;
const mine = computed(() => props.assignment.user_id === user.id),
    creator = computed(() => props.disposition.created_by === user.id);
const reasonOpen = ref(false),
    pendingAction = ref("revise");
const form = useForm({ action: "", body: "", attachments: [] as File[] });
function perform(action: string) {
    form.action = action;
    form.post(`/disposition-recipients/${props.assignment.id}/response`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            reasonOpen.value = false;
        },
    });
}
function reason(action: string) {
    pendingAction.value = action;
    reasonOpen.value = true;
}
</script>
<template>
    <div class="rounded-lg border bg-background p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold">
                    {{ assignment.recipient_snapshot.name }}
                </p>
                <p class="mt-1 text-[10px] text-muted-foreground">
                    {{ assignment.recipient_snapshot.unit }}
                </p>
            </div>
            <span
                class="status-badge"
                :class="
                    assignment.status === 'completed'
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300'
                        : ['revision', 'submitted'].includes(assignment.status)
                          ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200'
                          : ''
                "
                >{{ statusLabels[assignment.status] }}</span
            >
        </div>
        <div class="mt-3 flex flex-wrap gap-1.5">
            <span
                v-for="action in assignment.actions"
                :key="action.id"
                class="rounded bg-secondary px-2 py-1 text-[10px]"
                >{{ action.name }}</span
            >
        </div>
        <p
            v-if="assignment.instruction"
            class="mt-3 whitespace-pre-wrap text-xs leading-6"
        >
            {{ assignment.instruction }}
        </p>
        <p
            v-if="assignment.due_at"
            class="mt-3 flex items-center gap-1.5 text-[10px]"
            :class="
                overdue(assignment)
                    ? 'font-medium text-destructive'
                    : 'text-muted-foreground'
            "
        >
            <Clock3 class="size-3" />{{
                overdue(assignment) ? "Lewat tenggat · " : "Tenggat · "
            }}{{ date(assignment.due_at) }}
        </p>
        <div
            v-if="assignment.responses.length"
            class="mt-4 space-y-3 border-t pt-4"
        >
            <div
                v-for="response in assignment.responses"
                :key="response.id"
                class="rounded-md bg-secondary/60 p-3"
            >
                <div
                    class="mb-2 flex justify-between gap-2 text-[10px] text-muted-foreground"
                >
                    <span>{{
                        response.review_status === "cancelled"
                            ? "Alasan pembatalan"
                            : "Laporan tindak lanjut"
                    }}</span
                    ><span>{{ date(response.created_at, true) }}</span>
                </div>
                <p class="whitespace-pre-wrap text-xs leading-6">
                    {{ response.body }}
                </p>
                <a
                    v-for="file in response.attachments"
                    :key="file.uuid"
                    :href="`/attachments/${file.uuid}`"
                    class="mt-2 flex items-center gap-1.5 text-xs text-primary"
                    ><Paperclip class="size-3" />{{ file.original_name }}</a
                >
                <p
                    v-if="response.review_note"
                    class="mt-3 border-t pt-3 text-xs"
                >
                    <b>Catatan peninjauan:</b> {{ response.review_note }}
                </p>
            </div>
        </div>
        <FormErrors class="mt-3" :errors="form.errors" />
        <div
            v-if="mine && assignment.status === 'in_progress'"
            class="mt-4 space-y-3 border-t pt-4"
        >
            <label :for="`report-${assignment.id}`">Hasil tindak lanjut</label
            ><textarea
                :id="`report-${assignment.id}`"
                v-model="form.body"
                rows="3"
                class="mt-2 w-full"
                placeholder="Jelaskan hasil pelaksanaan dan dokumen yang dihasilkan…"
            /><label
                class="flex cursor-pointer items-center gap-2 text-xs text-muted-foreground"
                ><Paperclip class="size-3.5" />{{
                    form.attachments.length
                        ? `${form.attachments.length} berkas dipilih`
                        : "Lampirkan hasil (opsional)"
                }}<input
                    type="file"
                    multiple
                    accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png"
                    class="sr-only"
                    @change="
                        (event) =>
                            (form.attachments = Array.from(
                                (event.target as HTMLInputElement).files ?? [],
                            ))
                    " /></label
            ><Button
                size="sm"
                :disabled="form.processing || !form.body.trim()"
                @click="perform('submit')"
                >{{
                    form.processing ? "Mengirim…" : "Kirim laporan hasil"
                }}</Button
            >
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <Button
                v-if="
                    mine &&
                    ['pending', 'read', 'revision'].includes(assignment.status)
                "
                size="sm"
                :disabled="form.processing"
                @click="perform('start')"
                >{{
                    assignment.status === "revision"
                        ? "Mulai perbaikan"
                        : "Mulai proses"
                }}</Button
            ><template v-if="creator && assignment.status === 'submitted'"
                ><Button
                    size="sm"
                    :disabled="form.processing"
                    @click="perform('approve')"
                    ><Check class="size-3.5" />Setujui hasil</Button
                ><Button size="sm" variant="outline" @click="reason('revise')"
                    ><RotateCcw class="size-3.5" />Kembalikan</Button
                ></template
            ><Button
                v-if="
                    mine &&
                    !['completed', 'cancelled'].includes(assignment.status) &&
                    user.permissions.includes('dispositions.delegate')
                "
                variant="outline"
                size="sm"
                @click="emit('delegate', assignment.id)"
                ><CornerDownRight class="size-3.5" />Disposisi lanjutan</Button
            ><button
                v-if="
                    creator &&
                    !['completed', 'cancelled'].includes(assignment.status)
                "
                class="ml-auto text-[10px] text-muted-foreground underline"
                @click="reason('cancel')"
            >
                Batalkan tugas
            </button>
        </div>
    </div>
    <Modal
        v-model:open="reasonOpen"
        :title="
            pendingAction === 'cancel'
                ? 'Batalkan penugasan'
                : 'Kembalikan untuk perbaikan'
        "
        description="Tuliskan alasan yang dapat dibaca penerima disposisi."
        ><form class="space-y-4" @submit.prevent="perform(pendingAction)">
            <FormErrors :errors="form.errors" /><label for="review-note"
                >Catatan / alasan</label
            ><textarea
                id="review-note"
                v-model="form.body"
                required
                class="w-full"
                rows="4"
            />
            <div class="flex justify-end">
                <Button :disabled="form.processing">Simpan keputusan</Button>
            </div>
        </form></Modal
    >
</template>
