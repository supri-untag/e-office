<script setup lang="ts">
import { ref, watch } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
    BookOpen,
    Plus,
    Search,
    ArrowUpRight,
    Users,
    Paperclip,
    FileText,
} from "@lucide/vue";
import AppLayout from "@/layouts/AppLayout.vue";
import Modal from "@/components/Modal.vue";
import FormErrors from "@/components/FormErrors.vue";
import RecipientPicker from "@/components/RecipientPicker.vue";
import PaginationControl from "@/components/Pagination.vue";
import { Button } from "@/components/ui/button";
import type { Letter, Pagination, Person } from "@/types";
import { date, newKey } from "@/lib/format";
interface Registration {
    id: number;
    agenda_number: string;
    received_at: string;
    letter: Letter & { recipients_count: number };
}
const props = defineProps<{
    registrations: Pagination<Registration>;
    directory: Person[];
    filters: { q?: string; year?: number };
}>();
const registrationOpen = ref(false),
    distributeOpen = ref(false),
    selected = ref<Registration | null>(null),
    search = ref(props.filters.q ?? ""),
    year = ref(props.filters.year ?? "");
const form = useForm({
    idempotency_key: newKey(),
    subject: "",
    external_sender: "",
    number: "",
    letter_date: "",
    received_at: new Intl.DateTimeFormat("sv-SE", {
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
        timeZone: "Asia/Jakarta",
    })
        .format(new Date())
        .replace(" ", "T"),
    body: "",
    priority: "normal",
    confidentiality: "biasa",
    attachments: [] as File[],
});
const distribution = useForm({
    idempotency_key: newKey(),
    recipient_ids: [] as number[],
    note: "",
});
function openRegistration() {
    form.reset();
    form.clearErrors();
    form.idempotency_key = newKey();
    registrationOpen.value = true;
}
function register() {
    form.post("/officer/registrations", {
        forceFormData: true,
        onSuccess: () => (registrationOpen.value = false),
    });
}
function openDistribution(registration: Registration) {
    selected.value = registration;
    distribution.reset();
    distribution.clearErrors();
    distribution.idempotency_key = newKey();
    distributeOpen.value = true;
}
function distribute() {
    distribution.post(
        `/officer/registrations/${selected.value!.id}/distribute`,
        { onSuccess: () => (distributeOpen.value = false) },
    );
}
function filter() {
    router.get(
        "/officer/registrations",
        { q: search.value || undefined, year: year.value || undefined },
        { preserveState: true },
    );
}
</script>
<template>
    <Head title="Buku agenda" /><AppLayout title="Buku agenda"
        ><div class="flex-1 overflow-y-auto p-5 md:p-8">
            <div class="mb-7 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="section-label mb-2">Administrasi persuratan</p>
                    <h1 class="page-heading">Buku agenda</h1>
                    <p class="mt-2 text-xs text-muted-foreground">
                        Registrasi surat eksternal dan distribusi dalam unit
                        Anda.
                    </p>
                </div>
                <Button @click="openRegistration"
                    ><Plus class="size-4" />Registrasi surat</Button
                >
            </div>
            <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
                <p class="text-xs text-muted-foreground">
                    <b class="font-semibold text-foreground">{{
                        registrations.total
                    }}</b>
                    surat terdaftar
                </p>
                <form class="flex flex-wrap gap-2" @submit.prevent="filter">
                    <div class="relative">
                        <Search
                            class="absolute top-3 left-3 size-3.5 text-muted-foreground"
                        /><input
                            v-model="search"
                            class="h-9 pl-9 text-xs"
                            aria-label="Cari register"
                            placeholder="Cari agenda atau perihal…"
                        />
                    </div>
                    <input
                        v-model="year"
                        type="number"
                        min="2000"
                        max="2200"
                        class="h-9 w-24 text-xs"
                        aria-label="Tahun agenda"
                        placeholder="Tahun"
                    /><Button variant="outline" size="sm">Cari</Button>
                </form>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No. agenda</th>
                            <th>Surat & pengirim</th>
                            <th>Tanggal terima</th>
                            <th>Distribusi</th>
                            <th class="text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="registration in registrations.data"
                            :key="registration.id"
                        >
                            <td class="whitespace-nowrap font-medium">
                                {{ registration.agenda_number }}
                            </td>
                            <td class="min-w-60 max-w-sm">
                                <Link
                                    :href="`/letters/${registration.letter.uuid}`"
                                    class="block font-medium hover:text-primary"
                                    >{{ registration.letter.subject }}</Link
                                >
                                <p
                                    class="mt-1 text-[11px] text-muted-foreground"
                                >
                                    {{ registration.letter.external_sender }}
                                </p>
                                <p
                                    class="mt-1 text-[10px] text-muted-foreground"
                                >
                                    {{ registration.letter.number }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap text-muted-foreground">
                                {{ date(registration.received_at, true) }}
                            </td>
                            <td>
                                <span class="status-badge">{{
                                    registration.letter.recipients_count
                                        ? `${registration.letter.recipients_count} penerimaan`
                                        : "Belum didistribusikan"
                                }}</span>
                            </td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <Link
                                        :href="`/letters/${registration.letter.uuid}`"
                                        class="icon-button"
                                        aria-label="Lihat surat"
                                        ><ArrowUpRight class="size-4" /></Link
                                    ><Button
                                        variant="outline"
                                        size="sm"
                                        @click="openDistribution(registration)"
                                        >Distribusikan</Button
                                    >
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!registrations.data.length" class="empty-state">
                    <BookOpen class="mb-4 size-8 text-muted-foreground/60" />
                    <p class="text-sm font-medium">Belum ada surat terdaftar</p>
                    <p
                        class="mt-2 max-w-sm text-xs leading-6 text-muted-foreground"
                    >
                        Catat surat dari luar sistem untuk mendapatkan nomor
                        agenda dan mendistribusikannya.
                    </p>
                    <Button
                        variant="outline"
                        class="mt-5"
                        @click="openRegistration"
                        >Registrasi surat pertama</Button
                    >
                </div>
                <PaginationControl :items="registrations" class="border-t" />
            </div>
        </div>
        <Modal
            v-model:open="registrationOpen"
            title="Registrasi surat eksternal"
            description="Nomor agenda dibuat otomatis setelah registrasi berhasil."
            wide
            ><form class="space-y-5" @submit.prevent="register">
                <FormErrors :errors="form.errors" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="field">
                        <label for="external-sender">Asal surat</label
                        ><input
                            id="external-sender"
                            v-model="form.external_sender"
                            required
                            placeholder="Instansi atau nama pengirim"
                        />
                    </div>
                    <div class="field">
                        <label for="external-number">Nomor surat</label
                        ><input
                            id="external-number"
                            v-model="form.number"
                            required
                        />
                    </div>
                    <div class="field">
                        <label for="external-date">Tanggal surat</label
                        ><input
                            id="external-date"
                            v-model="form.letter_date"
                            type="date"
                            required
                        />
                    </div>
                    <div class="field">
                        <label for="received">Waktu terima (WIB)</label
                        ><input
                            id="received"
                            v-model="form.received_at"
                            type="datetime-local"
                            required
                        />
                    </div>
                </div>
                <div class="field">
                    <label for="external-subject">Perihal</label
                    ><input
                        id="external-subject"
                        v-model="form.subject"
                        required
                        maxlength="255"
                    />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="field">
                        <label for="external-priority">Prioritas</label
                        ><select id="external-priority" v-model="form.priority">
                            <option value="normal">Normal</option>
                            <option value="penting">Penting</option>
                            <option value="segera">Segera</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="external-confidentiality">Kerahasiaan</label
                        ><select
                            id="external-confidentiality"
                            v-model="form.confidentiality"
                        >
                            <option value="biasa">Biasa</option>
                            <option value="terbatas">Terbatas</option>
                            <option value="rahasia">Rahasia</option>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="external-body">Catatan registrasi</label
                    ><textarea
                        id="external-body"
                        v-model="form.body"
                        rows="3"
                    />
                </div>
                <div class="field">
                    <label for="external-attachments"
                        >Dokumen surat (wajib)</label
                    ><input
                        id="external-attachments"
                        type="file"
                        required
                        multiple
                        accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png"
                        @change="
                            (event) =>
                                (form.attachments = Array.from(
                                    (event.target as HTMLInputElement).files ??
                                        [],
                                ))
                        "
                    />
                    <p class="text-[10px] text-muted-foreground">
                        Maks. 20 MB per berkas; total 50 MB.
                    </p>
                </div>
                <div class="flex justify-end border-t pt-4">
                    <Button :disabled="form.processing">{{
                        form.processing ? "Menyimpan…" : "Simpan registrasi"
                    }}</Button>
                </div>
            </form></Modal
        ><Modal
            v-model:open="distributeOpen"
            title="Distribusikan surat"
            description="Penerima memperoleh akses ke dokumen asli. Distribusi tidak membuat tugas disposisi."
            ><form class="space-y-5" @submit.prevent="distribute">
                <p class="rounded-md bg-secondary p-3 text-xs font-medium">
                    {{ selected?.letter.subject }}
                </p>
                <FormErrors :errors="distribution.errors" />
                <div class="field">
                    <label>Penerima</label
                    ><RecipientPicker
                        v-model="distribution.recipient_ids"
                        :people="directory"
                    />
                </div>
                <div class="field">
                    <label for="distribution-note">Pengantar</label
                    ><textarea
                        id="distribution-note"
                        v-model="distribution.note"
                        rows="3"
                    />
                </div>
                <div class="flex justify-end">
                    <Button :disabled="distribution.processing">{{
                        distribution.processing ? "Mengirim…" : "Distribusikan"
                    }}</Button>
                </div>
            </form></Modal
        ></AppLayout
    >
</template>
