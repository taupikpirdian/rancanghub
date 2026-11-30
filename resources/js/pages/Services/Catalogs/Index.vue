<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../../layouts/DashboardLayout.vue';
import CategoryManagementModal from '../Components/CategoryManagementModal.vue';
import ServiceCatalogForm from '../Components/ServiceCatalogForm.vue';
import { useAlert } from '../../../lib/useAlert';
import { useUnsavedChanges } from '../../../lib/useUnsavedChanges';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    catalogs: { type: Object, required: true },
    categories: { type: Array, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
});

const page = usePage();
const alert = useAlert();

const catalogsUrl = computed(() => page.props.navigation.serviceCatalogs);
const canViewCategories = computed(() => Boolean(page.props.auth?.canViewServiceCategories));
const canCreate = computed(() => Boolean(page.props.auth?.canCreateServiceCatalogs));
const canUpdate = computed(() => Boolean(page.props.auth?.canUpdateServiceCatalogs));
const canDelete = computed(() => Boolean(page.props.auth?.canDeleteServiceCatalogs));

const CYCLE_LABELS = {
    monthly: 'Monthly',
    quarterly: 'Quarterly',
    semi_annually: 'Every 6 Months',
    yearly: 'Yearly',
};

function billingTypeLabel(type) {
    return type === 'recurring' ? 'Recurring' : 'One Time';
}

function billingCycleLabel(catalog) {
    if (catalog.billing_type === 'one_time' || !catalog.billing_cycle) {
        return '-';
    }
    return CYCLE_LABELS[catalog.billing_cycle] ?? catalog.billing_cycle;
}

function formatMoneyString(decimalString, currency) {
    if (decimalString === null || decimalString === undefined || decimalString === '') {
        return 'Custom Pricing';
    }

    const raw = String(decimalString).trim();
    const [intRaw = '0', decRaw = '00'] = raw.split('.');
    const intDigits = intRaw.replace(/^0+(?=\d)/, '') || '0';
    const decDigits = decRaw.padEnd(2, '0').slice(0, 2);

    if (intDigits === '0' && decDigits === '00') {
        return 'Free';
    }

    const groupedInt = intDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const formattedAmount = decDigits === '00'
        ? groupedInt
        : `${groupedInt},${decDigits.replace(/0+$/, '')}`;

    return currency === 'IDR' ? `Rp${formattedAmount}` : `${currency} ${formattedAmount}`;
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

/* ---------- List: search, filters, pagination (server side) ---------- */
const searchTerm = ref(props.filters.search ?? '');
const categoryFilter = ref(props.filters.category ?? '');
const billingTypeFilter = ref(props.filters.billing_type ?? '');
const billingCycleFilter = ref(props.filters.billing_cycle ?? '');
const statusFilter = ref(props.filters.status ?? '');
const isLoading = ref(false);
let searchTimer = null;

function currentParams(extra = {}) {
    return Object.fromEntries(Object.entries({
        search: searchTerm.value.trim(),
        category: categoryFilter.value,
        billing_type: billingTypeFilter.value,
        billing_cycle: billingCycleFilter.value,
        status: statusFilter.value,
        ...extra,
    }).filter(([, value]) => value !== '' && value !== null && value !== undefined));
}

function visit(params) {
    router.get(catalogsUrl.value, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['catalogs', 'categories', 'filters', 'options'],
        onStart: () => { isLoading.value = true; },
        onFinish: () => { isLoading.value = false; },
    });
}

watch(searchTerm, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => visit(currentParams()), 350);
});
watch([categoryFilter, billingTypeFilter, billingCycleFilter, statusFilter], () => visit(currentParams()));

const meta = computed(() => props.catalogs.meta);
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

function reloadCatalogs() {
    visit(currentParams({ page: meta.value.current_page }));
}

/* ---------- Status Toggle ---------- */
const togglingId = ref(null);

async function toggleStatus(catalog) {
    if (!canUpdate.value) {
        return;
    }

    const nextStatus = catalog.status === 'active' ? 'inactive' : 'active';
    const activate = nextStatus === 'active';
    const confirmed = await alert.confirm({
        title: activate ? 'Aktifkan layanan?' : 'Nonaktifkan layanan?',
        text: activate
            ? `Layanan ${catalog.name} akan diaktifkan untuk subscription baru.`
            : `Layanan ${catalog.name} tidak akan tersedia untuk subscription baru.`,
        confirmButtonText: activate ? 'Ya, aktifkan' : 'Ya, nonaktifkan',
    });
    if (!confirmed) {
        return;
    }

    router.patch(`${catalogsUrl.value}/${catalog.id}/status`, { status: nextStatus }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { togglingId.value = catalog.id; },
        onFinish: () => { togglingId.value = null; },
        onSuccess: () => alert.success(activate ? `Layanan ${catalog.name} diaktifkan.` : `Layanan ${catalog.name} dinonaktifkan.`),
        onError: errors => alert.error(errors.status ?? 'Status layanan gagal diperbarui.'),
    });
}

/* ---------- Delete ---------- */
async function deleteCatalog(catalog) {
    if (!canDelete.value) {
        return;
    }

    const confirmed = await alert.confirm({
        title: 'Hapus layanan?',
        text: `Layanan "${catalog.name}" (${catalog.code}) akan dihapus dari katalog aktif.`,
        confirmButtonText: 'Ya, hapus',
    });
    if (!confirmed) {
        return;
    }

    router.delete(`${catalogsUrl.value}/${catalog.id}`, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => alert.success(`Layanan ${catalog.name} berhasil dihapus.`),
        onError: errors => alert.error(errors.catalog ?? 'Layanan gagal dihapus.'),
    });
}

/* ---------- Modals: Category Management + Service Catalog ---------- */
const categoryModalOpen = ref(false);
const modalMode = ref(null);
const selectedCatalog = ref(null);

const firstActiveCategoryId = computed(() => {
    const active = (props.options.categories ?? []).find(category => category.status === 'active');
    return active ? active.id : '';
});

const form = useForm({
    service_category_id: '',
    name: '',
    description: '',
    billing_type: 'recurring',
    billing_cycle: 'monthly',
    billing_unit: 'Instance',
    default_price: null,
    currency: 'IDR',
    status: 'active',
    notes: '',
    maintenance_items: [],
});
useUnsavedChanges(form, modalMode);

const modalTitle = computed(() => ({
    create: 'Tambah Service',
    edit: 'Ubah Service',
    view: 'Detail Service',
})[modalMode.value] ?? '');

function openCreate() {
    if (!canCreate.value) {
        return;
    }

    selectedCatalog.value = null;
    form.defaults({
        service_category_id: firstActiveCategoryId.value,
        name: '',
        description: '',
        billing_type: 'recurring',
        billing_cycle: 'monthly',
        billing_unit: 'Instance',
        default_price: null,
        currency: 'IDR',
        status: 'active',
        notes: '',
        maintenance_items: [],
    });
    form.reset();
    form.clearErrors();
    modalMode.value = 'create';
}

function openCatalog(catalog, mode) {
    if (mode === 'edit' && !canUpdate.value) {
        return;
    }

    selectedCatalog.value = catalog;
    form.defaults({
        service_category_id: catalog.service_category_id ?? '',
        name: catalog.name ?? '',
        description: catalog.description ?? '',
        billing_type: catalog.billing_type ?? 'recurring',
        billing_cycle: catalog.billing_type === 'one_time' ? '' : (catalog.billing_cycle ?? 'monthly'),
        billing_unit: catalog.billing_unit ?? 'Instance',
        default_price: catalog.default_price,
        currency: catalog.currency ?? 'IDR',
        status: catalog.status ?? 'active',
        notes: catalog.notes ?? '',
        maintenance_items: [...(catalog.maintenance_items ?? [])],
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
                ? `Layanan ${name} berhasil ditambahkan.`
                : `Layanan ${name} berhasil diperbarui.`);
        },
        onError: () => alert.error('Periksa kembali isian yang ditandai merah.', { title: 'Data Belum Lengkap' }),
    };

    form.transform(data => ({
        ...data,
        billing_cycle: data.billing_type === 'one_time' ? null : data.billing_cycle,
    }));

    if (mode === 'create') {
        form.post(catalogsUrl.value, options);
    } else {
        form.put(`${catalogsUrl.value}/${selectedCatalog.value.id}`, options);
    }
}

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});
</script>

<template>
    <Head title="Service Catalog" />
    <section class="catalog-page gv-data-table">
        <nav class="catalog-breadcrumb" aria-label="Breadcrumb">
            <span>SERVICE MANAGEMENT</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i><strong>Service Catalog</strong>
        </nav>
        <div class="catalog-heading">
            <div class="catalog-heading-main">
                <span class="catalog-heading-icon"><i class="ri-stack-line" aria-hidden="true"></i></span>
                <div>
                    <h1>Service Catalog</h1>
                    <p>Kelola katalog master layanan dan kategori penawaran untuk client.</p>
                </div>
            </div>
            <div class="catalog-heading-actions">
                <button v-if="canViewCategories" type="button" class="catalog-secondary-button" @click="categoryModalOpen = true">
                    <i class="ri-folder-settings-line" aria-hidden="true"></i>Manage Categories
                </button>
                <button v-if="canCreate" type="button" class="catalog-add-button" @click="openCreate">
                    <i class="ri-add-line" aria-hidden="true"></i>Tambah Service
                </button>
            </div>
        </div>

        <div class="catalog-card">
            <div class="catalog-toolbar">
                <label class="catalog-search">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <input
                        v-model="searchTerm"
                        type="search"
                        placeholder="Cari kode, nama layanan, deskripsi, atau kategori..."
                        aria-label="Cari service catalog"
                    />
                </label>
                <label class="catalog-filter">
                    <i class="ri-folder-line" aria-hidden="true"></i>
                    <select v-model="categoryFilter" aria-label="Filter kategori">
                        <option value="">Semua Kategori</option>
                        <option v-for="category in options.categories" :key="category.id" :value="String(category.id)">
                            {{ category.name }}
                        </option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <label class="catalog-filter catalog-filter-sm">
                    <i class="ri-repeat-line" aria-hidden="true"></i>
                    <select v-model="billingTypeFilter" aria-label="Filter billing type">
                        <option value="">Semua Tipe</option>
                        <option v-for="option in options.billing_types" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <label class="catalog-filter catalog-filter-sm">
                    <i class="ri-calendar-event-line" aria-hidden="true"></i>
                    <select v-model="billingCycleFilter" aria-label="Filter billing cycle">
                        <option value="">Semua Siklus</option>
                        <option v-for="option in options.billing_cycles" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <label class="catalog-filter catalog-filter-xs">
                    <i class="ri-toggle-line" aria-hidden="true"></i>
                    <select v-model="statusFilter" aria-label="Filter status">
                        <option value="">Semua Status</option>
                        <option v-for="option in options.statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <button type="button" class="catalog-refresh" aria-label="Muat ulang service catalog" title="Muat ulang" @click="reloadCatalogs">
                    <i class="ri-refresh-line" :class="{ 'catalog-spin': isLoading }" aria-hidden="true"></i>
                </button>
            </div>

            <div class="catalog-table-area">
                <div class="table-responsive catalog-table-wrap" :class="{ 'catalog-loading': isLoading }">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">No</th>
                                <th scope="col">Service Name</th>
                                <th scope="col">Service Code</th>
                                <th scope="col">Category</th>
                                <th scope="col">Billing Type</th>
                                <th scope="col">Billing Cycle</th>
                                <th scope="col">Billing Unit</th>
                                <th scope="col">Default Price</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(catalog, index) in catalogs.data" :key="catalog.id">
                                <td class="text-center"><span class="row-number">{{ (meta.from ?? 1) + index }}</span></td>
                                <td>
                                    <div class="catalog-name-cell">
                                        <span class="catalog-name-icon" :class="catalog.billing_type">
                                            <i :class="catalog.billing_type === 'recurring' ? 'ri-loop-left-line' : 'ri-flashlight-line'" aria-hidden="true"></i>
                                        </span>
                                        <div class="catalog-name-text">
                                            <strong>{{ catalog.name }}</strong>
                                            <small>{{ catalog.description || 'Tanpa deskripsi' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><code class="catalog-code">{{ catalog.code }}</code></td>
                                <td>
                                    <span class="catalog-category-badge" :class="{ inactive: catalog.category_status === 'inactive' }">
                                        {{ catalog.category_name || '-' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="catalog-type-badge" :class="catalog.billing_type">
                                        {{ billingTypeLabel(catalog.billing_type) }}
                                    </span>
                                </td>
                                <td>{{ billingCycleLabel(catalog) }}</td>
                                <td><span class="catalog-unit-badge">{{ catalog.billing_unit }}</span></td>
                                <td>
                                    <div class="catalog-price-cell">
                                        <strong :class="{ 'is-free': catalog.default_price === '0.00' || catalog.default_price === '0', 'is-custom': catalog.default_price === null }">
                                            {{ formatMoneyString(catalog.default_price, catalog.currency) }}
                                        </strong>
                                        <small v-if="catalog.default_price !== null">/ {{ catalog.billing_unit }}</small>
                                    </div>
                                </td>
                                <td>
                                    <button
                                        v-if="canUpdate"
                                        type="button"
                                        role="switch"
                                        class="catalog-switch"
                                        :class="{ on: catalog.status === 'active' }"
                                        :aria-checked="catalog.status === 'active'"
                                        :aria-label="`${catalog.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'} ${catalog.name}`"
                                        :disabled="togglingId === catalog.id"
                                        @click="toggleStatus(catalog)"
                                    >
                                        <span class="catalog-switch-track"><span class="catalog-switch-thumb"></span></span>
                                        <span>{{ catalog.status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                    <span v-else class="catalog-status-pill" :class="catalog.status">
                                        <span class="status-dot"></span>
                                        {{ catalog.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="catalog-actions">
                                        <button type="button" class="catalog-action view" @click="openCatalog(catalog, 'view')">
                                            <i class="ri-eye-line" aria-hidden="true"></i>Lihat
                                        </button>
                                        <button v-if="canUpdate" type="button" class="catalog-action edit" @click="openCatalog(catalog, 'edit')">
                                            <i class="ri-pencil-line" aria-hidden="true"></i>Edit
                                        </button>
                                        <button v-if="canDelete" type="button" class="catalog-action delete" @click="deleteCatalog(catalog)">
                                            <i class="ri-delete-bin-line" aria-hidden="true"></i>Hapus
                                        </button>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="catalogs.data.length === 0" class="catalog-empty">Tidak ada layanan katalog yang sesuai.</div>
            </div>

            <div class="catalog-table-footer">
                <span>Menampilkan {{ meta.from ?? 0 }} – {{ meta.to ?? 0 }} dari {{ meta.total }} layanan</span>
                <nav class="catalog-pagination" aria-label="Halaman service catalog">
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

    <CategoryManagementModal
        :open="categoryModalOpen"
        :categories="categories"
        :statuses="options.statuses"
        @close="categoryModalOpen = false"
    />

    <Teleport to="body">
        <Transition name="catalog-dialog">
            <div v-if="modalMode" class="catalog-modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
                <div class="modal-dialog modal-dialog-centered" role="dialog" aria-modal="true" :aria-label="modalTitle">
                    <div class="modal-content catalog-modal">
                        <div class="catalog-modal-header">
                            <span class="catalog-modal-icon">
                                <i :class="modalMode === 'view' ? 'ri-eye-line' : modalMode === 'edit' ? 'ri-pencil-line' : 'ri-add-line'" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h2>{{ modalTitle }}</h2>
                                <p>
                                    {{ modalMode === 'create'
                                        ? 'Tambahkan layanan baru ke dalam Service Catalog.'
                                        : modalMode === 'edit'
                                            ? `Perbarui konfigurasi layanan (${selectedCatalog?.code ?? ''}).`
                                            : 'Detail lengkap layanan pada Service Catalog.' }}
                                </p>
                            </div>
                            <button type="button" class="catalog-modal-close" aria-label="Tutup" @click="closeModal">
                                <i class="ri-close-line" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form v-if="modalMode !== 'view'" @submit.prevent="submit">
                            <div class="catalog-modal-body">
                                <ServiceCatalogForm
                                    :form="form"
                                    :mode="modalMode"
                                    :selected-catalog="selectedCatalog"
                                    :options="options"
                                />
                            </div>
                            <div class="catalog-modal-footer">
                                <button type="button" class="catalog-cancel-button" :disabled="form.processing" @click="closeModal">Batal</button>
                                <button type="submit" class="catalog-save-button" :disabled="form.processing">
                                    <i class="ri-save-line" aria-hidden="true"></i>{{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>

                        <div v-else-if="selectedCatalog" class="catalog-modal-body">
                            <div class="detail-section">
                                <h3>General Information</h3>
                                <dl class="catalog-detail-list">
                                    <div>
                                        <dt>Service Code</dt>
                                        <dd><code class="catalog-code">{{ selectedCatalog.code }}</code></dd>
                                    </div>
                                    <div>
                                        <dt>Service Name</dt>
                                        <dd><strong>{{ selectedCatalog.name }}</strong></dd>
                                    </div>
                                    <div>
                                        <dt>Category</dt>
                                        <dd>
                                            <span class="catalog-category-badge" :class="{ inactive: selectedCatalog.category_status === 'inactive' }">
                                                {{ selectedCatalog.category_name || '-' }}
                                            </span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Description</dt>
                                        <dd class="pre-wrap">{{ selectedCatalog.description || '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Status</dt>
                                        <dd>
                                            <span class="catalog-status-pill" :class="selectedCatalog.status">
                                                <span class="status-dot"></span>
                                                {{ selectedCatalog.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div v-if="selectedCatalog.maintenance_items?.length" class="detail-section">
                                <h3>Detail Maintenance</h3>
                                <ol class="catalog-maintenance-list">
                                    <li v-for="(item, index) in selectedCatalog.maintenance_items" :key="index">{{ item }}</li>
                                </ol>
                            </div>

                            <div class="detail-section">
                                <h3>Billing Configuration</h3>
                                <dl class="catalog-detail-list">
                                    <div>
                                        <dt>Pricing Summary</dt>
                                        <dd class="pricing-summary">
                                            <strong>
                                                {{ formatMoneyString(selectedCatalog.default_price, selectedCatalog.currency) }}
                                                <template v-if="selectedCatalog.default_price !== null"> / {{ selectedCatalog.billing_unit }}</template>
                                            </strong>
                                            <small>
                                                {{ selectedCatalog.billing_type === 'recurring'
                                                    ? `Billed ${billingCycleLabel(selectedCatalog)}`
                                                    : 'Billed One Time' }}
                                            </small>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Billing Type</dt>
                                        <dd>
                                            <span class="catalog-type-badge" :class="selectedCatalog.billing_type">
                                                {{ billingTypeLabel(selectedCatalog.billing_type) }}
                                            </span>
                                        </dd>
                                    </div>
                                    <div v-if="selectedCatalog.billing_type === 'recurring'">
                                        <dt>Billing Cycle</dt>
                                        <dd>{{ billingCycleLabel(selectedCatalog) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Billing Unit</dt>
                                        <dd>{{ selectedCatalog.billing_unit }}</dd>
                                    </div>
                                    <div>
                                        <dt>Currency</dt>
                                        <dd>{{ selectedCatalog.currency }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="detail-section">
                                <h3>Additional Information</h3>
                                <dl class="catalog-detail-list">
                                    <div>
                                        <dt>Notes</dt>
                                        <dd class="pre-wrap">{{ selectedCatalog.notes || '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Created At</dt>
                                        <dd>{{ formatDate(selectedCatalog.created_at, true) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Last Updated</dt>
                                        <dd>{{ formatDate(selectedCatalog.updated_at, true) }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                        <div v-if="modalMode === 'view'" class="catalog-modal-footer">
                            <button type="button" class="catalog-cancel-button" @click="closeModal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.catalog-page { padding: 22px 12px 26px; color: #17133c; }
.catalog-breadcrumb { display: flex; align-items: center; gap: 8px; margin-bottom: 18px; color: #666a9e; font-size: 14px; }
.catalog-breadcrumb strong { color: #17133c; }
.catalog-heading { display: flex; align-items: center; justify-content: space-between; gap: 18px; margin-bottom: 28px; flex-wrap: wrap; }
.catalog-heading-main { display: flex; align-items: center; gap: 20px; }
.catalog-heading-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.catalog-heading-icon,
.catalog-modal-icon {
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
.catalog-heading h1 { margin: 0 0 3px; font-size: 30px; font-weight: 800; line-height: 1.15; }
.catalog-heading p { margin: 0; color: #666a9e; font-size: 16px; }
.catalog-add-button,
.catalog-save-button {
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
.catalog-add-button:hover,
.catalog-save-button:hover { background: #4638d5; }
.catalog-secondary-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 48px;
    padding: 0 18px;
    border: 1px solid #cdd0e9;
    border-radius: 10px;
    background: #fff;
    color: #2f3053;
    font-weight: 700;
    white-space: nowrap;
}
.catalog-secondary-button:hover { background: #f3f4fc; }
.catalog-card { overflow: hidden; border: 1px solid #eeeef8; border-radius: 15px; background: #fff; box-shadow: 0 8px 22px #16124b0d; }
.catalog-toolbar { display: flex; align-items: center; gap: 10px; padding: 16px; flex-wrap: wrap; }
.catalog-search,
.catalog-filter {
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
.catalog-search { width: 260px; max-width: 100%; flex: 1 1 220px; }
.catalog-filter { width: 185px; max-width: 100%; }
.catalog-filter-sm { width: 155px; }
.catalog-filter-xs { width: 145px; }
.catalog-search i, .catalog-filter i { flex: none; font-size: 18px; }
.catalog-search input, .catalog-filter select { width: 100%; border: 0; outline: 0; background: transparent; color: #17133c; font-size: 14px; }
.catalog-filter select { appearance: none; cursor: pointer; }
.catalog-refresh { display: grid; place-items: center; width: 46px; height: 46px; margin-left: auto; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #23204b; font-size: 22px; }
.catalog-refresh:hover { background: #f2f2ff; }
.catalog-table-area { padding: 0 10px; }
.catalog-table-wrap { border: 1px solid #ececf7; border-radius: 11px; }
.catalog-table-wrap.catalog-loading { opacity: .55; transition: opacity .15s ease; }
.catalog-table-wrap :deep(table) { width: 100%; min-width: 1120px; margin: 0; color: #17133c; }
.catalog-table-wrap :deep(th) { padding: 15px 12px; border: 0; background: #f7f7fc; color: #15152c; font-size: 14px; font-weight: 750; white-space: nowrap; }
.catalog-table-wrap :deep(th:first-child), .catalog-table-wrap :deep(td:first-child) { width: 56px; text-align: center; }
.catalog-table-wrap :deep(th:last-child) { min-width: 210px; text-align: center; }
.catalog-table-wrap :deep(td) { padding: 12px; border-color: #ececf7; vertical-align: middle; font-size: 14px; }
.catalog-table-wrap :deep(tbody tr:last-child td) { border-bottom: 0; }
.catalog-table-wrap :deep(tbody tr:nth-child(even)) { background: #f4f4ff; }
.catalog-table-wrap :deep(tbody tr:hover) { background: #eeeefe; }
.catalog-table-wrap :deep(.row-number) { font-weight: 600; color: #666a9e; font-size: 14px; }

.catalog-name-cell { display: flex; align-items: center; gap: 12px; }
.catalog-name-icon { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 10px; font-size: 19px; flex: none; }
.catalog-name-icon.recurring { background: #eef0ff; color: #5548e8; }
.catalog-name-icon.one_time { background: #fff7ed; color: #ea580c; }
.catalog-name-text { display: flex; flex-direction: column; min-width: 0; }
.catalog-name-text strong { font-size: 14px; color: #17133c; }
.catalog-name-text small { color: #767ba8; font-size: 12px; max-width: 240px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.catalog-code { display: inline-block; padding: 4px 8px; border-radius: 6px; background: #f3f4fa; color: #3a329b; font-size: 12px; font-weight: 600; white-space: nowrap; }
.catalog-category-badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 7px; background: #f0f1fa; color: #30305d; font-size: 12px; font-weight: 700; white-space: nowrap; }
.catalog-category-badge.inactive { background: #fff5f5; color: #b91c1c; }
.catalog-type-badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 7px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.catalog-type-badge.recurring { background: #eef0ff; color: #4638d5; }
.catalog-type-badge.one_time { background: #ffedd5; color: #c2410c; }
.catalog-unit-badge { display: inline-flex; padding: 3px 9px; border-radius: 6px; background: #f8fafc; border: 1px solid #e2e8f0; color: #334155; font-size: 12px; font-weight: 600; }

.catalog-price-cell { display: flex; flex-direction: column; white-space: nowrap; }
.catalog-price-cell strong { color: #17133c; font-size: 14px; }
.catalog-price-cell strong.is-free { color: #0ca678; }
.catalog-price-cell strong.is-custom { color: #6366f1; }
.catalog-price-cell small { color: #767ba8; font-size: 12px; }

.catalog-status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; }
.catalog-status-pill.active { background: #e6fcf5; color: #0ca678; }
.catalog-status-pill.inactive { background: #fff5f5; color: #fa5252; }
.status-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

.catalog-switch { display: inline-flex; align-items: center; gap: 8px; padding: 2px; border: 0; background: transparent; color: #6b7280; font-size: 13px; font-weight: 700; cursor: pointer; }
.catalog-switch.on { color: #0b8a63; }
.catalog-switch:disabled { opacity: .55; cursor: wait; }
.catalog-switch-track { position: relative; width: 38px; height: 22px; flex: none; border-radius: 20px; background: #cfd3e3; }
.catalog-switch.on .catalog-switch-track { background: #12b886; }
.catalog-switch-thumb { position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: transform .15s ease; }
.catalog-switch.on .catalog-switch-thumb { transform: translateX(16px); }

.catalog-table-wrap :deep(.catalog-actions) { display: flex; justify-content: center; gap: 8px; white-space: nowrap; }
.catalog-table-wrap :deep(.catalog-action) { display: inline-flex; align-items: center; gap: 6px; min-height: 32px; padding: 0 10px; border: 1px solid; border-radius: 7px; background: transparent; font-size: 13px; font-weight: 700; }
.catalog-table-wrap :deep(.catalog-action.view) { border-color: #6961f0; color: #5147e6; }
.catalog-table-wrap :deep(.catalog-action.edit) { border-color: #9697b0; color: #2f3053; }
.catalog-table-wrap :deep(.catalog-action.delete) { border-color: #fb597e; color: #ef2f5c; }
.catalog-table-wrap :deep(.catalog-action:not(:disabled):hover) { background: #f0f0ff; }
.catalog-table-wrap :deep(.catalog-action.delete:not(:disabled):hover) { background: #fff0f3; }

.catalog-empty { padding: 26px 14px; color: #77799f; text-align: center; }
.catalog-table-footer { display: flex; justify-content: space-between; align-items: center; gap: 15px; padding: 22px; font-size: 14px; }
.catalog-pagination { display: flex; align-items: center; gap: 5px; }
.catalog-pagination button { display: grid; place-items: center; min-width: 38px; height: 40px; padding: 0 7px; border: 1px solid #e2e3f2; border-radius: 8px; background: #fff; color: #30305d; }
.catalog-pagination button.active { border-color: #5548e8; background: #5548e8; color: #fff; }
.catalog-pagination button:disabled { opacity: .45; cursor: not-allowed; }
.catalog-spin { animation: catalog-spin .8s linear infinite; }
@keyframes catalog-spin { to { transform: rotate(360deg); } }

.catalog-modal-backdrop { position: fixed; inset: 0; z-index: 1050; display: flex; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto; background: rgb(20 17 58 / 55%); }
.catalog-dialog-enter-active, .catalog-dialog-leave-active { transition: opacity .24s ease; }
.catalog-dialog-enter-from, .catalog-dialog-leave-to { opacity: 0; }
.catalog-modal-backdrop .modal-dialog { width: min(100%, 720px); margin: auto; }
.catalog-modal { overflow: hidden; border: 0; border-radius: 17px; background: #fff; color: #17133c; box-shadow: 0 20px 70px #100c3e40; }
.catalog-modal-header { display: flex; align-items: center; gap: 16px; padding: 22px 26px; border-bottom: 1px solid #ececf7; }
.catalog-modal-icon { width: 48px; height: 48px; font-size: 23px; }
.catalog-modal-header h2 { margin: 0 0 3px; font-size: 20px; font-weight: 800; }
.catalog-modal-header p { margin: 0; color: #77799f; font-size: 14px; }
.catalog-modal-close { display: grid; place-items: center; width: 32px; height: 32px; margin: -12px -12px auto auto; border: 0; border-radius: 8px; background: transparent; color: #73759b; font-size: 24px; }
.catalog-modal-body { padding: 24px 26px; max-height: calc(85vh - 160px); overflow-y: auto; display: flex; flex-direction: column; gap: 22px; }
.detail-section h3 { margin: 0 0 12px; padding-bottom: 8px; border-bottom: 1px solid #ececf7; color: #4638d5; font-size: 13px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
.catalog-detail-list { margin: 0; }
.catalog-maintenance-list { margin: 0; padding-left: 22px; font-size: 14px; line-height: 1.6; }
.catalog-maintenance-list li { padding: 6px 0; white-space: pre-wrap; overflow-wrap: anywhere; }
.catalog-detail-list div { display: grid; grid-template-columns: 170px 1fr; gap: 14px; padding: 10px 0; border-bottom: 1px solid #eeeefa; font-size: 13px; }
.catalog-detail-list div:last-child { border-bottom: 0; }
.catalog-detail-list dt { color: #77799f; font-weight: 600; }
.catalog-detail-list dd { margin: 0; color: #17133c; }
.catalog-detail-list dd.pre-wrap { white-space: pre-wrap; }
.pricing-summary { display: flex; flex-direction: column; gap: 2px; }
.pricing-summary small { color: #666a9e; font-size: 12px; }
.catalog-modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 18px 26px 22px; border-top: 1px solid #ececf7; }
.catalog-cancel-button { min-height: 44px; padding: 0 20px; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #30305d; font-weight: 700; }
.catalog-save-button { min-height: 44px; }
.catalog-save-button:disabled, .catalog-cancel-button:disabled { opacity: .65; cursor: wait; }

@media (max-width: 767px) {
    .catalog-page { padding: 18px 0 24px; }
    .catalog-heading { align-items: flex-start; flex-direction: column; }
    .catalog-heading-actions { width: 100%; }
    .catalog-add-button, .catalog-secondary-button { width: 100%; }
    .catalog-search, .catalog-filter, .catalog-filter-sm, .catalog-filter-xs { flex: 1 1 auto; width: 100%; }
    .catalog-detail-list div { grid-template-columns: 1fr; gap: 4px; }
    .catalog-table-footer { align-items: flex-start; flex-direction: column; }
    .catalog-pagination { flex-wrap: wrap; }
}
</style>

<style>
[data-theme="dark"] .catalog-page,
[data-theme="dark"] .catalog-breadcrumb strong { color: #f4f4f5; }
[data-theme="dark"] .catalog-card,
[data-theme="dark"] .catalog-modal { background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .catalog-secondary-button,
[data-theme="dark"] .catalog-search,
[data-theme="dark"] .catalog-filter,
[data-theme="dark"] .catalog-refresh,
[data-theme="dark"] .catalog-pagination button,
[data-theme="dark"] .catalog-cancel-button { border-color: #3b4259; background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .catalog-search input,
[data-theme="dark"] .catalog-filter select { background-color: #20242c; color: #f4f4f5; }
[data-theme="dark"] .catalog-table-wrap { border-color: #393e50; }
[data-theme="dark"] .catalog-table-wrap table { --bs-table-bg: transparent; --bs-table-color: #f4f4f5; --bs-table-border-color: #393e50; color: #f4f4f5; }
[data-theme="dark"] .catalog-table-wrap th { background: #292d3b; color: #f4f4f5; }
[data-theme="dark"] .catalog-table-wrap td { border-color: #393e50; background: #1e2227; color: #f4f4f5; box-shadow: none; }
[data-theme="dark"] .catalog-table-wrap tbody tr:nth-child(even) td { background: #2b2d44; }
[data-theme="dark"] .catalog-table-wrap tbody tr:hover td { background: #34374b; }
[data-theme="dark"] .catalog-table-wrap .row-number { color: #aaa4ff; }
[data-theme="dark"] .catalog-name-text strong,
[data-theme="dark"] .catalog-price-cell strong,
[data-theme="dark"] .catalog-detail-list dd { color: #f4f4f5; }
[data-theme="dark"] .catalog-name-text small,
[data-theme="dark"] .catalog-price-cell small,
[data-theme="dark"] .catalog-detail-list dt,
[data-theme="dark"] .pricing-summary small { color: #9aa1b9; }
[data-theme="dark"] .catalog-code { background: #2b2f3f; color: #c4bfff; }
[data-theme="dark"] .catalog-category-badge { background: #292d3b; color: #e2e8f0; }
[data-theme="dark"] .catalog-unit-badge { background: #242834; border-color: #3b4259; color: #cbd5e1; }
[data-theme="dark"] .catalog-name-icon.recurring,
[data-theme="dark"] .catalog-type-badge.recurring { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .catalog-name-icon.one_time,
[data-theme="dark"] .catalog-type-badge.one_time { background: #432412; color: #fdba74; }
[data-theme="dark"] .catalog-status-pill.active { background: #133a2e; color: #6ee7b7; }
[data-theme="dark"] .catalog-status-pill.inactive { background: #3d1c24; color: #fca5a5; }
[data-theme="dark"] .catalog-table-wrap .catalog-action.edit { color: #e5e5f5; }
[data-theme="dark"] .catalog-table-wrap .catalog-action:hover { background: #34374b; }
[data-theme="dark"] .catalog-modal-header,
[data-theme="dark"] .catalog-modal-footer,
[data-theme="dark"] .catalog-detail-list div,
[data-theme="dark"] .detail-section h3 { border-color: #393e50; }
[data-theme="dark"] .detail-section h3 { color: #a5b4fc; }
[data-theme="dark"] .catalog-pagination button.active { background: #5548e8; color: #fff; }
[data-theme="dark"] .catalog-switch-track { background: #3b4259; }
[data-theme="dark"] .catalog-switch.on .catalog-switch-track { background: #12b886; }
[data-theme="dark"] .catalog-switch { color: #aeb3cb; }
[data-theme="dark"] .catalog-switch.on { color: #6ee7b7; }
</style>
