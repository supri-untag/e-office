<script setup lang="ts">
defineProps<{ errors: Record<string, string | string[] | undefined> }>();
</script>
<template>
    <div
        v-if="Object.keys(errors).length"
        role="alert"
        class="rounded-md border border-destructive/25 bg-destructive/5 px-4 py-3 text-xs text-destructive"
    >
        <p v-for="(message, key) in errors" :key="key" class="py-0.5">
            {{ Array.isArray(message) ? message.join(" ") : message }}
        </p>
    </div>
</template>
