<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../../layouts/DashboardLayout.vue';
import { useAlert } from '../../../lib/useAlert';
import { useUnsavedChanges } from '../../../lib/useUnsavedChanges';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    sources: { type: Object, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
});

const page = usePage();
const alert = useAlert();
const sourcesUrl = computed(() => page.props.navigation.infraSources);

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
    return type === 'internal' ? 'Internal' : 'External';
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
    router.get(sourcesUrl.value, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['sources', 'filters'],
        onStart: () => { isLoading.value = true; },
        onFinish: () => { isLoading.value = false; },
    });
}

watch(searchTerm, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => visit(currentParams()), 350);
});
watch([typeFilter, statusFilter], () => visit(currentParams()));

const meta = computed(() => props.sources.meta);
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

function reloadSources() {
    visit(currentParams({ page: meta.value.current_page }));
}

/* ---------- Status Toggle ---------- */
const togglingId = ref(null);

async function toggleStatus(source) {
    const nextStatus = source.status === 'active' ? 'inactive' : 'active';
    const activate = nextStatus === 'active';
    const confirmed = await alert.confirm({
        title: activate ? 'Aktifkan source?' : 'Nonaktifkan source?',
        text: activate
            ? `${source.name} akan ditandai sebagai aktif.`
            : `${source.name} akan ditandai sebagai nonaktif.`,
        confirmButtonText: activate ? 'Ya, aktifkan' : 'Ya, nonaktifkan',
    });
    if (!confirmed) {
        return;
    }

    router.patch(`${sourcesUrl.value}/${source.id}/status`, { status: nextStatus }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { togglingId.value = source.id; },
        onFinish: () => { togglingId.value = null; },
        onSuccess: () => alert.success(activate ? `Source ${source.name} diaktifkan.` : `Source ${source.name} dinonaktifkan.`),
        onError: errors => alert.error(errors.status ?? 'Status source gagal diperbarui.'),
    });
}

/* ---------- Delete ---------- */
async function deleteSource(source) {
    if (!source.can_delete) {
        await alert.error(source.delete_blocked_reason ?? 'Source tidak dapat dihapus.');
        return;
    }

    const confirmed = await alert.confirm({
        title: 'Hapus source?',
        text: `Source "${source.name}" akan dihapus permanen.`,
        confirmButtonText: 'Ya, hapus',
    });
    if (!confirmed) {
        return;
    }

    router.delete(`${sourcesUrl.value}/${source.id}`, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => alert.success(`Source ${source.name} berhasil dihapus.`),
        onError: errors => alert.error(errors.source ?? 'Source gagal dihapus.'),
    });
}

/* ---------- Modal: create, edit, view ---------- */
const modalMode = ref(null);
const selectedSource = ref(null);

const form = useForm({
    name: '',
    type: 'internal',
    website: '',
    status: 'active',
    notes: '',
});
useUnsavedChanges(form, modalMode);

const modalTitle = computed(() => ({
    create: 'Tambah Source',
    edit: 'Ubah Source',
    view: 'Detail Source',
})[modalMode.value] ?? '');

function openCreate() {
    selectedSource.value = null;
    form.defaults({
        name: '',
        type: 'internal',
        website: '',
        status: 'active',
        notes: '',
    });
    form.reset();
    form.clearErrors();
    modalMode.value = 'create';
}

function openSource(source, mode) {
    selectedSource.value = source;
    form.defaults({
        name: source.name ?? '',
        type: source.type ?? 'internal',
        website: source.website ?? '',
        status: source.status ?? 'active',
        notes: source.notes ?? '',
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
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            const name = form.name.trim();
            modalMode.value = null;
            alert.success(mode === 'create'
                ? `Source ${name} berhasil ditambahkan.`
                : `Source ${name} berhasil diperbarui.`);
        },
        onError: () => alert.error('Periksa kembali isian yang ditandai merah.', { title: 'Data Belum Lengkap' }),
    };

    if (mode === 'create') {
        form.post(sourcesUrl.value, options);
    } else {
        form.put(`${sourcesUrl.value}/${selectedSource.value.id}`, options);
    }
}

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});
</script>

<template>
    <section class="source-page gv-data-table">
        <nav class="source-breadcrumb" aria-label="Breadcrumb">
            <span>INFRA</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i><strong>Source</strong>
        </nav>
        <div class="source-heading">
            <div class="source-heading-main">
                <span class="source-heading-icon"><i class="ri-database-2-line" aria-hidden="true"></i></span>
                <div>
                    <h1>Source</h1>
                    <p>Kelola sumber infrastruktur Internal dan External.</p>
                </div>
            </div>
            <button type="button" class="source-add-button" @click="openCreate">
                <i class="ri-add-line" aria-hidden="true"></i>Tambah Source
            </button>
        </div>

        <div class="source-card">
            <div class="source-toolbar">
                <label class="source-search">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <input v-model="searchTerm" type="search" placeholder="Cari nama, website, atau catatan..." aria-label="Cari source" />
                </label>
                <label class="source-filter">
                    <i class="ri-node-tree" aria-hidden="true"></i>
                    <select v-model="typeFilter" aria-label="Filter tipe">
                        <option value="">Semua Tipe</option>
                        <option v-for="option in options.types" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <label class="source-filter source-filter-sm">
                    <i class="ri-toggle-line" aria-hidden="true"></i>
                    <select v-model="statusFilter" aria-label="Filter status">
                        <option value="">Semua Status</option>
                        <option v-for="option in options.statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <button type="button" class="source-refresh" aria-label="Muat ulang source" title="Muat ulang" @click="reloadSources">
                    <i class="ri-refresh-line" :class="{ 'source-spin': isLoading }" aria-hidden="true"></i>
                </button>
            </div>
            <div class="source-table-area">
                <div class="table-responsive source-table-wrap" :class="{ 'source-loading': isLoading }">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">No</th>
                                <th scope="col">Nama Source</th>
                                <th scope="col">Tipe</th>
                                <th scope="col">Status</th>
                                <th scope="col">Dibuat</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(source, index) in sources.data" :key="source.id">
                                <td class="text-center"><span class="row-number">{{ (meta.from ?? 1) + index }}</span></td>
                                <td>
                                    <div class="source-name-cell">
                                        <span class="source-name-icon" :class="source.type">
                                            <i :class="source.type === 'internal' ? 'ri-home-gear-line' : 'ri-global-line'" aria-hidden="true"></i>
                                        </span>
                                        <div class="source-name-text">
                                            <strong>{{ source.name }}</strong>
                                            <a
                                                v-if="source.website"
                                                :href="source.website"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="source-website-link"
                                            >
                                                {{ source.website }}
                                            </a>
                                            <small v-else>{{ source.notes || 'Tidak ada catatan' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="source-type-badge" :class="source.type">
                                        <i :class="source.type === 'internal' ? 'ri-home-4-line' : 'ri-cloud-line'" aria-hidden="true"></i>
                                        {{ typeLabel(source.type) }}
                                    </span>
                                </td>
                                <td>
                                    <button
                                        type="button"
                                        role="switch"
                                        class="source-switch"
                                        :class="{ on: source.status === 'active' }"
                                        :aria-checked="source.status === 'active'"
                                        :aria-label="`${source.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'} ${source.name}`"
                                        :disabled="togglingId === source.id"
                                        @click="toggleStatus(source)"
                                    >
                                        <span class="source-switch-track"><span class="source-switch-thumb"></span></span>
                                        <span>{{ source.status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </td>
                                <td>
                                    <span class="source-date"><i class="ri-calendar-line" aria-hidden="true"></i>{{ formatDate(source.created_at) }}</span>
                                </td>
                                <td>
                                    <span class="source-actions">
                                        <button type="button" class="source-action view" @click="openSource(source, 'view')">
                                            <i class="ri-eye-line" aria-hidden="true"></i>Lihat
                                        </button>
                                        <button type="button" class="source-action edit" @click="openSource(source, 'edit')">
                                            <i class="ri-pencil-line" aria-hidden="true"></i>Edit
                                        </button>
                                        <button
                                            type="button"
                                            class="source-action delete"
                                            :disabled="source.can_delete === false"
                                            :title="source.delete_blocked_reason || 'Hapus source'"
                                            @click="deleteSource(source)"
                                        >
                                            <i class="ri-delete-bin-line" aria-hidden="true"></i>Hapus
                                        </button>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="sources.data.length === 0" class="source-empty">Tidak ada source yang sesuai.</div>
            </div>
            <div class="source-table-footer">
                <span>Menampilkan {{ meta.from ?? 0 }} – {{ meta.to ?? 0 }} dari {{ meta.total }} source</span>
                <nav class="source-pagination" aria-label="Halaman source">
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
        <Transition name="source-dialog">
            <div v-if="modalMode" class="source-modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
                <div class="modal-dialog modal-dialog-centered" role="dialog" aria-modal="true" :aria-label="modalTitle">
                    <div class="modal-content source-modal">
                        <div class="source-modal-header">
                            <span class="source-modal-icon">
                                <i :class="modalMode === 'view' ? 'ri-eye-line' : modalMode === 'edit' ? 'ri-pencil-line' : 'ri-add-line'" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h2>{{ modalTitle }}</h2>
                                <p>{{ modalMode === 'create' ? 'Tambahkan sumber infrastruktur baru.' : modalMode === 'edit' ? 'Perbarui informasi sumber infrastruktur.' : 'Informasi lengkap sumber infrastruktur.' }}</p>
                            </div>
                            <button type="button" class="source-modal-close" aria-label="Tutup" @click="closeModal">
                                <i class="ri-close-line" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form v-if="modalMode !== 'view'" @submit.prevent="submit">
                            <div class="source-modal-body">
                                <div class="form-grid">
                                    <div class="form-group full-width">
                                        <label for="source-name">Nama Source <span>*</span></label>
                                        <input id="source-name" v-model="form.name" type="text" :class="{ invalid: fieldError('name') }" placeholder="Contoh: HomeLab Proxmox atau Contabo VPS" maxlength="150" />
                                        <p v-if="fieldError('name')" class="source-error">{{ fieldError('name') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="source-type">Tipe <span>*</span></label>
                                        <select id="source-type" v-model="form.type" :class="{ invalid: fieldError('type') }">
                                            <option v-for="option in options.types" :key="option.value" :value="option.value">{{ option.label }}</option>
                                        </select>
                                        <p v-if="fieldError('type')" class="source-error">{{ fieldError('type') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="source-status">Status <span>*</span></label>
                                        <select id="source-status" v-model="form.status" :class="{ invalid: fieldError('status') }">
                                            <option v-for="option in options.statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                                        </select>
                                        <p v-if="fieldError('status')" class="source-error">{{ fieldError('status') }}</p>
                                    </div>
                                    <div class="form-group full-width">
                                        <label for="source-website">Website / Portal</label>
                                        <input id="source-website" v-model="form.website" type="url" :class="{ invalid: fieldError('website') }" placeholder="https://contoh.com" maxlength="255" />
                                        <p v-if="fieldError('website')" class="source-error">{{ fieldError('website') }}</p>
                                    </div>
                                    <div class="form-group full-width">
                                        <label for="source-notes">Catatan</label>
                                        <textarea id="source-notes" v-model="form.notes" rows="3" maxlength="2000" placeholder="Catatan lokasi, fungsi, atau keterangan tambahan"></textarea>
                                        <p v-if="fieldError('notes')" class="source-error">{{ fieldError('notes') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="source-modal-footer">
                                <button type="button" class="source-cancel-button" :disabled="form.processing" @click="closeModal">Batal</button>
                                <button type="submit" class="source-save-button" :disabled="form.processing">
                                    <i class="ri-save-line" aria-hidden="true"></i>{{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>

                        <div v-else-if="selectedSource" class="source-modal-body">
                            <dl class="source-detail-list">
                                <div>
                                    <dt>Nama Source</dt>
                                    <dd><strong>{{ selectedSource.name }}</strong></dd>
                                </div>
                                <div>
                                    <dt>Tipe</dt>
                                    <dd>
                                        <span class="source-type-badge" :class="selectedSource.type">
                                            <i :class="selectedSource.type === 'internal' ? 'ri-home-4-line' : 'ri-cloud-line'" aria-hidden="true"></i>
                                            {{ typeLabel(selectedSource.type) }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Status</dt>
                                    <dd>
                                        <span class="source-status-pill" :class="selectedSource.status">
                                            <span class="status-dot"></span>
                                            {{ selectedSource.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Website / Portal</dt>
                                    <dd>
                                        <a v-if="selectedSource.website" :href="selectedSource.website" target="_blank" rel="noopener noreferrer" class="source-website-link">
                                            {{ selectedSource.website }}
                                        </a>
                                        <span v-else>-</span>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Catatan</dt>
                                    <dd>{{ selectedSource.notes || '-' }}</dd>
                                </div>
                                <div>
                                    <dt>Dibuat</dt>
                                    <dd>{{ formatDate(selectedSource.created_at, true) }}</dd>
                                </div>
                                <div>
                                    <dt>Diperbarui</dt>
                                    <dd>{{ formatDate(selectedSource.updated_at, true) }}</dd>
                                </div>
                            </dl>
                        </div>
                        <div v-if="modalMode === 'view'" class="source-modal-footer">
                            <button type="button" class="source-cancel-button" @click="closeModal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.source-page {
    padding: 22px 12px 26px;
    color: #17133c;
}
.source-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 18px;
    color: #666a9e;
    font-size: 14px;
}
.source-breadcrumb strong { color: #17133c; }
.source-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 28px;
}
.source-heading-main { display: flex; align-items: center; gap: 20px; }
.source-heading-icon,
.source-modal-icon {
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
.source-heading h1 { margin: 0 0 3px; font-size: 30px; font-weight: 800; line-height: 1.15; }
.source-heading p { margin: 0; color: #666a9e; font-size: 16px; }
.source-add-button,
.source-save-button {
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
.source-add-button:hover,
.source-save-button:hover { background: #4638d5; }
.source-add-button i { font-size: 20px; }
.source-card {
    overflow: hidden;
    border: 1px solid #eeeef8;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 8px 22px #16124b0d;
}
.source-toolbar { display: flex; align-items: center; gap: 12px; padding: 16px; flex-wrap: wrap; }
.source-search,
.source-filter {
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
.source-search { width: 300px; max-width: 100%; flex: 1 1 250px; }
.source-filter { width: 190px; max-width: 100%; }
.source-filter-sm { width: 170px; }
.source-search i,
.source-filter i { flex: none; font-size: 19px; }
.source-search input,
.source-filter select { width: 100%; border: 0; outline: 0; background: transparent; color: #17133c; font-size: 14px; }
.source-search input::placeholder { color: #767ba8; }
.source-filter select { appearance: none; cursor: pointer; }
.source-refresh {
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
.source-refresh:hover { background: #f2f2ff; }
.source-table-area { padding: 0 10px; }
.source-table-wrap { border: 1px solid #ececf7; border-radius: 11px; }
.source-table-wrap.source-loading { opacity: .55; transition: opacity .15s ease; }
.source-table-wrap :deep(table) { width: 100%; min-width: 760px; margin: 0; color: #17133c; }
.source-table-wrap :deep(th) {
    padding: 16px 14px;
    border: 0;
    background: #f7f7fc;
    color: #15152c;
    font-size: 14px;
    font-weight: 750;
    white-space: nowrap;
}
.source-table-wrap :deep(th:first-child),
.source-table-wrap :deep(td:first-child) { width: 60px; text-align: center; }
.source-table-wrap :deep(th:last-child) { min-width: 240px; text-align: center; }
.source-table-wrap :deep(td) { padding: 12px 14px; border-color: #ececf7; vertical-align: middle; }
.source-table-wrap :deep(tbody tr:last-child td) { border-bottom: 0; }
.source-table-wrap :deep(tbody tr:nth-child(even)) { background: #f4f4ff; }
.source-table-wrap :deep(tbody tr:hover) { background: #eeeefe; }
.source-table-wrap :deep(.row-number) { font-weight: 600; color: #666a9e; font-size: 14px; }

.source-name-cell { display: flex; align-items: center; gap: 12px; }
.source-name-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    font-size: 19px;
    flex: none;
}
.source-name-icon.internal { background: #eef0ff; color: #5548e8; }
.source-name-icon.external { background: #e8f6ff; color: #0284c7; }
.source-name-text { display: flex; flex-direction: column; min-width: 0; }
.source-name-text strong { font-size: 14px; color: #17133c; }
.source-name-text small { color: #767ba8; font-size: 12px; }
.source-website-link {
    color: #5548e8;
    font-size: 12px;
    text-decoration: none;
    word-break: break-all;
}
.source-website-link:hover { text-decoration: underline; }

.source-type-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
}
.source-type-badge.internal { background: #eef0ff; color: #4638d5; }
.source-type-badge.external { background: #e0f2fe; color: #0369a1; }

.source-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}
.source-status-pill.active { background: #e6fcf5; color: #0ca678; }
.source-status-pill.inactive { background: #fff5f5; color: #fa5252; }
.status-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

.source-switch { display: inline-flex; align-items: center; gap: 8px; padding: 2px; border: 0; background: transparent; color: #6b7280; font-size: 13px; font-weight: 700; cursor: pointer; }
.source-switch.on { color: #0b8a63; }
.source-switch:disabled { opacity: .55; cursor: wait; }
.source-switch:focus-visible { outline: 2px solid #5548e8; outline-offset: 2px; border-radius: 20px; }
.source-switch-track { position: relative; width: 38px; height: 22px; flex: none; border-radius: 20px; background: #cfd3e3; transition: background .15s ease; }
.source-switch.on .source-switch-track { background: #12b886; }
.source-switch-thumb { position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px #0000003d; transition: transform .15s ease; }
.source-switch.on .source-switch-thumb { transform: translateX(16px); }

.source-date { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #4b5563; }
.source-table-wrap :deep(.source-actions) { display: flex; justify-content: center; gap: 8px; white-space: nowrap; }
.source-table-wrap :deep(.source-action) { display: inline-flex; align-items: center; gap: 6px; min-height: 32px; padding: 0 10px; border: 1px solid; border-radius: 7px; background: transparent; font-size: 13px; font-weight: 700; }
.source-table-wrap :deep(.source-action i) { font-size: 16px; }
.source-table-wrap :deep(.source-action.view) { border-color: #6961f0; color: #5147e6; }
.source-table-wrap :deep(.source-action.edit) { border-color: #9697b0; color: #2f3053; }
.source-table-wrap :deep(.source-action.delete) { border-color: #fb597e; color: #ef2f5c; }
.source-table-wrap :deep(.source-action:disabled) { opacity: .45; cursor: not-allowed; }
.source-table-wrap :deep(.source-action:not(:disabled):hover) { background: #f0f0ff; }
.source-table-wrap :deep(.source-action.delete:not(:disabled):hover) { background: #fff0f3; }

.source-empty { padding: 26px 14px; color: #77799f; text-align: center; }
.source-table-footer { display: flex; justify-content: space-between; align-items: center; gap: 15px; padding: 22px; font-size: 14px; }
.source-pagination { display: flex; align-items: center; gap: 5px; }
.source-pagination button { display: grid; place-items: center; min-width: 38px; height: 40px; padding: 0 7px; border: 1px solid #e2e3f2; border-radius: 8px; background: #fff; color: #30305d; }
.source-pagination button.active { border-color: #5548e8; background: #5548e8; color: #fff; }
.source-pagination button:disabled { opacity: .45; cursor: not-allowed; }
.source-pagination button:not(:disabled):hover { border-color: #5548e8; }
.source-pagination i { font-size: 20px; }
.source-spin { animation: source-spin .8s linear infinite; }
@keyframes source-spin { to { transform: rotate(360deg); } }

.source-modal-backdrop {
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
.source-dialog-enter-active,
.source-dialog-leave-active { transition: opacity .24s ease; }
.source-dialog-enter-from,
.source-dialog-leave-to { opacity: 0; }
.source-dialog-enter-active .modal-dialog,
.source-dialog-leave-active .modal-dialog { transition: opacity .24s ease, transform .24s cubic-bezier(.2, .8, .2, 1); }
.source-dialog-enter-from .modal-dialog,
.source-dialog-leave-to .modal-dialog { opacity: 0; transform: translateY(16px) scale(.97); }
.source-modal-backdrop .modal-dialog { width: min(100%, 620px); margin: auto; }
.source-modal { overflow: hidden; border: 0; border-radius: 17px; background: #fff; color: #17133c; box-shadow: 0 20px 70px #100c3e40; }
.source-modal-header { display: flex; align-items: center; gap: 16px; padding: 22px 26px; border-bottom: 1px solid #ececf7; }
.source-modal-icon { width: 48px; height: 48px; font-size: 23px; }
.source-modal-header h2 { margin: 0 0 3px; font-size: 20px; font-weight: 800; }
.source-modal-header p { margin: 0; color: #77799f; font-size: 14px; }
.source-modal-close { display: grid; place-items: center; width: 32px; height: 32px; margin: -12px -12px auto auto; border: 0; border-radius: 8px; background: transparent; color: #73759b; font-size: 24px; }
.source-modal-close:hover { background: #f0f0ff; }
.source-modal-body { padding: 24px 26px; max-height: calc(85vh - 160px); overflow-y: auto; }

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
.source-error { min-height: 18px; margin: 5px 0 0; font-size: 12px; color: #ed315b; }

.source-detail-list { margin: 0; }
.source-detail-list div { display: grid; grid-template-columns: 160px 1fr; gap: 14px; padding: 12px 0; border-bottom: 1px solid #eeeefa; font-size: 13px; }
.source-detail-list div:last-child { border-bottom: 0; }
.source-detail-list dt { color: #77799f; font-weight: 600; }
.source-detail-list dd { margin: 0; color: #17133c; }

.source-modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 18px 26px 22px; border-top: 1px solid #ececf7; }
.source-cancel-button { min-height: 44px; padding: 0 20px; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #30305d; font-weight: 700; }
.source-save-button { min-height: 44px; }
.source-save-button:disabled,
.source-cancel-button:disabled { opacity: .65; cursor: wait; }

@media (max-width: 767px) {
    .source-page { padding: 18px 0 24px; }
    .source-heading { align-items: flex-start; flex-direction: column; }
    .source-heading h1 { font-size: 25px; }
    .source-heading p { font-size: 14px; }
    .source-add-button { width: 100%; }
    .source-toolbar { flex-wrap: wrap; gap: 10px; }
    .source-search { flex: 1 1 100%; width: 100%; }
    .source-filter, .source-filter-sm { flex: 1 1 auto; width: 100%; }
    .form-grid { grid-template-columns: 1fr; }
    .source-table-footer { align-items: flex-start; flex-direction: column; }
    .source-pagination { flex-wrap: wrap; }
}
</style>

<style>
[data-theme="dark"] .source-page,
[data-theme="dark"] .source-breadcrumb strong { color: #f4f4f5; }
[data-theme="dark"] .source-card,
[data-theme="dark"] .source-modal { background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .source-search,
[data-theme="dark"] .source-filter,
[data-theme="dark"] .source-refresh,
[data-theme="dark"] .source-pagination button,
[data-theme="dark"] .source-cancel-button { border-color: #3b4259; background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .source-search input,
[data-theme="dark"] .source-filter select,
[data-theme="dark"] .form-group input,
[data-theme="dark"] .form-group select,
[data-theme="dark"] .form-group textarea { background-color: #20242c; color: #f4f4f5; border-color: #3b4259; }
[data-theme="dark"] .source-table-wrap { border-color: #393e50; }
[data-theme="dark"] .source-table-wrap table {
    --bs-table-bg: transparent;
    --bs-table-color: #f4f4f5;
    --bs-table-border-color: #393e50;
    color: #f4f4f5;
}
[data-theme="dark"] .source-table-wrap th { background: #292d3b; color: #f4f4f5; }
[data-theme="dark"] .source-table-wrap td { border-color: #393e50; background: #1e2227; color: #f4f4f5; box-shadow: none; }
[data-theme="dark"] .source-table-wrap tbody tr:nth-child(even) td { background: #2b2d44; }
[data-theme="dark"] .source-table-wrap tbody tr:hover td { background: #34374b; }
[data-theme="dark"] .source-table-wrap .row-number { color: #aaa4ff; }
[data-theme="dark"] .source-name-text strong,
[data-theme="dark"] .source-detail-list dd,
[data-theme="dark"] .form-group label { color: #f4f4f5; }
[data-theme="dark"] .source-name-text small,
[data-theme="dark"] .source-detail-list dt { color: #9aa1b9; }
[data-theme="dark"] .source-website-link { color: #a5b4fc; }
[data-theme="dark"] .source-name-icon.internal,
[data-theme="dark"] .source-type-badge.internal { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .source-name-icon.external,
[data-theme="dark"] .source-type-badge.external { background: #1a365d; color: #7dd3fc; }
[data-theme="dark"] .source-date { color: #adb5bd; }
[data-theme="dark"] .source-status-pill.active { background: #133a2e; color: #6ee7b7; }
[data-theme="dark"] .source-status-pill.inactive { background: #3d1c24; color: #fca5a5; }
[data-theme="dark"] .source-table-wrap .source-action.edit { color: #e5e5f5; }
[data-theme="dark"] .source-table-wrap .source-action:hover { background: #34374b; }
[data-theme="dark"] .source-modal-header,
[data-theme="dark"] .source-modal-footer,
[data-theme="dark"] .source-detail-list div { border-color: #393e50; }
[data-theme="dark"] .source-pagination button.active { background: #5548e8; color: #fff; }
[data-theme="dark"] .source-switch-track { background: #3b4259; }
[data-theme="dark"] .source-switch.on .source-switch-track { background: #12b886; }
[data-theme="dark"] .source-switch { color: #aeb3cb; }
[data-theme="dark"] .source-switch.on { color: #6ee7b7; }
</style>
