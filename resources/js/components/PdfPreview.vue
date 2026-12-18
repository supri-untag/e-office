<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from "vue";
import { ChevronLeft, ChevronRight, LoaderCircle, Download } from "@lucide/vue";
import Modal from "@/components/Modal.vue";
import type { Attachment } from "@/types";
import type {
    PDFDocumentProxy,
    PDFDocumentLoadingTask,
    RenderTask,
} from "pdfjs-dist";
const props = defineProps<{ open: boolean; attachment: Attachment | null }>();
defineEmits<{ "update:open": [value: boolean] }>();
const canvas = ref<HTMLCanvasElement>(),
    loading = ref(false),
    error = ref(""),
    current = ref(1),
    total = ref(1);
let loadingTask: PDFDocumentLoadingTask | undefined;
let document: PDFDocumentProxy | undefined,
    task: RenderTask | undefined,
    generation = 0;
async function render() {
    if (!document) return;
    loading.value = true;
    try {
        const page = await document.getPage(current.value);
        await nextTick();
        if (!canvas.value) return;
        task?.cancel();
        const viewport = page.getViewport({
            scale: Math.min(
                1.6,
                Math.min(window.innerWidth - 100, 660) /
                    page.getViewport({ scale: 1 }).width,
            ),
        });
        const ratio = window.devicePixelRatio || 1;
        canvas.value.width = viewport.width * ratio;
        canvas.value.height = viewport.height * ratio;
        canvas.value.style.width = `${viewport.width}px`;
        canvas.value.style.height = `${viewport.height}px`;
        task = page.render({
            canvas: canvas.value,
            viewport,
            transform: ratio !== 1 ? [ratio, 0, 0, ratio, 0, 0] : undefined,
        });
        await task.promise;
    } catch (exception) {
        if ((exception as Error).name !== "RenderingCancelledException")
            error.value =
                "Pratinjau tidak tersedia. Anda tetap dapat mengunduh dokumen.";
    } finally {
        loading.value = false;
    }
}
watch(
    () => [props.open, props.attachment?.uuid],
    async () => {
        const requestGeneration = ++generation;
        task?.cancel();
        await loadingTask?.destroy();
        document = undefined;
        if (
            !props.open ||
            !props.attachment ||
            props.attachment.mime !== "application/pdf"
        )
            return;
        current.value = 1;
        error.value = "";
        loading.value = true;
        try {
            const pdfjs = await import("pdfjs-dist");
            pdfjs.GlobalWorkerOptions.workerSrc = (
                await import("pdfjs-dist/build/pdf.worker.min.mjs?url")
            ).default;
            loadingTask = pdfjs.getDocument({
                url: `/attachments/${props.attachment.uuid}?preview=1`,
                enableXfa: false,
            });
            const loaded = await loadingTask.promise;
            if (requestGeneration !== generation) {
                await loaded.cleanup();
                return;
            }
            document = loaded;
            total.value = loaded.numPages;
            await render();
        } catch {
            error.value =
                "Dokumen gagal dimuat. Periksa akses dan coba kembali.";
            loading.value = false;
        }
    },
    { immediate: true },
);
watch(current, render);
onBeforeUnmount(() => {
    generation++;
    task?.cancel();
    void loadingTask?.destroy();
});
</script>
<template>
    <Modal
        :open="open"
        :title="attachment?.original_name ?? 'Pratinjau dokumen'"
        description="Dokumen diakses melalui akun Anda."
        wide
        @update:open="$emit('update:open', $event)"
        ><div v-if="attachment" class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div
                    v-if="attachment.mime === 'application/pdf'"
                    class="flex items-center gap-3 text-xs"
                >
                    <button
                        class="icon-button"
                        :disabled="current <= 1 || loading"
                        aria-label="Halaman sebelumnya"
                        @click="current--"
                    >
                        <ChevronLeft class="size-4" /></button
                    ><span>{{ current }} / {{ total }}</span
                    ><button
                        class="icon-button"
                        :disabled="current >= total || loading"
                        aria-label="Halaman berikutnya"
                        @click="current++"
                    >
                        <ChevronRight class="size-4" />
                    </button>
                </div>
                <a
                    :href="`/attachments/${attachment.uuid}`"
                    class="ml-auto flex items-center gap-2 text-xs text-primary"
                    ><Download class="size-4" />Unduh</a
                >
            </div>
            <p
                v-if="error"
                role="alert"
                class="rounded-md bg-secondary p-4 text-sm"
            >
                {{ error }}
            </p>
            <div
                class="relative flex min-h-40 justify-center overflow-auto rounded-md bg-secondary p-2"
            >
                <div
                    v-if="loading"
                    class="absolute inset-0 z-10 flex items-center justify-center bg-background/70"
                >
                    <LoaderCircle class="size-6 animate-spin text-primary" />
                </div>
                <canvas
                    v-if="attachment.mime === 'application/pdf'"
                    ref="canvas"
                    class="h-auto max-w-full shadow-sm"
                /><img
                    v-else-if="attachment.mime.startsWith('image/')"
                    :src="`/attachments/${attachment.uuid}?preview=1`"
                    :alt="attachment.original_name"
                    class="max-h-[65vh] max-w-full object-contain"
                />
                <p v-else class="self-center p-6 text-sm text-muted-foreground">
                    Unduh dokumen ini untuk membukanya.
                </p>
            </div>
        </div></Modal
    >
</template>
