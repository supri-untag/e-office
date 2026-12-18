<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import {
    Plus,
    Search,
    Pencil,
    UsersRound,
    ShieldCheck,
    Building2,
} from "@lucide/vue";
import AppLayout from "@/layouts/AppLayout.vue";
import Modal from "@/components/Modal.vue";
import FormErrors from "@/components/FormErrors.vue";
import PaginationControl from "@/components/Pagination.vue";
import { Button } from "@/components/ui/button";
import type { Pagination, Person, Snapshot } from "@/types";
import { date, initials } from "@/lib/format";
interface Named {
    id: number;
    name: string;
}
interface MasterRecord {
    id: number;
    name?: string;
    email?: string;
    unit_id?: number;
    unit?: Named;
    active?: boolean;
    code?: string;
    sort?: number;
    parent_id?: number;
    roles?: Named[];
    permissions?: Named[];
    assignments?: { user_id: number; user: Person; end_at: string | null }[];
    action?: string;
    resource_type?: string;
    resource_id?: number;
    actor_snapshot?: Snapshot;
    created_at?: string;
}
const props = defineProps<{
    section: string;
    records: Pagination<MasterRecord>;
    units: Named[];
    roles: Named[];
    permissions: Named[];
    directory: Person[];
    filters: { q?: string };
}>();
const labels: Record<string, string> = {
    categories: "Klasifikasi surat",
  users: "Pengguna",
    units: "Unit organisasi",
    positions: "Jabatan",
    actions: "Tindakan disposisi",
    roles: "Role & permission",
    audit: "Jejak audit",
};
const descriptions: Record<string, string> = {
    categories: "Kelola kategori surat yang dapat dipilih pengguna.",
  users: "Kelola akun, status aktif, unit, dan peran pengguna.",
    units: "Susun unit kerja dalam organisasi fakultas.",
    positions: "Atur jabatan struktural dan pemegang jabatan aktif.",
    actions: "Kelola pilihan tindakan pada lembar disposisi.",
    roles: "Tentukan kapabilitas setiap peran dalam aplikasi.",
    audit: "Metadata aktivitas tercatat tanpa membuka isi surat pengguna.",
};
const title = computed(() => labels[props.section]),
    modalOpen = ref(false),
    search = ref(props.filters.q ?? "");
const form = useForm({
    id: null as number | null,
    name: "",
    email: "",
    unit_id: null as number | null,
    active: true,
    password: "",
    password_confirmation: "",
    role_ids: [] as number[],
    code: "",
    parent_id: null as number | null,
    user_id: null as number | null,
    sort: 0,
    permission_ids: [] as number[],
});
function edit(record?: MasterRecord) {
    form.reset();
    form.clearErrors();
    if (record)
        Object.assign(form, {
            id: record.id,
            name: record.name ?? "",
            email: record.email ?? "",
            unit_id: record.unit_id ?? null,
            active: record.active ?? true,
            role_ids: record.roles?.map((role) => role.id) ?? [],
            code: record.code ?? "",
            parent_id: record.parent_id ?? null,
            user_id:
                record.assignments?.find((assignment) => !assignment.end_at)
                    ?.user_id ?? null,
            sort: record.sort ?? 0,
            permission_ids:
                record.permissions?.map((permission) => permission.id) ?? [],
        });
    modalOpen.value = true;
}
function save() {
    form.post(`/admin/${props.section}`, {
        onSuccess: () => (modalOpen.value = false),
    });
}
function filter() {
    router.get(
        `/admin/${props.section}`,
        { q: search.value || undefined },
        { preserveState: true },
    );
}
</script>
<template>
    <Head :title="title" /><AppLayout :title="title"
        ><div class="flex-1 overflow-y-auto p-5 md:p-8">
            <div class="mb-7 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="section-label mb-2">
                        {{
                            section === "audit"
                                ? "Akuntabilitas sistem"
                                : "Pengaturan organisasi"
                        }}
                    </p>
                    <h1 class="page-heading">{{ title }}</h1>
                    <p class="mt-2 text-xs text-muted-foreground">
                        {{ descriptions[section] }}
                    </p>
                </div>
                <Button v-if="section !== 'audit'" @click="edit()"
                    ><Plus class="size-4" />Tambah
                    {{
                        section === "users"
                            ? "pengguna"
                            : section === "roles"
                              ? "role"
                              : "data"
                    }}</Button
                >
            </div>
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-muted-foreground">
                    <b class="text-foreground">{{ records.total }}</b> data
                    tercatat
                </p>
                <form class="relative" @submit.prevent="filter">
                    <Search
                        class="absolute top-3 left-3 size-3.5 text-muted-foreground"
                    /><input
                        v-model="search"
                        class="h-9 pl-9 text-xs"
                        :aria-label="`Cari ${title}`"
                        placeholder="Cari data…"
                    />
                </form>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>
                                {{
                                    section === "audit"
                                        ? "Aktivitas"
                                        : section === "users"
                                          ? "Pengguna"
                                          : "Nama"
                                }}
                            </th>
                            <th v-if="section === 'users'">Peran</th>
                            <th>
                                {{
                                    section === "users" ||
                                    section === "positions"
                                        ? "Unit organisasi"
                                        : section === "units" ||
                                            section === "actions"
                                          ? "Kode"
                                          : section === "audit"
                                            ? "Pelaku & waktu"
                                            : section === "categories" ? "Urutan" : "Permission"
                                }}
                            </th>
                            <th v-if="section === 'positions'">
                                Pemegang jabatan
                            </th>
                            <th
                                v-if="
                                    ['users', 'positions', 'actions', 'categories'].includes(
                                        section,
                                    )
                                "
                            >
                                Status
                            </th>
                            <th v-if="section !== 'audit'" class="text-right">
                                Tindakan
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="record in records.data" :key="record.id">
                            <td class="min-w-48">
                                <div
                                    v-if="section === 'users'"
                                    class="flex items-center gap-3"
                                >
                                    <span
                                        class="flex size-8 items-center justify-center rounded-full bg-accent text-[10px] font-semibold text-primary"
                                        >{{ initials(record.name ?? "") }}</span
                                    >
                                    <div>
                                        <p class="font-medium">
                                            {{ record.name }}
                                        </p>
                                        <p
                                            class="mt-1 text-[10px] text-muted-foreground"
                                        >
                                            {{ record.email }}
                                        </p>
                                    </div>
                                </div>
                                <div v-else>
                                    <p class="font-medium">
                                        {{
                                            section === "audit"
                                                ? record.action
                                                : record.name
                                        }}
                                    </p>
                                    <p
                                        v-if="section === 'audit'"
                                        class="mt-1 text-[10px] text-muted-foreground"
                                    >
                                        {{
                                            record.resource_type
                                                ?.split(String.fromCharCode(92))
                                                .pop()
                                        }}
                                        #{{ record.resource_id }}
                                    </p>
                                </div>
                            </td>
                            <td v-if="section === 'users'">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="role in record.roles"
                                        :key="role.id"
                                        class="status-badge"
                                        >{{ role.name }}</span
                                    >
                                </div>
                            </td>
                            <td class="text-muted-foreground">
                                <span
                                    v-if="
                                        ['users', 'positions'].includes(section)
                                    "
                                    >{{ record.unit?.name ?? "—" }}</span
                                ><span
                                    v-else-if="
                                        ['units', 'actions'].includes(section)
                                    "
                                    class="font-mono text-[11px]"
                                    >{{ record.code }}</span
                                ><span v-else-if="section === 'roles'"
                                    >{{
                                        record.permissions?.length ?? 0
                                    }}
                                    permission</span
                                ><span v-else
                                    >{{ section === 'categories' ? `Urutan ${record.sort}` : record.actor_snapshot?.name
                                    }}<span class="mt-1 block text-[10px]">{{
                                        date(record.created_at, true)
                                    }}</span></span
                                >
                            </td>
                            <td
                                v-if="section === 'positions'"
                                class="text-muted-foreground"
                            >
                                {{
                                    record.assignments
                                        ?.filter(
                                            (assignment) => !assignment.end_at,
                                        )
                                        .map(
                                            (assignment) =>
                                                assignment.user.name,
                                        )
                                        .join(", ") || "Belum ditugaskan"
                                }}
                            </td>
                            <td
                                v-if="
                                    ['users', 'positions', 'actions', 'categories'].includes(
                                        section,
                                    )
                                "
                            >
                                <span
                                    class="inline-flex items-center gap-2 text-[11px]"
                                    :class="
                                        record.active
                                            ? 'text-emerald-700 dark:text-emerald-400'
                                            : 'text-muted-foreground'
                                    "
                                    ><span
                                        class="size-1.5 rounded-full"
                                        :class="
                                            record.active
                                                ? 'bg-emerald-500'
                                                : 'bg-muted-foreground'
                                        "
                                    />{{
                                        record.active ? "Aktif" : "Nonaktif"
                                    }}</span
                                >
                            </td>
                            <td v-if="section !== 'audit'">
                                <div class="flex justify-end">
                                    <button
                                        class="icon-button"
                                        :aria-label="`Edit ${record.name}`"
                                        @click="edit(record)"
                                    >
                                        <Pencil class="size-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!records.data.length" class="empty-state">
                    <component
                        :is="
                            section === 'audit'
                                ? ShieldCheck
                                : section === 'units'
                                  ? Building2
                                  : UsersRound
                        "
                        class="mb-4 size-8 text-muted-foreground/60"
                    />
                    <p class="text-sm font-medium">
                        {{
                            search
                                ? "Tidak ada data yang sesuai"
                                : "Belum ada data"
                        }}
                    </p>
                    <p class="mt-2 text-xs text-muted-foreground">
                        {{
                            section === "audit"
                                ? "Aktivitas pengguna akan tercatat di sini."
                                : "Tambahkan data untuk mulai mengatur organisasi."
                        }}
                    </p>
                </div>
                <PaginationControl :items="records" class="border-t" />
            </div>
        </div>
        <Modal
            v-model:open="modalOpen"
            :title="`${form.id ? 'Edit' : 'Tambah'} ${title.toLowerCase()}`"
            :description="
                section === 'users'
                    ? 'Akses surat tetap mengikuti hubungan pengguna terhadap surat.'
                    : 'Perubahan disimpan dalam riwayat aktivitas.'
            "
            :wide="section === 'roles'"
            ><form class="space-y-5" @submit.prevent="save">
                <FormErrors :errors="form.errors" />
                <div class="field">
                    <label for="master-name">Nama</label
                    ><input
                        id="master-name"
                        v-model="form.name"
                        required
                        maxlength="255"
                    />
                </div>
                <template v-if="section === 'users'"
                    ><div class="field">
                        <label for="master-email">Email</label
                        ><input
                            id="master-email"
                            v-model="form.email"
                            type="email"
                            autocomplete="off"
                            required
                        />
                    </div>
                    <div class="field">
                        <label for="master-user-unit">Unit organisasi</label
                        ><select id="master-user-unit" v-model="form.unit_id">
                            <option :value="null">Tanpa unit</option>
                            <option
                                v-for="unit in units"
                                :key="unit.id"
                                :value="unit.id"
                            >
                                {{ unit.name }}
                            </option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Peran pengguna</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label
                                v-for="role in roles"
                                :key="role.id"
                                class="flex items-center gap-2 font-normal"
                                ><input
                                    v-model="form.role_ids"
                                    type="checkbox"
                                    :value="role.id"
                                />{{ role.name }}</label
                            >
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="field">
                            <label for="master-password">{{
                                form.id
                                    ? "Ganti kata sandi (opsional)"
                                    : "Kata sandi awal"
                            }}</label
                            ><input
                                id="master-password"
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                                :required="!form.id"
                                minlength="12"
                            />
                        </div>
                        <div class="field">
                            <label for="master-password-confirmation"
                                >Ulangi kata sandi</label
                            ><input
                                id="master-password-confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                :required="!!form.password"
                            />
                        </div>
                    </div>
                    <p class="text-[10px] text-muted-foreground">
                        Minimal 12 karakter dengan huruf dan angka.
                    </p></template
                ><template v-if="['units', 'actions'].includes(section)"
                    ><div class="field">
                        <label for="master-code">Kode</label
                        ><input
                            id="master-code"
                            v-model="form.code"
                            required
                        /></div
                ></template>
                <div v-if="section === 'units'" class="field">
                    <label for="master-parent">Unit induk</label
                    ><select id="master-parent" v-model="form.parent_id">
                        <option :value="null">Tanpa induk</option>
                        <option
                            v-for="unit in units.filter(
                                (unit) => unit.id !== form.id,
                            )"
                            :key="unit.id"
                            :value="unit.id"
                        >
                            {{ unit.name }}
                        </option>
                    </select>
                </div>
                <template v-if="section === 'positions'"
                    ><div class="field">
                        <label for="position-unit">Unit organisasi</label
                        ><select
                            id="position-unit"
                            v-model="form.unit_id"
                            required
                        >
                            <option :value="null" disabled>Pilih unit</option>
                            <option
                                v-for="unit in units"
                                :key="unit.id"
                                :value="unit.id"
                            >
                                {{ unit.name }}
                            </option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="position-holder">Pemegang jabatan</label
                        ><select id="position-holder" v-model="form.user_id">
                            <option :value="null">Belum ditugaskan</option>
                            <option
                                v-for="person in directory"
                                :key="person.id"
                                :value="person.id"
                            >
                                {{ person.name }}
                            </option>
                        </select>
                        <p class="text-[10px] leading-5 text-muted-foreground">
                            Penugasan sebelumnya diakhiri dan riwayat tetap
                            disimpan. Hak disposisi diberikan melalui role
                            Pimpinan.
                        </p>
                    </div></template
                >
                <div v-if="['actions', 'categories'].includes(section)" class="field">
                    <label for="action-order">Urutan tampil</label
                    ><input
                        id="action-order"
                        v-model.number="form.sort"
                        type="number"
                        min="0"
                    />
                </div>
                <div v-if="section === 'roles'" class="field">
                    <label>Permission</label>
                    <div
                        class="grid max-h-80 gap-3 overflow-y-auto rounded-md border p-4 sm:grid-cols-2"
                    >
                        <label
                            v-for="permission in permissions"
                            :key="permission.id"
                            class="flex items-center gap-2.5 font-mono text-[10px] font-normal"
                            ><input
                                v-model="form.permission_ids"
                                type="checkbox"
                                :value="permission.id"
                            />{{ permission.name }}</label
                        >
                    </div>
                </div>
                <label
                    v-if="['users', 'positions', 'actions', 'categories'].includes(section)"
                    class="flex items-center gap-2"
                    ><input v-model="form.active" type="checkbox" />Aktif</label
                >
                <div class="flex justify-end gap-2 border-t pt-4">
                    <Button
                        variant="outline"
                        type="button"
                        @click="modalOpen = false"
                        >Batal</Button
                    ><Button :disabled="form.processing">{{
                        form.processing ? "Menyimpan…" : "Simpan perubahan"
                    }}</Button>
                </div>
            </form></Modal
        ></AppLayout
    >
</template>
