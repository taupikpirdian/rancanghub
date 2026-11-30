<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../layouts/DashboardLayout.vue';
import { useAlert } from '../../lib/useAlert';
import { useUnsavedChanges } from '../../lib/useUnsavedChanges';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    clients: { type: Object, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
});

const page = usePage();
const alert = useAlert();
const clientsUrl = computed(() => page.props.navigation.clients);
const canCreate = computed(() => Boolean(page.props.auth?.canCreateClients));
const canUpdate = computed(() => Boolean(page.props.auth?.canUpdateClients));
const canDelete = computed(() => Boolean(page.props.auth?.canDeleteClients));

function formatDate(value, withTime = false) {
    if (!value) {
        return '-';
    }
    const date = new Date(value.length === 10 ? `${value}T00:00:00` : value);
    return date.toLocaleString('id-ID', withTime
        ? { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
        : { day: '2-digit', month: 'short', year: 'numeric' });
}

function typeLabel(type) {
    return type === 'company' ? 'Company' : 'Individual';
}

function statusLabel(status) {
    return status === 'active' ? 'Aktif' : 'Nonaktif';
}

/* ---------- List: search, filters, pagination (server side) ---------- */
const searchTerm = ref(props.filters.search ?? '');
const typeFilter = ref(props.filters.type ?? '');
const statusFilter = ref(props.filters.status ?? '');
const isLoading = ref(false);
let searchTimer = null;

function currentParams(extra = {}) {
    return Object.fromEntries(Object.entries({
        search: searchTerm.value.trim(),
        type: typeFilter.value,
        status: statusFilter.value,
        ...extra,
    }).filter(([, value]) => value !== '' && value !== null && value !== undefined));
}

function visit(params) {
    router.get(clientsUrl.value, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['clients', 'filters'],
        onStart: () => { isLoading.value = true; },
        onFinish: () => { isLoading.value = false; },
    });
}

watch(searchTerm, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => visit(currentParams()), 350);
});
watch([typeFilter, statusFilter], () => visit(currentParams()));

const meta = computed(() => props.clients.meta);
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

function reloadClients() {
    visit(currentParams({ page: meta.value.current_page }));
}

/* ---------- Status Toggle ---------- */
const togglingId = ref(null);

async function toggleStatus(client) {
    if (!canUpdate.value) {
        return;
    }

    const nextStatus = client.status === 'active' ? 'inactive' : 'active';
    const activate = nextStatus === 'active';
    const confirmed = await alert.confirm({
        title: activate ? 'Aktifkan client?' : 'Nonaktifkan client?',
        text: activate
            ? `${client.name} akan ditandai sebagai aktif.`
            : `${client.name} akan ditandai sebagai nonaktif.`,
        confirmButtonText: activate ? 'Ya, aktifkan' : 'Ya, nonaktifkan',
    });
    if (!confirmed) {
        return;
    }

    router.patch(`${clientsUrl.value}/${client.id}/status`, { status: nextStatus }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { togglingId.value = client.id; },
        onFinish: () => { togglingId.value = null; },
        onSuccess: () => alert.success(activate ? `Client ${client.name} diaktifkan.` : `Client ${client.name} dinonaktifkan.`),
        onError: errors => alert.error(errors.status ?? 'Status client gagal diperbarui.'),
    });
}

/* ---------- Delete ---------- */
async function deleteClient(client) {
    if (!canDelete.value) {
        return;
    }

    const confirmed = await alert.confirm({
        title: 'Hapus client?',
        text: `Client "${client.name}" (${client.code}) akan dihapus dari daftar aktif.`,
        confirmButtonText: 'Ya, hapus',
    });
    if (!confirmed) {
        return;
    }

    router.delete(`${clientsUrl.value}/${client.id}`, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => alert.success(`Client ${client.name} berhasil dihapus.`),
        onError: errors => alert.error(errors.client ?? 'Client gagal dihapus.'),
    });
}

/* ---------- Modal: create, edit, view ---------- */
const modalMode = ref(null);
const selectedClient = ref(null);

const form = useForm({
    name: '',
    type: 'company',
    status: 'active',
    pic_name: '',
    phone: '',
    email: '',
    address: '',
    billing_email: '',
    tax_number: '',
    notes: '',
});
useUnsavedChanges(form, modalMode);

const modalTitle = computed(() => ({
    create: 'Tambah Client',
    edit: 'Ubah Client',
    view: 'Detail Client',
})[modalMode.value] ?? '');

function openCreate() {
    if (!canCreate.value) {
        return;
    }

    selectedClient.value = null;
    form.defaults({
        name: '',
        type: 'company',
        status: 'active',
        pic_name: '',
        phone: '',
        email: '',
        address: '',
        billing_email: '',
        tax_number: '',
        notes: '',
    });
    form.reset();
    form.clearErrors();
    modalMode.value = 'create';
}

function openClient(client, mode) {
    if (mode === 'edit' && !canUpdate.value) {
        return;
    }

    selectedClient.value = client;
    form.defaults({
        name: client.name ?? '',
        type: client.type ?? 'company',
        status: client.status ?? 'active',
        pic_name: client.pic_name ?? '',
        phone: client.phone ?? '',
        email: client.email ?? '',
        address: client.address ?? '',
        billing_email: client.billing_email ?? '',
        tax_number: client.tax_number ?? '',
        notes: client.notes ?? '',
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
    if (form.processing) {
        return;
    }

    const mode = modalMode.value;
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            const name = form.name.trim();
            modalMode.value = null;
            alert.success(mode === 'create'
                ? `Client ${name} berhasil ditambahkan.`
                : `Client ${name} berhasil diperbarui.`);
        },
        onError: () => alert.error('Periksa kembali isian yang ditandai merah.', { title: 'Data Belum Lengkap' }),
    };

    if (mode === 'create') {
        form.post(clientsUrl.value, options);
    } else {
        form.put(`${clientsUrl.value}/${selectedClient.value.id}`, options);
    }
}

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});
</script>

<template>
    <Head title="Client" />
    <section class="client-page gv-data-table">
        <nav class="client-breadcrumb" aria-label="Breadcrumb">
            <span>MASTER DATA</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i><strong>Client</strong>
        </nav>
        <div class="client-heading">
            <div class="client-heading-main">
                <span class="client-heading-icon"><i class="ri-briefcase-4-line" aria-hidden="true"></i></span>
                <div>
                    <h1>Client</h1>
                    <p>Kelola data client perusahaan maupun individu yang menggunakan layanan.</p>
                </div>
            </div>
            <button v-if="canCreate" type="button" class="client-add-button" @click="openCreate">
                <i class="ri-add-line" aria-hidden="true"></i>Tambah Client
            </button>
        </div>

        <div class="client-card">
            <div class="client-toolbar">
                <label class="client-search">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <input
                        v-model="searchTerm"
                        type="search"
                        placeholder="Cari kode, nama, PIC, telepon, atau email..."
                        aria-label="Cari client"
                    />
                </label>
                <label class="client-filter">
                    <i class="ri-building-2-line" aria-hidden="true"></i>
                    <select v-model="typeFilter" aria-label="Filter tipe client">
                        <option value="">Semua Tipe</option>
                        <option v-for="option in options.types" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <label class="client-filter client-filter-sm">
                    <i class="ri-toggle-line" aria-hidden="true"></i>
                    <select v-model="statusFilter" aria-label="Filter status client">
                        <option value="">Semua Status</option>
                        <option v-for="option in options.statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <button type="button" class="client-refresh" aria-label="Muat ulang client" title="Muat ulang" @click="reloadClients">
                    <i class="ri-refresh-line" :class="{ 'client-spin': isLoading }" aria-hidden="true"></i>
                </button>
            </div>

            <div class="client-table-area">
                <div class="table-responsive client-table-wrap" :class="{ 'client-loading': isLoading }">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">No</th>
                                <th scope="col">Client Name</th>
                                <th scope="col">Client Code</th>
                                <th scope="col">Type</th>
                                <th scope="col">PIC</th>
                                <th scope="col">Phone</th>
                                <th scope="col">Email</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(client, index) in clients.data" :key="client.id">
                                <td class="text-center"><span class="row-number">{{ (meta.from ?? 1) + index }}</span></td>
                                <td>
                                    <div class="client-name-cell">
                                        <span class="client-name-icon" :class="client.type">
                                            <i :class="client.type === 'company' ? 'ri-building-line' : 'ri-user-line'" aria-hidden="true"></i>
                                        </span>
                                        <div class="client-name-text">
                                            <strong>{{ client.name }}</strong>
                                            <small v-if="client.tax_number">NPWP: {{ client.tax_number }}</small>
                                            <small v-else>{{ client.billing_email ? `Billing: ${client.billing_email}` : 'Tanpa NPWP' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><code class="client-code">{{ client.code }}</code></td>
                                <td>
                                    <span class="client-type-badge" :class="client.type">
                                        <i :class="client.type === 'company' ? 'ri-building-4-line' : 'ri-user-3-line'" aria-hidden="true"></i>
                                        {{ typeLabel(client.type) }}
                                    </span>
                                </td>
                                <td>{{ client.pic_name || '-' }}</td>
                                <td>{{ client.phone || '-' }}</td>
                                <td>
                                    <div class="client-email-cell">
                                        <span>{{ client.email || '-' }}</span>
                                        <small v-if="client.billing_email && client.billing_email !== client.email">
                                            Bill: {{ client.billing_email }}
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <button
                                        v-if="canUpdate"
                                        type="button"
                                        role="switch"
                                        class="client-switch"
                                        :class="{ on: client.status === 'active' }"
                                        :aria-checked="client.status === 'active'"
                                        :aria-label="`${client.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'} ${client.name}`"
                                        :disabled="togglingId === client.id"
                                        @click="toggleStatus(client)"
                                    >
                                        <span class="client-switch-track"><span class="client-switch-thumb"></span></span>
                                        <span>{{ statusLabel(client.status) }}</span>
                                    </button>
                                    <span v-else class="client-status-pill" :class="client.status">
                                        <span class="status-dot"></span>
                                        {{ statusLabel(client.status) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="client-actions">
                                        <button type="button" class="client-action view" @click="openClient(client, 'view')">
                                            <i class="ri-eye-line" aria-hidden="true"></i>Lihat
                                        </button>
                                        <button v-if="canUpdate" type="button" class="client-action edit" @click="openClient(client, 'edit')">
                                            <i class="ri-pencil-line" aria-hidden="true"></i>Edit
                                        </button>
                                        <button v-if="canDelete" type="button" class="client-action delete" @click="deleteClient(client)">
                                            <i class="ri-delete-bin-line" aria-hidden="true"></i>Hapus
                                        </button>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="clients.data.length === 0" class="client-empty">Tidak ada client yang sesuai.</div>
            </div>

            <div class="client-table-footer">
                <span>Menampilkan {{ meta.from ?? 0 }} – {{ meta.to ?? 0 }} dari {{ meta.total }} client</span>
                <nav class="client-pagination" aria-label="Halaman client">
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
        <Transition name="client-dialog">
            <div v-if="modalMode" class="client-modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
                <div class="modal-dialog modal-dialog-centered" role="dialog" aria-modal="true" :aria-label="modalTitle">
                    <div class="modal-content client-modal">
                        <div class="client-modal-header">
                            <span class="client-modal-icon">
                                <i :class="modalMode === 'view' ? 'ri-eye-line' : modalMode === 'edit' ? 'ri-pencil-line' : 'ri-add-line'" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h2>{{ modalTitle }}</h2>
                                <p>
                                    {{ modalMode === 'create'
                                        ? 'Tambahkan client perusahaan atau individu baru.'
                                        : modalMode === 'edit'
                                            ? `Perbarui informasi client (${selectedClient?.code ?? ''}).`
                                            : 'Informasi lengkap data client.' }}
                                </p>
                            </div>
                            <button type="button" class="client-modal-close" aria-label="Tutup" @click="closeModal">
                                <i class="ri-close-line" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form v-if="modalMode !== 'view'" @submit.prevent="submit">
                            <div class="client-modal-body">
                                <div class="form-section">
                                    <h3>General Information</h3>
                                    <div class="form-grid">
                                        <div v-if="modalMode === 'edit' && selectedClient" class="form-group full-width">
                                            <label>Client Code</label>
                                            <div class="client-readonly-code">
                                                <code>{{ selectedClient.code }}</code>
                                                <small>Dibuat otomatis oleh sistem dan bersifat permanen.</small>
                                            </div>
                                        </div>
                                        <div class="form-group full-width">
                                            <label for="client-name">Client Name <span>*</span></label>
                                            <input
                                                id="client-name"
                                                v-model="form.name"
                                                type="text"
                                                :class="{ invalid: fieldError('name') }"
                                                placeholder="Contoh: PT Nusantara Digital atau Budi Santoso"
                                                maxlength="150"
                                            />
                                            <p v-if="fieldError('name')" class="client-error">{{ fieldError('name') }}</p>
                                        </div>
                                        <div class="form-group">
                                            <label for="client-type">Client Type <span>*</span></label>
                                            <select id="client-type" v-model="form.type" :class="{ invalid: fieldError('type') }">
                                                <option v-for="option in options.types" :key="option.value" :value="option.value">{{ option.label }}</option>
                                            </select>
                                            <p v-if="fieldError('type')" class="client-error">{{ fieldError('type') }}</p>
                                        </div>
                                        <div class="form-group">
                                            <label for="client-status">Status <span>*</span></label>
                                            <select id="client-status" v-model="form.status" :class="{ invalid: fieldError('status') }">
                                                <option v-for="option in options.statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                                            </select>
                                            <p v-if="fieldError('status')" class="client-error">{{ fieldError('status') }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h3>Contact Information</h3>
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label for="client-pic">PIC Name</label>
                                            <input
                                                id="client-pic"
                                                v-model="form.pic_name"
                                                type="text"
                                                :class="{ invalid: fieldError('pic_name') }"
                                                placeholder="Nama penanggung jawab"
                                                maxlength="150"
                                            />
                                            <p v-if="fieldError('pic_name')" class="client-error">{{ fieldError('pic_name') }}</p>
                                        </div>
                                        <div class="form-group">
                                            <label for="client-phone">Phone / WhatsApp</label>
                                            <input
                                                id="client-phone"
                                                v-model="form.phone"
                                                type="text"
                                                :class="{ invalid: fieldError('phone') }"
                                                placeholder="Contoh: 081234567890"
                                                maxlength="30"
                                            />
                                            <p v-if="fieldError('phone')" class="client-error">{{ fieldError('phone') }}</p>
                                        </div>
                                        <div class="form-group full-width">
                                            <label for="client-email">Email</label>
                                            <input
                                                id="client-email"
                                                v-model="form.email"
                                                type="email"
                                                :class="{ invalid: fieldError('email') }"
                                                placeholder="email@perusahaan.com"
                                                maxlength="255"
                                            />
                                            <p v-if="fieldError('email')" class="client-error">{{ fieldError('email') }}</p>
                                        </div>
                                        <div class="form-group full-width">
                                            <label for="client-address">Address</label>
                                            <textarea
                                                id="client-address"
                                                v-model="form.address"
                                                rows="2"
                                                :class="{ invalid: fieldError('address') }"
                                                maxlength="2000"
                                                placeholder="Alamat lengkap client"
                                            ></textarea>
                                            <p v-if="fieldError('address')" class="client-error">{{ fieldError('address') }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h3>Billing Information</h3>
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label for="client-billing-email">Billing Email</label>
                                            <input
                                                id="client-billing-email"
                                                v-model="form.billing_email"
                                                type="email"
                                                :class="{ invalid: fieldError('billing_email') }"
                                                placeholder="billing@perusahaan.com (opsional)"
                                                maxlength="255"
                                            />
                                            <small class="field-hint">Jika kosong, email utama dapat digunakan sebagai fallback penagihan.</small>
                                            <p v-if="fieldError('billing_email')" class="client-error">{{ fieldError('billing_email') }}</p>
                                        </div>
                                        <div class="form-group">
                                            <label for="client-tax">Tax Number / NPWP</label>
                                            <input
                                                id="client-tax"
                                                v-model="form.tax_number"
                                                type="text"
                                                :class="{ invalid: fieldError('tax_number') }"
                                                placeholder="Contoh: 01.234.567.8-901.000"
                                                maxlength="50"
                                            />
                                            <p v-if="fieldError('tax_number')" class="client-error">{{ fieldError('tax_number') }}</p>
                                        </div>
                                        <div class="form-group full-width">
                                            <label for="client-notes">Notes</label>
                                            <textarea
                                                id="client-notes"
                                                v-model="form.notes"
                                                rows="3"
                                                :class="{ invalid: fieldError('notes') }"
                                                maxlength="2000"
                                                placeholder="Catatan tambahan terkait layanan atau administrasi"
                                            ></textarea>
                                            <p v-if="fieldError('notes')" class="client-error">{{ fieldError('notes') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="client-modal-footer">
                                <button type="button" class="client-cancel-button" :disabled="form.processing" @click="closeModal">Batal</button>
                                <button type="submit" class="client-save-button" :disabled="form.processing">
                                    <i class="ri-save-line" aria-hidden="true"></i>{{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>

                        <div v-else-if="selectedClient" class="client-modal-body">
                            <div class="detail-section">
                                <h3>General Information</h3>
                                <dl class="client-detail-list">
                                    <div>
                                        <dt>Client Code</dt>
                                        <dd><code class="client-code">{{ selectedClient.code }}</code></dd>
                                    </div>
                                    <div>
                                        <dt>Client Name</dt>
                                        <dd><strong>{{ selectedClient.name }}</strong></dd>
                                    </div>
                                    <div>
                                        <dt>Client Type</dt>
                                        <dd>
                                            <span class="client-type-badge" :class="selectedClient.type">
                                                <i :class="selectedClient.type === 'company' ? 'ri-building-4-line' : 'ri-user-3-line'" aria-hidden="true"></i>
                                                {{ typeLabel(selectedClient.type) }}
                                            </span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Status</dt>
                                        <dd>
                                            <span class="client-status-pill" :class="selectedClient.status">
                                                <span class="status-dot"></span>
                                                {{ statusLabel(selectedClient.status) }}
                                            </span>
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="detail-section">
                                <h3>Contact Information</h3>
                                <dl class="client-detail-list">
                                    <div>
                                        <dt>PIC Name</dt>
                                        <dd>{{ selectedClient.pic_name || '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Phone / WhatsApp</dt>
                                        <dd>{{ selectedClient.phone || '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Email</dt>
                                        <dd>{{ selectedClient.email || '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Address</dt>
                                        <dd class="pre-wrap">{{ selectedClient.address || '-' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="detail-section">
                                <h3>Billing Information</h3>
                                <dl class="client-detail-list">
                                    <div>
                                        <dt>Billing Email</dt>
                                        <dd>
                                            <template v-if="selectedClient.billing_email">{{ selectedClient.billing_email }}</template>
                                            <template v-else-if="selectedClient.email">
                                                {{ selectedClient.email }}
                                                <small class="fallback-note">(Fallback dari Email Utama)</small>
                                            </template>
                                            <template v-else>-</template>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Tax Number / NPWP</dt>
                                        <dd>{{ selectedClient.tax_number || '-' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="detail-section">
                                <h3>Additional Information</h3>
                                <dl class="client-detail-list">
                                    <div>
                                        <dt>Notes</dt>
                                        <dd class="pre-wrap">{{ selectedClient.notes || '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Created At</dt>
                                        <dd>{{ formatDate(selectedClient.created_at, true) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Last Updated</dt>
                                        <dd>{{ formatDate(selectedClient.updated_at, true) }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                        <div v-if="modalMode === 'view'" class="client-modal-footer">
                            <button type="button" class="client-cancel-button" @click="closeModal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.client-page {
    padding: 22px 12px 26px;
    color: #17133c;
}
.client-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 18px;
    color: #666a9e;
    font-size: 14px;
}
.client-breadcrumb strong { color: #17133c; }
.client-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 28px;
}
.client-heading-main { display: flex; align-items: center; gap: 20px; }
.client-heading-icon,
.client-modal-icon {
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
.client-heading h1 { margin: 0 0 3px; font-size: 30px; font-weight: 800; line-height: 1.15; }
.client-heading p { margin: 0; color: #666a9e; font-size: 16px; }
.client-add-button,
.client-save-button {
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
.client-add-button:hover,
.client-save-button:hover { background: #4638d5; }
.client-add-button i { font-size: 20px; }
.client-card {
    overflow: hidden;
    border: 1px solid #eeeef8;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 8px 22px #16124b0d;
}
.client-toolbar { display: flex; align-items: center; gap: 12px; padding: 16px; flex-wrap: wrap; }
.client-search,
.client-filter {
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
.client-search { width: 320px; max-width: 100%; flex: 1 1 260px; }
.client-filter { width: 190px; max-width: 100%; }
.client-filter-sm { width: 170px; }
.client-search i,
.client-filter i { flex: none; font-size: 19px; }
.client-search input,
.client-filter select { width: 100%; border: 0; outline: 0; background: transparent; color: #17133c; font-size: 14px; }
.client-search input::placeholder { color: #767ba8; }
.client-filter select { appearance: none; cursor: pointer; }
.client-refresh {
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
.client-refresh:hover { background: #f2f2ff; }
.client-table-area { padding: 0 10px; }
.client-table-wrap { border: 1px solid #ececf7; border-radius: 11px; }
.client-table-wrap.client-loading { opacity: .55; transition: opacity .15s ease; }
.client-table-wrap :deep(table) { width: 100%; min-width: 960px; margin: 0; color: #17133c; }
.client-table-wrap :deep(th) {
    padding: 16px 14px;
    border: 0;
    background: #f7f7fc;
    color: #15152c;
    font-size: 14px;
    font-weight: 750;
    white-space: nowrap;
}
.client-table-wrap :deep(th:first-child),
.client-table-wrap :deep(td:first-child) { width: 60px; text-align: center; }
.client-table-wrap :deep(th:last-child) { min-width: 220px; text-align: center; }
.client-table-wrap :deep(td) { padding: 12px 14px; border-color: #ececf7; vertical-align: middle; font-size: 14px; }
.client-table-wrap :deep(tbody tr:last-child td) { border-bottom: 0; }
.client-table-wrap :deep(tbody tr:nth-child(even)) { background: #f4f4ff; }
.client-table-wrap :deep(tbody tr:hover) { background: #eeeefe; }
.client-table-wrap :deep(.row-number) { font-weight: 600; color: #666a9e; font-size: 14px; }

.client-name-cell { display: flex; align-items: center; gap: 12px; }
.client-name-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    font-size: 19px;
    flex: none;
}
.client-name-icon.company { background: #eef0ff; color: #5548e8; }
.client-name-icon.individual { background: #e8f6ff; color: #0284c7; }
.client-name-text { display: flex; flex-direction: column; min-width: 0; }
.client-name-text strong { font-size: 14px; color: #17133c; }
.client-name-text small { color: #767ba8; font-size: 12px; }

.client-code {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 6px;
    background: #f3f4fa;
    color: #3a329b;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.client-email-cell { display: flex; flex-direction: column; gap: 2px; }
.client-email-cell small { color: #767ba8; font-size: 12px; }

.client-type-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.client-type-badge.company { background: #eef0ff; color: #4638d5; }
.client-type-badge.individual { background: #e0f2fe; color: #0369a1; }

.client-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}
.client-status-pill.active { background: #e6fcf5; color: #0ca678; }
.client-status-pill.inactive { background: #fff5f5; color: #fa5252; }
.status-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

.client-switch { display: inline-flex; align-items: center; gap: 8px; padding: 2px; border: 0; background: transparent; color: #6b7280; font-size: 13px; font-weight: 700; cursor: pointer; }
.client-switch.on { color: #0b8a63; }
.client-switch:disabled { opacity: .55; cursor: wait; }
.client-switch:focus-visible { outline: 2px solid #5548e8; outline-offset: 2px; border-radius: 20px; }
.client-switch-track { position: relative; width: 38px; height: 22px; flex: none; border-radius: 20px; background: #cfd3e3; transition: background .15s ease; }
.client-switch.on .client-switch-track { background: #12b886; }
.client-switch-thumb { position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px #0000003d; transition: transform .15s ease; }
.client-switch.on .client-switch-thumb { transform: translateX(16px); }

.client-table-wrap :deep(.client-actions) { display: flex; justify-content: center; gap: 8px; white-space: nowrap; }
.client-table-wrap :deep(.client-action) { display: inline-flex; align-items: center; gap: 6px; min-height: 32px; padding: 0 10px; border: 1px solid; border-radius: 7px; background: transparent; font-size: 13px; font-weight: 700; }
.client-table-wrap :deep(.client-action i) { font-size: 16px; }
.client-table-wrap :deep(.client-action.view) { border-color: #6961f0; color: #5147e6; }
.client-table-wrap :deep(.client-action.edit) { border-color: #9697b0; color: #2f3053; }
.client-table-wrap :deep(.client-action.delete) { border-color: #fb597e; color: #ef2f5c; }
.client-table-wrap :deep(.client-action:not(:disabled):hover) { background: #f0f0ff; }
.client-table-wrap :deep(.client-action.delete:not(:disabled):hover) { background: #fff0f3; }

.client-empty { padding: 26px 14px; color: #77799f; text-align: center; }
.client-table-footer { display: flex; justify-content: space-between; align-items: center; gap: 15px; padding: 22px; font-size: 14px; }
.client-pagination { display: flex; align-items: center; gap: 5px; }
.client-pagination button { display: grid; place-items: center; min-width: 38px; height: 40px; padding: 0 7px; border: 1px solid #e2e3f2; border-radius: 8px; background: #fff; color: #30305d; }
.client-pagination button.active { border-color: #5548e8; background: #5548e8; color: #fff; }
.client-pagination button:disabled { opacity: .45; cursor: not-allowed; }
.client-pagination button:not(:disabled):hover { border-color: #5548e8; }
.client-pagination i { font-size: 20px; }
.client-spin { animation: client-spin .8s linear infinite; }
@keyframes client-spin { to { transform: rotate(360deg); } }

.client-modal-backdrop {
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
.client-dialog-enter-active,
.client-dialog-leave-active { transition: opacity .24s ease; }
.client-dialog-enter-from,
.client-dialog-leave-to { opacity: 0; }
.client-dialog-enter-active .modal-dialog,
.client-dialog-leave-active .modal-dialog { transition: opacity .24s ease, transform .24s cubic-bezier(.2, .8, .2, 1); }
.client-dialog-enter-from .modal-dialog,
.client-dialog-leave-to .modal-dialog { opacity: 0; transform: translateY(16px) scale(.97); }
.client-modal-backdrop .modal-dialog { width: min(100%, 700px); margin: auto; }
.client-modal { overflow: hidden; border: 0; border-radius: 17px; background: #fff; color: #17133c; box-shadow: 0 20px 70px #100c3e40; }
.client-modal-header { display: flex; align-items: center; gap: 16px; padding: 22px 26px; border-bottom: 1px solid #ececf7; }
.client-modal-icon { width: 48px; height: 48px; font-size: 23px; }
.client-modal-header h2 { margin: 0 0 3px; font-size: 20px; font-weight: 800; }
.client-modal-header p { margin: 0; color: #77799f; font-size: 14px; }
.client-modal-close { display: grid; place-items: center; width: 32px; height: 32px; margin: -12px -12px auto auto; border: 0; border-radius: 8px; background: transparent; color: #73759b; font-size: 24px; }
.client-modal-close:hover { background: #f0f0ff; }
.client-modal-body { padding: 24px 26px; max-height: calc(85vh - 160px); overflow-y: auto; display: flex; flex-direction: column; gap: 22px; }

.form-section h3,
.detail-section h3 {
    margin: 0 0 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid #ececf7;
    color: #4638d5;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.client-readonly-code {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 13px;
    border: 1px dashed #cdd0e9;
    border-radius: 8px;
    background: #f8f9fd;
    flex-wrap: wrap;
}
.client-readonly-code code { font-weight: 700; color: #3a329b; }
.client-readonly-code small { color: #767ba8; font-size: 12px; }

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
.form-group textarea {
    height: auto;
    padding: 10px 13px;
}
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
.field-hint { margin-top: 5px; color: #767ba8; font-size: 12px; }
.client-error { min-height: 18px; margin: 5px 0 0; font-size: 12px; color: #ed315b; }

.client-detail-list { margin: 0; }
.client-detail-list div { display: grid; grid-template-columns: 170px 1fr; gap: 14px; padding: 10px 0; border-bottom: 1px solid #eeeefa; font-size: 13px; }
.client-detail-list div:last-child { border-bottom: 0; }
.client-detail-list dt { color: #77799f; font-weight: 600; }
.client-detail-list dd { margin: 0; color: #17133c; }
.client-detail-list dd.pre-wrap { white-space: pre-wrap; }
.fallback-note { margin-left: 6px; color: #767ba8; font-size: 12px; }

.client-modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 18px 26px 22px; border-top: 1px solid #ececf7; }
.client-cancel-button { min-height: 44px; padding: 0 20px; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #30305d; font-weight: 700; }
.client-save-button { min-height: 44px; }
.client-save-button:disabled,
.client-cancel-button:disabled { opacity: .65; cursor: wait; }

@media (max-width: 767px) {
    .client-page { padding: 18px 0 24px; }
    .client-heading { align-items: flex-start; flex-direction: column; }
    .client-heading h1 { font-size: 25px; }
    .client-heading p { font-size: 14px; }
    .client-add-button { width: 100%; }
    .client-toolbar { flex-wrap: wrap; gap: 10px; }
    .client-search { flex: 1 1 100%; width: 100%; }
    .client-filter, .client-filter-sm { flex: 1 1 auto; width: 100%; }
    .form-grid { grid-template-columns: 1fr; }
    .client-detail-list div { grid-template-columns: 1fr; gap: 4px; }
    .client-table-footer { align-items: flex-start; flex-direction: column; }
    .client-pagination { flex-wrap: wrap; }
}
</style>

<style>
[data-theme="dark"] .client-page,
[data-theme="dark"] .client-breadcrumb strong { color: #f4f4f5; }
[data-theme="dark"] .client-card,
[data-theme="dark"] .client-modal { background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .client-search,
[data-theme="dark"] .client-filter,
[data-theme="dark"] .client-refresh,
[data-theme="dark"] .client-pagination button,
[data-theme="dark"] .client-cancel-button { border-color: #3b4259; background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .client-search input,
[data-theme="dark"] .client-filter select,
[data-theme="dark"] .form-group input,
[data-theme="dark"] .form-group select,
[data-theme="dark"] .form-group textarea { background-color: #20242c; color: #f4f4f5; border-color: #3b4259; }
[data-theme="dark"] .client-table-wrap { border-color: #393e50; }
[data-theme="dark"] .client-table-wrap table {
    --bs-table-bg: transparent;
    --bs-table-color: #f4f4f5;
    --bs-table-border-color: #393e50;
    color: #f4f4f5;
}
[data-theme="dark"] .client-table-wrap th { background: #292d3b; color: #f4f4f5; }
[data-theme="dark"] .client-table-wrap td { border-color: #393e50; background: #1e2227; color: #f4f4f5; box-shadow: none; }
[data-theme="dark"] .client-table-wrap tbody tr:nth-child(even) td { background: #2b2d44; }
[data-theme="dark"] .client-table-wrap tbody tr:hover td { background: #34374b; }
[data-theme="dark"] .client-table-wrap .row-number { color: #aaa4ff; }
[data-theme="dark"] .client-name-text strong,
[data-theme="dark"] .client-detail-list dd,
[data-theme="dark"] .form-group label { color: #f4f4f5; }
[data-theme="dark"] .client-name-text small,
[data-theme="dark"] .client-email-cell small,
[data-theme="dark"] .client-detail-list dt,
[data-theme="dark"] .field-hint,
[data-theme="dark"] .fallback-note,
[data-theme="dark"] .client-readonly-code small { color: #9aa1b9; }
[data-theme="dark"] .client-code { background: #2b2f3f; color: #c4bfff; }
[data-theme="dark"] .client-readonly-code { background: #242834; border-color: #3b4259; }
[data-theme="dark"] .client-readonly-code code { color: #c4bfff; }
[data-theme="dark"] .client-name-icon.company,
[data-theme="dark"] .client-type-badge.company { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .client-name-icon.individual,
[data-theme="dark"] .client-type-badge.individual { background: #1a365d; color: #7dd3fc; }
[data-theme="dark"] .client-status-pill.active { background: #133a2e; color: #6ee7b7; }
[data-theme="dark"] .client-status-pill.inactive { background: #3d1c24; color: #fca5a5; }
[data-theme="dark"] .client-table-wrap .client-action.edit { color: #e5e5f5; }
[data-theme="dark"] .client-table-wrap .client-action:hover { background: #34374b; }
[data-theme="dark"] .client-modal-header,
[data-theme="dark"] .client-modal-footer,
[data-theme="dark"] .client-detail-list div,
[data-theme="dark"] .form-section h3,
[data-theme="dark"] .detail-section h3 { border-color: #393e50; }
[data-theme="dark"] .form-section h3,
[data-theme="dark"] .detail-section h3 { color: #a5b4fc; }
[data-theme="dark"] .client-pagination button.active { background: #5548e8; color: #fff; }
[data-theme="dark"] .client-switch-track { background: #3b4259; }
[data-theme="dark"] .client-switch.on .client-switch-track { background: #12b886; }
[data-theme="dark"] .client-switch { color: #aeb3cb; }
[data-theme="dark"] .client-switch.on { color: #6ee7b7; }
</style>
