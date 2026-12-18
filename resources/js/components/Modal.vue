<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
defineProps<{
    open: boolean;
    title: string;
    description?: string;
    wide?: boolean;
}>();
defineEmits<{ "update:open": [value: boolean] }>();
</script>
<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)"
        ><DialogContent
            :class="[
                'max-h-[92dvh] overflow-y-auto rounded-2xl p-0',
                wide ? 'sm:max-w-3xl' : 'sm:max-w-lg',
            ]"
            ><DialogHeader class="border-b px-6 py-5 text-left"
                ><DialogTitle class="text-lg">{{ title }}</DialogTitle
                ><DialogDescription>{{
                    description || "Lengkapi data berikut untuk melanjutkan."
                }}</DialogDescription></DialogHeader
            >
            <div class="px-6 pb-6"><slot /></div></DialogContent
    ></Dialog>
</template>
