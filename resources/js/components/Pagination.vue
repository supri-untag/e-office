<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ChevronLeft, ChevronRight } from "@lucide/vue";
import type { Pagination } from "@/types";
defineProps<{ items: Pagination<unknown> }>();
</script>
<template>
    <div
        class="flex items-center justify-between gap-3 px-5 py-3 text-[11px] text-muted-foreground"
    >
        <span
            >{{ items.from ?? 0 }}–{{ items.to ?? 0 }} dari
            {{ items.total }}</span
        >
        <div class="flex items-center gap-2">
            <button
                class="icon-button"
                aria-label="Halaman sebelumnya"
                :disabled="!items.prev_page_url"
                @click="
                    items.prev_page_url &&
                    router.visit(items.prev_page_url, { preserveScroll: true })
                "
            >
                <ChevronLeft class="size-4" /></button
            ><span>{{ items.current_page }} / {{ items.last_page }}</span
            ><button
                class="icon-button"
                aria-label="Halaman berikutnya"
                :disabled="!items.next_page_url"
                @click="
                    items.next_page_url &&
                    router.visit(items.next_page_url, { preserveScroll: true })
                "
            >
                <ChevronRight class="size-4" />
            </button>
        </div>
    </div>
</template>
