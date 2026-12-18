<script setup lang="ts">
import { computed, ref } from "vue";
import { Check, ChevronsUpDown, Search, X } from "@lucide/vue";
import {
    PopoverRoot,
    PopoverTrigger,
    PopoverPortal,
    PopoverContent,
} from "reka-ui";
import type { Person } from "@/types";
const props = withDefaults(
    defineProps<{ modelValue: number[]; people: Person[]; label?: string }>(),
    { label: "Pilih penerima" },
);
const emit = defineEmits<{ "update:modelValue": [ids: number[]] }>();
const search = ref("");
const filtered = computed(() =>
    props.people.filter((person) =>
        `${person.name} ${person.email ?? ""} ${person.unit?.name ?? ""} ${person.positions?.map((position) => `${position.name} ${position.unit?.name ?? ""}`).join(" ") ?? ""}`
            .toLowerCase()
            .includes(search.value.toLowerCase()),
    ),
);
const selected = computed(() =>
    props.people.filter((person) => props.modelValue.includes(person.id)),
);
function toggle(id: number) {
    emit(
        "update:modelValue",
        props.modelValue.includes(id)
            ? props.modelValue.filter((value) => value !== id)
            : [...props.modelValue, id],
    );
}
</script>
<template>
    <div class="space-y-2">
        <PopoverRoot
            ><PopoverTrigger
                :aria-label="label"
                class="flex min-h-10 w-full items-center justify-between rounded-xl border px-3 py-2 text-left text-sm"
                ><span class="text-muted-foreground">{{
                    modelValue.length
                        ? `${modelValue.length} penerima dipilih`
                        : label
                }}</span
                ><ChevronsUpDown
                    class="size-3.5 text-muted-foreground" /></PopoverTrigger
            ><PopoverPortal
                ><PopoverContent
                    align="start"
                    :side-offset="5"
                    class="z-[80] w-[min(400px,85vw)] rounded-lg border bg-popover p-2 text-popover-foreground shadow-lg"
                    ><div class="relative mb-2">
                        <Search
                            class="absolute top-3 left-3 size-4 text-muted-foreground"
                        /><input
                            v-model="search"
                            class="w-full pl-9"
                            placeholder="Cari nama, jabatan, atau email…"
                            aria-label="Cari penerima"
                        />
                    </div>
                    <div class="max-h-60 overflow-y-auto">
                        <button
                            v-for="person in filtered"
                            :key="person.id"
                            type="button"
                            :aria-pressed="modelValue.includes(person.id)"
                            class="flex w-full items-center gap-3 rounded-md px-2 py-2.5 text-left hover:bg-secondary"
                            @click="toggle(person.id)"
                        >
                            <span
                                class="flex size-4 shrink-0 items-center justify-center rounded border"
                                :class="
                                    modelValue.includes(person.id) &&
                                    'border-primary bg-primary text-primary-foreground'
                                "
                                ><Check
                                    v-if="modelValue.includes(person.id)"
                                    class="size-3" /></span
                            ><span class="min-w-0"
                                ><span
                                    class="block text-xs font-medium break-words"
                                    >{{ person.name }}</span
                                ><span
                                    class="block truncate text-[11px] text-muted-foreground"
                                    >{{ person.email }}</span
                                ><span
                                    v-if="person.positions?.length"
                                    class="block text-[11px] text-primary"
                                    >{{
                                        person.positions
                                            .map((position) => position.name)
                                            .join(", ")
                                    }}</span
                                ><span
                                    v-if="person.unit"
                                    class="block text-[11px] text-muted-foreground"
                                    >{{ person.unit.name }}</span
                                ></span
                            >
                        </button>
                        <p
                            v-if="!filtered.length"
                            class="p-5 text-center text-xs text-muted-foreground"
                        >
                            Tidak ada pengguna yang sesuai.
                        </p>
                    </div></PopoverContent
                ></PopoverPortal
            ></PopoverRoot
        >
        <div v-if="selected.length" class="flex flex-wrap gap-1.5">
            <span
                v-for="person in selected"
                :key="person.id"
                class="inline-flex max-w-full items-center gap-2 rounded-lg bg-secondary py-2 pl-3 text-xs"
                ><span class="min-w-0 break-words">{{ person.name }}</span
                ><button
                    type="button"
                    class="shrink-0 px-1.5"
                    :aria-label="`Hapus ${person.name}`"
                    @click="toggle(person.id)"
                >
                    <X class="size-3" /></button
            ></span>
        </div>
    </div>
</template>
