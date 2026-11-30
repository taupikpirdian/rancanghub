<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../../layouts/DashboardLayout.vue';
import { useAlert } from '../../../lib/useAlert';
import { useUnsavedChanges } from '../../../lib/useUnsavedChanges';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    servers: { type: Object, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
});

const page = usePage();
const alert = useAlert();
const serversUrl = computed(() => page.props.navigation.infraServers);

const TYPE_LABELS = {
    physical: 'Physical',
    vm: 'VM',
    lxc: 'LXC',
    docker: 'Docker',
    vps: 'VPS',
    shared_hosting: 'Shared Hosting',
};

const STATUS_LABELS = {
    planned: 'Planned',
    active: 'Aktif',
    inactive: 'Nonaktif',
    retired: 'Retired',
};

function typeLabel(type) {
    return TYPE_LABELS[type] ?? type;
}

function statusLabel(status) {
    return STATUS_LABELS[status] ?? status;
}

function formatDate(value, withTime = false) {
    if (!value) {
        return '-';
    }
    const date = new Date(value.length === 10 ? `${value}T00:00:00` : value);
    return date.toLocaleString('id-ID', withTime
        ? { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
        : { day: '2-digit', month: 'short', year: 'numeric' });
}

function formatNumber(value) {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    const numeric = Number(value);
    return Number.isInteger(numeric) ? String(numeric) : numeric.toFixed(2).replace(/\.?0+$/, '');
}

/* ---------- List: search, filters, pagination (server side) ---------- */
const searchTerm = ref(props.filters.search ?? '');
const typeFilter = ref(props.filters.type ?? '');
const sourceFilter = ref(props.filters.source ?? '');
const statusFilter = ref(props.filters.status ?? '');
const isLoading = ref(false);
let searchTimer = null;

function currentParams(extra = {}) {
    return Object.fromEntries(Object.entries({
        search: searchTerm.value.trim(),
        type: typeFilter.value,
        source: sourceFilter.value,
        status: statusFilter.value,
        ...extra,
    }).filter(([, value]) => value !== '' && value !== null && value !== undefined));
}

function visit(params) {
    router.get(serversUrl.value, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['servers', 'filters'],
        onStart: () => { isLoading.value = true; },
        onFinish: () => { isLoading.value = false; },
    });
}

watch(searchTerm, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => visit(currentParams()), 350);
});
watch([typeFilter, sourceFilter, statusFilter], () => visit(currentParams()));

const meta = computed(() => props.servers.meta);
const pageNumbers = computed(() => {
    const last = meta.value.last_page;
    const start = Math.max(1, Math.min(meta.value.current_page - 3, last - 6));
    return Array.from({ length: Math.min(7, last) }, (_, index) => start + index);
});

function goToPage(number) {
    if (number < 1 || number > meta.value.last_page || number === meta.value.current_page) {
        return;
    }
    visit(currentParams({ page: number }));
}

function reloadServers() {
    visit(currentParams({ page: meta.value.current_page }));
}

/* ---------- Status Toggle ---------- */
const togglingId = ref(null);

function canToggleStatus(server) {
    return server.status === 'active' || server.status === 'inactive';
}

async function toggleStatus(server) {
    const nextStatus = server.status === 'active' ? 'inactive' : 'active';
    const activate = nextStatus === 'active';
    const confirmed = await alert.confirm({
        title: activate ? 'Aktifkan server?' : 'Nonaktifkan server?',
        text: activate
            ? `${server.name} akan ditandai sebagai aktif.`
            : `${server.name} akan ditandai sebagai nonaktif.`,
        confirmButtonText: activate ? 'Ya, aktifkan' : 'Ya, nonaktifkan',
    });
    if (!confirmed) {
        return;
    }

    router.patch(`${serversUrl.value}/${server.id}/status`, { status: nextStatus }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { togglingId.value = server.id; },
        onFinish: () => { togglingId.value = null; },
        onSuccess: () => alert.success(activate ? `Server ${server.name} diaktifkan.` : `Server ${server.name} dinonaktifkan.`),
        onError: errors => alert.error(errors.status ?? 'Status server gagal diperbarui.'),
    });
}

/* ---------- Delete ---------- */
async function deleteServer(server) {
    if (!server.can_delete) {
        await alert.error(server.delete_blocked_reason ?? 'Server tidak dapat dihapus.');
        return;
    }

    const confirmed = await alert.confirm({
        title: 'Hapus server?',
        text: `Server "${server.name}" (${server.code}) akan dihapus permanen.`,
        confirmButtonText: 'Ya, hapus',
    });
    if (!confirmed) {
        return;
    }

    router.delete(`${serversUrl.value}/${server.id}`, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => alert.success(`Server ${server.name} berhasil dihapus.`),
        onError: errors => alert.error(errors.server ?? 'Server gagal dihapus.'),
    });
}

/* ---------- Modal: create, edit, view ---------- */
const modalMode = ref(null);
const selectedServer = ref(null);

const form = useForm({
    name: '',
    type: 'physical',
    infra_source_id: '',
    parent_id: '',
    hostname: '',
    ip_address: '',
    management_ip: '',
    location: '',
    operating_system: '',
    external_reference: '',
    cpu_model: '',
    cpu_cores: '',
    ram_gb: '',
    storage_gb: '',
    status: 'active',
    notes: '',
});
useUnsavedChanges(form, modalMode);

const isPhysical = computed(() => form.type === 'physical');
const availableParents = computed(() => props.options.parents.filter(parent => parent.id !== selectedServer.value?.id));
const modalTitle = computed(() => ({
    create: 'Tambah Server',
    edit: 'Ubah Server',
    view: 'Detail Server',
})[modalMode.value] ?? '');

function openCreate() {
    selectedServer.value = null;
    form.defaults({
        name: '',
        type: 'physical',
        infra_source_id: '',
        parent_id: '',
        hostname: '',
        ip_address: '',
        management_ip: '',
        location: '',
        operating_system: '',
        external_reference: '',
        cpu_model: '',
        cpu_cores: '',
        ram_gb: '',
        storage_gb: '',
        status: 'active',
        notes: '',
    });
    form.reset();
    form.clearErrors();
    modalMode.value = 'create';
}

function openServer(server, mode) {
    selectedServer.value = server;
    form.defaults({
        name: server.name ?? '',
        type: server.type ?? 'physical',
        infra_source_id: server.infra_source_id ? String(server.infra_source_id) : '',
        parent_id: server.parent_id ? String(server.parent_id) : '',
        hostname: server.hostname ?? '',
        ip_address: server.ip_address ?? '',
        management_ip: server.management_ip ?? '',
        location: server.location ?? '',
        operating_system: server.operating_system ?? '',
        external_reference: server.external_reference ?? '',
        cpu_model: server.cpu_model ?? '',
        cpu_cores: server.cpu_cores !== null && server.cpu_cores !== undefined ? String(server.cpu_cores) : '',
        ram_gb: server.ram_gb !== null && server.ram_gb !== undefined ? String(server.ram_gb) : '',
        storage_gb: server.storage_gb !== null && server.storage_gb !== undefined ? String(server.storage_gb) : '',
        status: server.status ?? 'active',
        notes: server.notes ?? '',
    });
    form.reset();
    form.clearErrors();
    modalMode.value = mode;
}

function closeModal() {
    if (!form.processing) {
        modalMode.value = null;
    }
}

function fieldError(field) {
    return form.errors[field] ?? '';
}

function submit() {
    const mode = modalMode.value;
    form.transform(data => ({
        ...data,
        infra_source_id: data.infra_source_id ? Number(data.infra_source_id) : null,
        parent_id: data.parent_id ? Number(data.parent_id) : null,
    }));

    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            const name = form.name.trim();
            modalMode.value = null;
            alert.success(mode === 'create'
                ? `Server ${name} berhasil ditambahkan.`
                : `Server ${name} berhasil diperbarui.`);
        },
        onError: () => alert.error('Periksa kembali isian yang ditandai merah.', { title: 'Data Belum Lengkap' }),
    };

    if (mode === 'create') {
        form.post(serversUrl.value, options);
    } else {
        form.put(`${serversUrl.value}/${selectedServer.value.id}`, options);
    }
}

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});
</script>

<template>
    <section class="server-page gv-data-table">
        <nav class="server-breadcrumb" aria-label="Breadcrumb">
            <span>INFRA</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i><strong>Server</strong>
        </nav>
        <div class="server-heading">
            <div class="server-heading-main">
                <span class="server-heading-icon"><i class="ri-server-line" aria-hidden="true"></i></span>
                <div>
                    <h1>Server</h1>
                    <p>Kelola server fisik, VM, container, dan VPS beserta spesifikasinya.</p>
                </div>
            </div>
            <button type="button" class="server-add-button" @click="openCreate">
                <i class="ri-add-line" aria-hidden="true"></i>Tambah Server
            </button>
        </div>

        <div class="server-card">
            <div class="server-toolbar">
                <label class="server-search">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <input v-model="searchTerm" type="search" placeholder="Cari kode, nama, hostname, IP, atau OS..." aria-label="Cari server" />
                </label>
                <label class="server-filter">
                    <i class="ri-cpu-line" aria-hidden="true"></i>
                    <select v-model="typeFilter" aria-label="Filter tipe">
                        <option value="">Semua Tipe</option>
                        <option v-for="option in options.types" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <label class="server-filter">
                    <i class="ri-database-2-line" aria-hidden="true"></i>
                    <select v-model="sourceFilter" aria-label="Filter source">
                        <option value="">Semua Source</option>
                        <option value="none">Tanpa Source</option>
                        <option v-for="source in options.sources" :key="source.id" :value="String(source.id)">{{ source.name }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <label class="server-filter server-filter-sm">
                    <i class="ri-toggle-line" aria-hidden="true"></i>
                    <select v-model="statusFilter" aria-label="Filter status">
                        <option value="">Semua Status</option>
                        <option v-for="option in options.statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <button type="button" class="server-refresh" aria-label="Muat ulang server" title="Muat ulang" @click="reloadServers">
                    <i class="ri-refresh-line" :class="{ 'server-spin': isLoading }" aria-hidden="true"></i>
                </button>
            </div>
            <div class="server-table-area">
                <div class="table-responsive server-table-wrap" :class="{ 'server-loading': isLoading }">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">No</th>
                                <th scope="col">Server</th>
                                <th scope="col">Tipe &amp; Host</th>
                                <th scope="col">Source</th>
                                <th scope="col">Spesifikasi</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(server, index) in servers.data" :key="server.id">
                                <td class="text-center"><span class="row-number">{{ (meta.from ?? 1) + index }}</span></td>
                                <td>
                                    <div class="server-name-cell">
                                        <span class="server-name-icon" :class="server.type">
                                            <i :class="server.type === 'physical' ? 'ri-hard-drive-2-line' : server.type === 'docker' ? 'ri-box-3-line' : 'ri-server-line'" aria-hidden="true"></i>
                                        </span>
                                        <div class="server-name-text">
                                            <strong>{{ server.name }}</strong>
                                            <small>
                                                <span>{{ server.code }}</span>
                                                <template v-if="server.ip_address"> · {{ server.ip_address }}</template>
                                                <template v-else-if="server.hostname"> · {{ server.hostname }}</template>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="server-type-cell">
                                        <span class="server-type-badge" :class="server.type">{{ typeLabel(server.type) }}</span>
                                        <small v-if="server.parent_name" class="server-parent-label">
                                            <i class="ri-corner-down-right-line" aria-hidden="true"></i>{{ server.parent_name }}
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <span v-if="server.source_name" class="server-source-badge" :class="server.source_type">
                                        {{ server.source_name }}
                                    </span>
                                    <span v-else class="server-muted">-</span>
                                </td>
                                <td>
                                    <div class="server-specs-cell">
                                        <span>
                                            <strong>{{ formatNumber(server.cpu_cores) }}</strong> vCPU ·
                                            <strong>{{ formatNumber(server.ram_gb) }}</strong> GB RAM ·
                                            <strong>{{ formatNumber(server.storage_gb) }}</strong> GB
                                        </span>
                                        <small v-if="server.operating_system">{{ server.operating_system }}</small>
                                        <small
                                            v-if="server.allocation"
                                            class="server-allocation-note"
                                            :class="{ overcommit: server.allocation.cpu_overcommitted || server.allocation.ram_overcommitted }"
                                        >
                                            Terpakai {{ server.children_count }} child:
                                            {{ formatNumber(server.allocation.vcpu) }} vCPU /
                                            {{ formatNumber(server.allocation.ram_gb) }} GB RAM
                                            <template v-if="server.allocation.cpu_overcommitted || server.allocation.ram_overcommitted">
                                                (overcommit)
                                            </template>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <button
                                        v-if="canToggleStatus(server)"
                                        type="button"
                                        role="switch"
                                        class="server-switch"
                                        :class="{ on: server.status === 'active' }"
                                        :aria-checked="server.status === 'active'"
                                        :aria-label="`${server.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'} ${server.name}`"
                                        :disabled="togglingId === server.id"
                                        @click="toggleStatus(server)"
                                    >
                                        <span class="server-switch-track"><span class="server-switch-thumb"></span></span>
                                        <span>{{ statusLabel(server.status) }}</span>
                                    </button>
                                    <span v-else class="server-status-pill" :class="server.status">
                                        <span class="status-dot"></span>
                                        {{ statusLabel(server.status) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="server-actions">
                                        <button type="button" class="server-action view" @click="openServer(server, 'view')">
                                            <i class="ri-eye-line" aria-hidden="true"></i>Lihat
                                        </button>
                                        <button type="button" class="server-action edit" @click="openServer(server, 'edit')">
                                            <i class="ri-pencil-line" aria-hidden="true"></i>Edit
                                        </button>
                                        <button
                                            type="button"
                                            class="server-action delete"
                                            :disabled="!server.can_delete"
                                            :title="server.delete_blocked_reason || 'Hapus server'"
                                            @click="deleteServer(server)"
                                        >
                                            <i class="ri-delete-bin-line" aria-hidden="true"></i>Hapus
                                        </button>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="servers.data.length === 0" class="server-empty">Tidak ada server yang sesuai.</div>
            </div>
            <div class="server-table-footer">
                <span>Menampilkan {{ meta.from ?? 0 }} – {{ meta.to ?? 0 }} dari {{ meta.total }} server</span>
                <nav class="server-pagination" aria-label="Halaman server">
                    <button type="button" :disabled="meta.current_page === 1" aria-label="Halaman sebelumnya" @click="goToPage(meta.current_page - 1)">
                        <i class="ri-arrow-left-s-line" aria-hidden="true"></i>
                    </button>
                    <button
                        v-for="number in pageNumbers"
                        :key="number"
                        type="button"
                        :class="{ active: meta.current_page === number }"
                        :aria-current="meta.current_page === number ? 'page' : undefined"
                        @click="goToPage(number)"
                    >{{ number }}</button>
                    <button type="button" :disabled="meta.current_page === meta.last_page" aria-label="Halaman berikutnya" @click="goToPage(meta.current_page + 1)">
                        <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                    </button>
                </nav>
            </div>
        </div>
    </section>

    <Teleport to="body">
        <Transition name="server-dialog">
            <div v-if="modalMode" class="server-modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
                <div class="modal-dialog modal-dialog-centered" role="dialog" aria-modal="true" :aria-label="modalTitle">
                    <div class="modal-content server-modal">
                        <div class="server-modal-header">
                            <span class="server-modal-icon">
                                <i :class="modalMode === 'view' ? 'ri-eye-line' : modalMode === 'edit' ? 'ri-pencil-line' : 'ri-add-line'" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h2>{{ modalTitle }}</h2>
                                <p>{{ modalMode === 'create' ? 'Tambahkan server atau compute instance beserta spesifikasinya.' : modalMode === 'edit' ? 'Perbarui informasi dan spesifikasi server.' : 'Detail lengkap infrastruktur dan spesifikasi server.' }}</p>
                            </div>
                            <button type="button" class="server-modal-close" aria-label="Tutup" @click="closeModal">
                                <i class="ri-close-line" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form v-if="modalMode !== 'view'" @submit.prevent="submit">
                            <div class="server-modal-body">
                                <h3 class="server-section-heading"><i class="ri-server-line" aria-hidden="true"></i>Identitas &amp; Sumber</h3>
                                <div class="form-grid">
                                    <div class="form-group full-width">
                                        <label for="server-name">Nama Server <span>*</span></label>
                                        <input id="server-name" v-model="form.name" type="text" :class="{ invalid: fieldError('name') }" placeholder="Contoh: HomeServer Proxmox Node 01 atau VPS Gateway" maxlength="150" />
                                        <p v-if="fieldError('name')" class="server-error">{{ fieldError('name') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="server-type">Tipe <span>*</span></label>
                                        <select id="server-type" v-model="form.type" :class="{ invalid: fieldError('type') }">
                                            <option v-for="option in options.types" :key="option.value" :value="option.value">{{ option.label }}</option>
                                        </select>
                                        <p v-if="fieldError('type')" class="server-error">{{ fieldError('type') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="server-status">Status <span>*</span></label>
                                        <select id="server-status" v-model="form.status" :class="{ invalid: fieldError('status') }">
                                            <option v-for="option in options.statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                                        </select>
                                        <p v-if="fieldError('status')" class="server-error">{{ fieldError('status') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="server-source">Source</label>
                                        <select id="server-source" v-model="form.infra_source_id" :class="{ invalid: fieldError('infra_source_id') }">
                                            <option value="">Pilih source (opsional)</option>
                                            <option v-for="source in options.sources" :key="source.id" :value="String(source.id)">
                                                {{ source.name }} ({{ source.type }})
                                            </option>
                                        </select>
                                        <p v-if="fieldError('infra_source_id')" class="server-error">{{ fieldError('infra_source_id') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="server-parent">Parent Server</label>
                                        <select id="server-parent" v-model="form.parent_id" :class="{ invalid: fieldError('parent_id') }">
                                            <option value="">Standalone (tanpa parent)</option>
                                            <option v-for="parent in availableParents" :key="parent.id" :value="String(parent.id)">
                                                {{ parent.name }} ({{ typeLabel(parent.type) }})
                                            </option>
                                        </select>
                                        <p v-if="fieldError('parent_id')" class="server-error">{{ fieldError('parent_id') }}</p>
                                    </div>
                                </div>

                                <h3 class="server-section-heading"><i class="ri-global-line" aria-hidden="true"></i>Jaringan &amp; Sistem</h3>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label for="server-hostname">Hostname</label>
                                        <input id="server-hostname" v-model="form.hostname" type="text" :class="{ invalid: fieldError('hostname') }" placeholder="node-01.internal.local" maxlength="255" />
                                        <p v-if="fieldError('hostname')" class="server-error">{{ fieldError('hostname') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="server-ip">IP Address</label>
                                        <input id="server-ip" v-model="form.ip_address" type="text" :class="{ invalid: fieldError('ip_address') }" placeholder="192.168.10.10" maxlength="45" />
                                        <p v-if="fieldError('ip_address')" class="server-error">{{ fieldError('ip_address') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="server-os">Operating System</label>
                                        <input id="server-os" v-model="form.operating_system" type="text" :class="{ invalid: fieldError('operating_system') }" placeholder="Proxmox VE 8.2 / Ubuntu 24.04" maxlength="150" />
                                        <p v-if="fieldError('operating_system')" class="server-error">{{ fieldError('operating_system') }}</p>
                                    </div>
                                    <div v-if="isPhysical" class="form-group">
                                        <label for="server-mgmt-ip">Management IP</label>
                                        <input id="server-mgmt-ip" v-model="form.management_ip" type="text" :class="{ invalid: fieldError('management_ip') }" placeholder="192.168.10.2 (iDRAC/IPMI/LAN)" maxlength="45" />
                                        <p v-if="fieldError('management_ip')" class="server-error">{{ fieldError('management_ip') }}</p>
                                    </div>
                                    <div v-else class="form-group">
                                        <label for="server-ext-ref">Referensi Eksternal</label>
                                        <input id="server-ext-ref" v-model="form.external_reference" type="text" :class="{ invalid: fieldError('external_reference') }" placeholder="ID instance / akun provider" maxlength="150" />
                                        <p v-if="fieldError('external_reference')" class="server-error">{{ fieldError('external_reference') }}</p>
                                    </div>
                                    <div v-if="isPhysical" class="form-group full-width">
                                        <label for="server-location">Lokasi Fisik</label>
                                        <input id="server-location" v-model="form.location" type="text" :class="{ invalid: fieldError('location') }" placeholder="Contoh: Rack HomeLab Lt. 1" maxlength="150" />
                                        <p v-if="fieldError('location')" class="server-error">{{ fieldError('location') }}</p>
                                    </div>
                                </div>

                                <h3 class="server-section-heading"><i class="ri-cpu-line" aria-hidden="true"></i>Spesifikasi Resource</h3>
                                <div class="form-grid">
                                    <div v-if="isPhysical" class="form-group full-width">
                                        <label for="server-cpu-model">Model CPU</label>
                                        <input id="server-cpu-model" v-model="form.cpu_model" type="text" :class="{ invalid: fieldError('cpu_model') }" placeholder="Contoh: AMD Ryzen 7 5700X / Intel Xeon E-2388G" maxlength="150" />
                                        <p v-if="fieldError('cpu_model')" class="server-error">{{ fieldError('cpu_model') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="server-cpu">CPU / vCPU (Core)</label>
                                        <input id="server-cpu" v-model="form.cpu_cores" type="number" step="0.01" min="0" :class="{ invalid: fieldError('cpu_cores') }" placeholder="Contoh: 8" />
                                        <p v-if="fieldError('cpu_cores')" class="server-error">{{ fieldError('cpu_cores') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="server-ram">RAM (GB)</label>
                                        <input id="server-ram" v-model="form.ram_gb" type="number" step="0.01" min="0" :class="{ invalid: fieldError('ram_gb') }" placeholder="Contoh: 32" />
                                        <p v-if="fieldError('ram_gb')" class="server-error">{{ fieldError('ram_gb') }}</p>
                                    </div>
                                    <div class="form-group full-width">
                                        <label for="server-storage">Storage (GB)</label>
                                        <input id="server-storage" v-model="form.storage_gb" type="number" step="0.01" min="0" :class="{ invalid: fieldError('storage_gb') }" placeholder="Contoh: 1000" />
                                        <p v-if="fieldError('storage_gb')" class="server-error">{{ fieldError('storage_gb') }}</p>
                                    </div>
                                    <div class="form-group full-width">
                                        <label for="server-notes">Catatan</label>
                                        <textarea id="server-notes" v-model="form.notes" rows="3" maxlength="2000" placeholder="Catatan tambahan konfigurasi atau fungsi server"></textarea>
                                        <p v-if="fieldError('notes')" class="server-error">{{ fieldError('notes') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="server-modal-footer">
                                <button type="button" class="server-cancel-button" :disabled="form.processing" @click="closeModal">Batal</button>
                                <button type="submit" class="server-save-button" :disabled="form.processing">
                                    <i class="ri-save-line" aria-hidden="true"></i>{{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>

                        <div v-else-if="selectedServer" class="server-modal-body">
                            <dl class="server-detail-list">
                                <div>
                                    <dt>Kode &amp; Nama</dt>
                                    <dd><strong>{{ selectedServer.name }}</strong> ({{ selectedServer.code }})</dd>
                                </div>
                                <div>
                                    <dt>Tipe &amp; Source</dt>
                                    <dd>
                                        <span class="server-type-badge" :class="selectedServer.type">{{ typeLabel(selectedServer.type) }}</span>
                                        <template v-if="selectedServer.source_name"> · {{ selectedServer.source_name }}</template>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Parent Server</dt>
                                    <dd>{{ selectedServer.parent_name ? `${selectedServer.parent_name} (${selectedServer.parent_code})` : 'Standalone' }}</dd>
                                </div>
                                <div>
                                    <dt>Status</dt>
                                    <dd>
                                        <span class="server-status-pill" :class="selectedServer.status">
                                            <span class="status-dot"></span>
                                            {{ statusLabel(selectedServer.status) }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Hostname / IP</dt>
                                    <dd>{{ selectedServer.hostname || '-' }} / {{ selectedServer.ip_address || '-' }}</dd>
                                </div>
                                <div v-if="selectedServer.management_ip || selectedServer.location">
                                    <dt>Mgmt IP / Lokasi</dt>
                                    <dd>{{ selectedServer.management_ip || '-' }} / {{ selectedServer.location || '-' }}</dd>
                                </div>
                                <div>
                                    <dt>Operating System</dt>
                                    <dd>{{ selectedServer.operating_system || '-' }}</dd>
                                </div>
                                <div v-if="selectedServer.cpu_model">
                                    <dt>Model CPU</dt>
                                    <dd>{{ selectedServer.cpu_model }}</dd>
                                </div>
                                <div>
                                    <dt>Spesifikasi Resource</dt>
                                    <dd>
                                        {{ formatNumber(selectedServer.cpu_cores) }} vCPU ·
                                        {{ formatNumber(selectedServer.ram_gb) }} GB RAM ·
                                        {{ formatNumber(selectedServer.storage_gb) }} GB Storage
                                    </dd>
                                </div>
                                <div v-if="selectedServer.allocation">
                                    <dt>Alokasi Child ({{ selectedServer.children_count }})</dt>
                                    <dd>
                                        {{ formatNumber(selectedServer.allocation.vcpu) }} vCPU ·
                                        {{ formatNumber(selectedServer.allocation.ram_gb) }} GB RAM ·
                                        {{ formatNumber(selectedServer.allocation.storage_gb) }} GB Storage
                                    </dd>
                                </div>
                                <div v-if="selectedServer.external_reference">
                                    <dt>Referensi Eksternal</dt>
                                    <dd>{{ selectedServer.external_reference }}</dd>
                                </div>
                                <div>
                                    <dt>Catatan</dt>
                                    <dd>{{ selectedServer.notes || '-' }}</dd>
                                </div>
                                <div>
                                    <dt>Dibuat / Diperbarui</dt>
                                    <dd>{{ formatDate(selectedServer.created_at, true) }} · {{ formatDate(selectedServer.updated_at, true) }}</dd>
                                </div>
                            </dl>
                        </div>
                        <div v-if="modalMode === 'view'" class="server-modal-footer">
                            <button type="button" class="server-cancel-button" @click="closeModal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.server-page {
    padding: 22px 12px 26px;
    color: #17133c;
}
.server-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 18px;
    color: #666a9e;
    font-size: 14px;
}
.server-breadcrumb strong { color: #17133c; }
.server-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 28px;
}
.server-heading-main { display: flex; align-items: center; gap: 20px; }
.server-heading-icon,
.server-modal-icon {
    display: grid;
    place-items: center;
    flex: none;
    width: 58px;
    height: 58px;
    border-radius: 11px;
    background: linear-gradient(145deg, #858aff, #4c41d9 65%, #3529b5);
    box-shadow: 0 8px 18px #5148dd33;
    color: #fff;
    font-size: 29px;
}
.server-heading h1 { margin: 0 0 3px; font-size: 30px; font-weight: 800; line-height: 1.15; }
.server-heading p { margin: 0; color: #666a9e; font-size: 16px; }
.server-add-button,
.server-save-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 48px;
    padding: 0 21px;
    border: 0;
    border-radius: 10px;
    background: #5548e8;
    box-shadow: 0 6px 14px #5548e829;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.server-add-button:hover,
.server-save-button:hover { background: #4638d5; }
.server-add-button i { font-size: 20px; }
.server-card {
    overflow: hidden;
    border: 1px solid #eeeef8;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 8px 22px #16124b0d;
}
.server-toolbar { display: flex; align-items: center; gap: 12px; padding: 16px; flex-wrap: wrap; }
.server-search,
.server-filter {
    display: flex;
    align-items: center;
    gap: 10px;
    height: 46px;
    padding: 0 14px;
    border: 1px solid #cdd0e9;
    border-radius: 9px;
    color: #7579ad;
    background: #fff;
}
.server-search { width: 260px; max-width: 100%; flex: 1 1 220px; }
.server-filter { width: 185px; max-width: 100%; }
.server-filter-sm { width: 160px; }
.server-search i,
.server-filter i { flex: none; font-size: 19px; }
.server-search input,
.server-filter select { width: 100%; border: 0; outline: 0; background: transparent; color: #17133c; font-size: 14px; }
.server-search input::placeholder { color: #767ba8; }
.server-filter select { appearance: none; cursor: pointer; }
.server-refresh {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    margin-left: auto;
    border: 1px solid #cdd0e9;
    border-radius: 9px;
    background: #fff;
    color: #23204b;
    font-size: 22px;
}
.server-refresh:hover { background: #f2f2ff; }
.server-table-area { padding: 0 10px; }
.server-table-wrap { border: 1px solid #ececf7; border-radius: 11px; }
.server-table-wrap.server-loading { opacity: .55; transition: opacity .15s ease; }
.server-table-wrap :deep(table) { width: 100%; min-width: 960px; margin: 0; color: #17133c; }
.server-table-wrap :deep(th) {
    padding: 16px 14px;
    border: 0;
    background: #f7f7fc;
    color: #15152c;
    font-size: 14px;
    font-weight: 750;
    white-space: nowrap;
}
.server-table-wrap :deep(th:first-child),
.server-table-wrap :deep(td:first-child) { width: 60px; text-align: center; }
.server-table-wrap :deep(th:last-child) { min-width: 240px; text-align: center; }
.server-table-wrap :deep(td) { padding: 12px 14px; border-color: #ececf7; vertical-align: middle; }
.server-table-wrap :deep(tbody tr:last-child td) { border-bottom: 0; }
.server-table-wrap :deep(tbody tr:nth-child(even)) { background: #f4f4ff; }
.server-table-wrap :deep(tbody tr:hover) { background: #eeeefe; }
.server-table-wrap :deep(.row-number) { font-weight: 600; color: #666a9e; font-size: 14px; }

.server-name-cell { display: flex; align-items: center; gap: 12px; }
.server-name-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    font-size: 19px;
    flex: none;
    background: #eef0ff;
    color: #5548e8;
}
.server-name-icon.vps,
.server-name-icon.shared_hosting { background: #e8f6ff; color: #0284c7; }
.server-name-text { display: flex; flex-direction: column; min-width: 0; }
.server-name-text strong { font-size: 14px; color: #17133c; }
.server-name-text small { color: #767ba8; font-size: 12px; }

.server-type-cell { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; }
.server-type-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    background: #eef0ff;
    color: #4638d5;
}
.server-type-badge.vps,
.server-type-badge.shared_hosting { background: #e0f2fe; color: #0369a1; }
.server-type-badge.docker,
.server-type-badge.lxc { background: #ecfdf5; color: #047857; }
.server-parent-label { display: inline-flex; align-items: center; gap: 4px; color: #666a9e; font-size: 12px; }

.server-source-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    background: #f1f5f9;
    color: #334155;
}
.server-source-badge.internal { background: #eef0ff; color: #4638d5; }
.server-source-badge.external { background: #e0f2fe; color: #0369a1; }
.server-muted { color: #94a3b8; }

.server-specs-cell { display: flex; flex-direction: column; gap: 2px; font-size: 13px; }
.server-specs-cell small { color: #767ba8; font-size: 12px; }
.server-allocation-note { color: #4638d5 !important; font-weight: 600; }
.server-allocation-note.overcommit { color: #dc2626 !important; }

.server-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    background: #f1f5f9;
    color: #475569;
}
.server-status-pill.active { background: #e6fcf5; color: #0ca678; }
.server-status-pill.inactive { background: #fff5f5; color: #fa5252; }
.server-status-pill.planned { background: #eef0ff; color: #4638d5; }
.server-status-pill.retired { background: #f3f4f6; color: #6b7280; }
.status-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

.server-switch { display: inline-flex; align-items: center; gap: 8px; padding: 2px; border: 0; background: transparent; color: #6b7280; font-size: 13px; font-weight: 700; cursor: pointer; }
.server-switch.on { color: #0b8a63; }
.server-switch:disabled { opacity: .55; cursor: wait; }
.server-switch:focus-visible { outline: 2px solid #5548e8; outline-offset: 2px; border-radius: 20px; }
.server-switch-track { position: relative; width: 38px; height: 22px; flex: none; border-radius: 20px; background: #cfd3e3; transition: background .15s ease; }
.server-switch.on .server-switch-track { background: #12b886; }
.server-switch-thumb { position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px #0000003d; transition: transform .15s ease; }
.server-switch.on .server-switch-thumb { transform: translateX(16px); }

.server-table-wrap :deep(.server-actions) { display: flex; justify-content: center; gap: 8px; white-space: nowrap; }
.server-table-wrap :deep(.server-action) { display: inline-flex; align-items: center; gap: 6px; min-height: 32px; padding: 0 10px; border: 1px solid; border-radius: 7px; background: transparent; font-size: 13px; font-weight: 700; }
.server-table-wrap :deep(.server-action i) { font-size: 16px; }
.server-table-wrap :deep(.server-action.view) { border-color: #6961f0; color: #5147e6; }
.server-table-wrap :deep(.server-action.edit) { border-color: #9697b0; color: #2f3053; }
.server-table-wrap :deep(.server-action.delete) { border-color: #fb597e; color: #ef2f5c; }
.server-table-wrap :deep(.server-action:disabled) { opacity: .45; cursor: not-allowed; }
.server-table-wrap :deep(.server-action:not(:disabled):hover) { background: #f0f0ff; }
.server-table-wrap :deep(.server-action.delete:not(:disabled):hover) { background: #fff0f3; }

.server-empty { padding: 26px 14px; color: #77799f; text-align: center; }
.server-table-footer { display: flex; justify-content: space-between; align-items: center; gap: 15px; padding: 22px; font-size: 14px; }
.server-pagination { display: flex; align-items: center; gap: 5px; }
.server-pagination button { display: grid; place-items: center; min-width: 38px; height: 40px; padding: 0 7px; border: 1px solid #e2e3f2; border-radius: 8px; background: #fff; color: #30305d; }
.server-pagination button.active { border-color: #5548e8; background: #5548e8; color: #fff; }
.server-pagination button:disabled { opacity: .45; cursor: not-allowed; }
.server-pagination button:not(:disabled):hover { border-color: #5548e8; }
.server-pagination i { font-size: 20px; }
.server-spin { animation: server-spin .8s linear infinite; }
@keyframes server-spin { to { transform: rotate(360deg); } }

.server-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1050;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    overflow-y: auto;
    background: rgb(20 17 58 / 55%);
}
.server-dialog-enter-active,
.server-dialog-leave-active { transition: opacity .24s ease; }
.server-dialog-enter-from,
.server-dialog-leave-to { opacity: 0; }
.server-dialog-enter-active .modal-dialog,
.server-dialog-leave-active .modal-dialog { transition: opacity .24s ease, transform .24s cubic-bezier(.2, .8, .2, 1); }
.server-dialog-enter-from .modal-dialog,
.server-dialog-leave-to .modal-dialog { opacity: 0; transform: translateY(16px) scale(.97); }
.server-modal-backdrop .modal-dialog { width: min(100%, 740px); margin: auto; }
.server-modal { overflow: hidden; border: 0; border-radius: 17px; background: #fff; color: #17133c; box-shadow: 0 20px 70px #100c3e40; }
.server-modal-header { display: flex; align-items: center; gap: 16px; padding: 22px 26px; border-bottom: 1px solid #ececf7; }
.server-modal-icon { width: 48px; height: 48px; font-size: 23px; }
.server-modal-header h2 { margin: 0 0 3px; font-size: 20px; font-weight: 800; }
.server-modal-header p { margin: 0; color: #77799f; font-size: 14px; }
.server-modal-close { display: grid; place-items: center; width: 32px; height: 32px; margin: -12px -12px auto auto; border: 0; border-radius: 8px; background: transparent; color: #73759b; font-size: 24px; }
.server-modal-close:hover { background: #f0f0ff; }
.server-modal-body { padding: 24px 26px; max-height: calc(85vh - 160px); overflow-y: auto; }

.server-section-heading {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 22px 0 14px;
    padding-top: 18px;
    border-top: 1px solid #ececf7;
    color: #17133c;
    font-size: 15px;
    font-weight: 800;
}
.server-section-heading:first-child { margin-top: 0; padding-top: 0; border-top: 0; }
.server-section-heading i { color: #5548e8; font-size: 18px; }

.form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
.form-group { position: relative; display: flex; flex-direction: column; }
.form-group.full-width { grid-column: 1 / -1; }
.form-group label { display: block; margin: 0 0 7px; font-size: 13px; font-weight: 700; color: #17133c; }
.form-group label span { color: #ed315b; }
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    height: 44px;
    padding: 0 13px;
    border: 1px solid #cdd0e9;
    border-radius: 8px;
    outline: 0;
    color: #17133c;
    background: #fff;
    font-size: 14px;
}
.form-group textarea { height: auto; padding: 10px 13px; }
.form-group select {
    appearance: none;
    padding-right: 42px;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%237579ad'%3E%3Cpath d='M12 13.17 16.95 8.22 18.36 9.64 12 16 5.64 9.64 7.05 8.22z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    background-size: 18px;
    cursor: pointer;
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus { border-color: #5548e8; box-shadow: 0 0 0 3px #5548e81c; }
.form-group input.invalid,
.form-group select.invalid,
.form-group textarea.invalid { border-color: #ed315b; }
.server-error { min-height: 18px; margin: 5px 0 0; font-size: 12px; color: #ed315b; }

.server-detail-list { margin: 0; }
.server-detail-list div { display: grid; grid-template-columns: 170px 1fr; gap: 14px; padding: 12px 0; border-bottom: 1px solid #eeeefa; font-size: 13px; }
.server-detail-list div:last-child { border-bottom: 0; }
.server-detail-list dt { color: #77799f; font-weight: 600; }
.server-detail-list dd { margin: 0; color: #17133c; }

.server-modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 18px 26px 22px; border-top: 1px solid #ececf7; }
.server-cancel-button { min-height: 44px; padding: 0 20px; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #30305d; font-weight: 700; }
.server-save-button { min-height: 44px; }
.server-save-button:disabled,
.server-cancel-button:disabled { opacity: .65; cursor: wait; }

@media (max-width: 767px) {
    .server-page { padding: 18px 0 24px; }
    .server-heading { align-items: flex-start; flex-direction: column; }
    .server-heading h1 { font-size: 25px; }
    .server-heading p { font-size: 14px; }
    .server-add-button { width: 100%; }
    .server-toolbar { flex-wrap: wrap; gap: 10px; }
    .server-search { flex: 1 1 100%; width: 100%; }
    .server-filter, .server-filter-sm { flex: 1 1 auto; width: 100%; }
    .form-grid { grid-template-columns: 1fr; }
    .server-table-footer { align-items: flex-start; flex-direction: column; }
    .server-pagination { flex-wrap: wrap; }
}
</style>

<style>
[data-theme="dark"] .server-page,
[data-theme="dark"] .server-breadcrumb strong { color: #f4f4f5; }
[data-theme="dark"] .server-card,
[data-theme="dark"] .server-modal { background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .server-search,
[data-theme="dark"] .server-filter,
[data-theme="dark"] .server-refresh,
[data-theme="dark"] .server-pagination button,
[data-theme="dark"] .server-cancel-button { border-color: #3b4259; background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .server-search input,
[data-theme="dark"] .server-filter select,
[data-theme="dark"] .form-group input,
[data-theme="dark"] .form-group select,
[data-theme="dark"] .form-group textarea { background-color: #20242c; color: #f4f4f5; border-color: #3b4259; }
[data-theme="dark"] .server-table-wrap { border-color: #393e50; }
[data-theme="dark"] .server-table-wrap table {
    --bs-table-bg: transparent;
    --bs-table-color: #f4f4f5;
    --bs-table-border-color: #393e50;
    color: #f4f4f5;
}
[data-theme="dark"] .server-table-wrap th { background: #292d3b; color: #f4f4f5; }
[data-theme="dark"] .server-table-wrap td { border-color: #393e50; background: #1e2227; color: #f4f4f5; box-shadow: none; }
[data-theme="dark"] .server-table-wrap tbody tr:nth-child(even) td { background: #2b2d44; }
[data-theme="dark"] .server-table-wrap tbody tr:hover td { background: #34374b; }
[data-theme="dark"] .server-table-wrap .row-number { color: #aaa4ff; }
[data-theme="dark"] .server-name-text strong,
[data-theme="dark"] .server-detail-list dd,
[data-theme="dark"] .form-group label,
[data-theme="dark"] .server-section-heading { color: #f4f4f5; }
[data-theme="dark"] .server-section-heading i { color: #a5b4fc; }
[data-theme="dark"] .server-name-text small,
[data-theme="dark"] .server-parent-label,
[data-theme="dark"] .server-specs-cell small,
[data-theme="dark"] .server-detail-list dt { color: #9aa1b9; }
[data-theme="dark"] .server-name-icon,
[data-theme="dark"] .server-type-badge,
[data-theme="dark"] .server-source-badge.internal { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .server-name-icon.vps,
[data-theme="dark"] .server-name-icon.shared_hosting,
[data-theme="dark"] .server-type-badge.vps,
[data-theme="dark"] .server-type-badge.shared_hosting,
[data-theme="dark"] .server-source-badge.external { background: #1a365d; color: #7dd3fc; }
[data-theme="dark"] .server-type-badge.docker,
[data-theme="dark"] .server-type-badge.lxc { background: #133a2e; color: #6ee7b7; }
[data-theme="dark"] .server-allocation-note { color: #a5b4fc !important; }
[data-theme="dark"] .server-allocation-note.overcommit { color: #fca5a5 !important; }
[data-theme="dark"] .server-status-pill.active { background: #133a2e; color: #6ee7b7; }
[data-theme="dark"] .server-status-pill.inactive { background: #3d1c24; color: #fca5a5; }
[data-theme="dark"] .server-status-pill.planned { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .server-status-pill.retired { background: #2b2f3e; color: #cbd5e1; }
[data-theme="dark"] .server-table-wrap .server-action.edit { color: #e5e5f5; }
[data-theme="dark"] .server-table-wrap .server-action:hover { background: #34374b; }
[data-theme="dark"] .server-modal-header,
[data-theme="dark"] .server-modal-footer,
[data-theme="dark"] .server-section-heading,
[data-theme="dark"] .server-detail-list div { border-color: #393e50; }
[data-theme="dark"] .server-pagination button.active { background: #5548e8; color: #fff; }
[data-theme="dark"] .server-switch-track { background: #3b4259; }
[data-theme="dark"] .server-switch.on .server-switch-track { background: #12b886; }
[data-theme="dark"] .server-switch { color: #aeb3cb; }
[data-theme="dark"] .server-switch.on { color: #6ee7b7; }
</style>
