<script setup>
import { computed, onMounted, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../layouts/DashboardLayout.vue';
import { loadDashboardScript } from '../../lib/dashboardAssets';
import { useAlert } from '../../lib/useAlert';
import { useUnsavedChanges } from '../../lib/useUnsavedChanges';

defineOptions({ layout: DashboardLayout });
const props = defineProps({ permissions: { type: Array, required: true } });
const page = usePage();
const modalMode = ref(null);
const pendingSuccess = ref('');
const selectedPermission = ref(null);
const notice = ref('');
const alert = useAlert();
const form = useForm({ name: '' });
useUnsavedChanges(form, modalMode);
const searchTerm = ref('');
const guardFilter = ref('all');
const currentPage = ref(1);
const pageCount = ref(1);
const filteredCount = ref(props.permissions.length);
const guards = computed(() => [...new Set(props.permissions.map(permission => permission.guard_name))]);
const pageNumbers = computed(() => {
    const start = Math.max(1, Math.min(currentPage.value - 3, pageCount.value - 6));
    return Array.from({ length: Math.min(7, pageCount.value) }, (_, index) => start + index);
});
const firstRow = computed(() => filteredCount.value === 0 ? 0 : (currentPage.value - 1) * 5 + 1);
const lastRow = computed(() => Math.min(currentPage.value * 5, filteredCount.value));
let dataTable = null;

onMounted(async () => {
    try {
        await loadDashboardScript('/assets/js/data-table.js');
        dataTable = new window.RdataTB('permissionTable');
        const renderTable = dataTable.RenderToHTML.bind(dataTable);
        dataTable.RenderToHTML = (...args) => {
            renderTable(...args);
            syncPagination();
        };
        syncPagination();
    } catch {
        notice.value = 'Tabel gagal dimuat. Silakan muat ulang halaman.';
    }
});

function syncPagination() {
    if (!dataTable) return;
    filteredCount.value = dataTable.DataTable.length;
    pageCount.value = Math.max(1, Math.ceil(filteredCount.value / 5));
    currentPage.value = Math.min(dataTable.i + 1, pageCount.value);
}

function applyFilters() {
    if (!dataTable) return;
    const term = searchTerm.value.trim().toLowerCase();
    const rows = dataTable.DataTableRaw.filter((row, index) => {
        const permission = props.permissions[index];
        return (guardFilter.value === 'all' || permission.guard_name === guardFilter.value)
            && (permission.name.toLowerCase().includes(term) || permission.guard_name.toLowerCase().includes(term));
    });
    dataTable.DataSearch = rows;
    dataTable.DataTable = rows;
    dataTable.i = 0;
    dataTable.RenderToHTML(rows.slice(0, 5));
}

function goToPage(pageNumber) {
    if (!dataTable || pageNumber < 1 || pageNumber > pageCount.value) return;
    dataTable.i = pageNumber - 1;
    dataTable.PageNow = pageNumber;
    dataTable.RenderToHTML(dataTable.Divide()[dataTable.i] ?? []);
}

function reloadPermissions() {
    window.location.reload();
}

function permissionIcon(name) {
    if (name.includes('rate')) return 'ri-bar-chart-grouped-line';
    if (name.includes('bank')) return 'ri-bank-line';
    if (name.includes('branch')) return 'ri-share-line';
    if (name.includes('configuration')) return 'ri-settings-3-line';
    if (name.includes('balance')) return 'ri-file-list-3-line';
    return 'ri-shield-keyhole-line';
}

function openCreate() {
    selectedPermission.value = null;
    form.reset();
    form.clearErrors();
    modalMode.value = 'create';
}

function openPermission(permission, mode) {
    selectedPermission.value = permission;
    form.name = permission.name;
    form.clearErrors();
    modalMode.value = mode;
}

function closeModal() {
    if (!form.processing) {
        modalMode.value = null;
    }
}

function submit() {
    const mode = modalMode.value;
    const options = {
        onSuccess: () => {
            pendingSuccess.value = mode === 'create' ? 'Permission berhasil ditambahkan.' : 'Permission berhasil diperbarui.';
            modalMode.value = null;
        },
    };
    if (modalMode.value === 'create') {
        form.post(page.props.navigation.permissions, options);
    } else if (modalMode.value === 'edit') {
        form.put(`${page.props.navigation.permissions}/${selectedPermission.value.id}`, options);
    }
}

function afterModalLeave() {
    if (pendingSuccess.value) {
        const message = pendingSuccess.value;
        pendingSuccess.value = '';
        showSuccess(message);
    }
}

async function showSuccess(message) {
    if (!(await alert.success(message))) {
        notice.value = message;
    }
    window.location.assign(page.props.navigation.permissions);
}

async function confirmDelete(permission) {
    const confirmed = await alert.confirm({
        title: 'Hapus permission?',
        text: `Permission "${permission.name}" akan dihapus. Role yang memakainya akan kehilangan akses ini.`,
    });
    if (confirmed === null) {
        notice.value = 'Konfirmasi hapus gagal dimuat. Silakan coba lagi.';
        return;
    }
    if (confirmed) {
        router.delete(`${page.props.navigation.permissions}/${permission.id}`, {
            onSuccess: () => showSuccess('Permission berhasil dihapus.'),
            onError: () => { notice.value = 'Permission gagal dihapus.'; },
        });
    }
}

function handleTableClick(event) {
    const button = event.target.closest('button[data-permission-action]');
    if (!button) return;

    const permission = props.permissions.find(item => item.id === Number(button.dataset.permissionId));
    if (!permission) return;

    const action = button.dataset.permissionAction;
    if (action === 'delete') {
        confirmDelete(permission);
    } else {
        openPermission(permission, action);
    }
}
</script>

<template>
    <section class="permission-page">
        <nav class="permission-breadcrumb" aria-label="Breadcrumb">
            <span>User Management</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i><strong>Permission</strong>
        </nav>
        <div class="permission-heading">
            <div class="permission-heading-main">
                <span class="permission-heading-icon"><i class="ri-key-2-line" aria-hidden="true"></i></span>
                <div>
                    <h1>Permission</h1>
                    <p>Kelola izin akses untuk aplikasi.</p>
                </div>
            </div>
            <button type="button" class="permission-add-button" @click="openCreate">
                <i class="ri-add-line" aria-hidden="true"></i>Tambah Permission
            </button>
        </div>

        <div v-if="notice" class="alert alert-danger" role="alert">{{ notice }}</div>
        <div class="permission-card gv-data-table">
            <div class="permission-toolbar">
                <label class="permission-search">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <input v-model="searchTerm" type="search" placeholder="Cari permission..." aria-label="Cari permission" @input="applyFilters" />
                </label>
                <label class="permission-filter">
                    <i class="ri-filter-3-line" aria-hidden="true"></i>
                    <select v-model="guardFilter" aria-label="Filter guard" @change="applyFilters">
                        <option value="all">Semua Guard</option>
                        <option v-for="guard in guards" :key="guard" :value="guard">{{ guard }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <button type="button" class="permission-refresh" aria-label="Muat ulang permission" title="Muat ulang" @click="reloadPermissions">
                    <i class="ri-refresh-line" aria-hidden="true"></i>
                </button>
            </div>
            <div class="permission-table-area" @click="handleTableClick">
                <div class="table-responsive permission-table-wrap">
                    <table id="permissionTable" v-once class="table align-middle mb-0">
                        <thead><tr>
                            <th scope="col">Nama Permission</th>
                            <th scope="col">Guard</th>
                            <th scope="col">Dibuat</th>
                            <th scope="col">Aksi</th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="permission in permissions" :key="permission.id">
                                <td><span class="permission-name"><span class="permission-name-icon"><i :class="permissionIcon(permission.name)" aria-hidden="true"></i></span><strong>{{ permission.name }}</strong></span></td>
                                <td><span class="permission-guard"><i class="ri-global-line" aria-hidden="true"></i>{{ permission.guard_name }}</span></td>
                                <td><span class="permission-date"><i class="ri-calendar-line" aria-hidden="true"></i>{{ permission.created_at ? new Date(permission.created_at).toLocaleDateString('id-ID') : '-' }}</span></td>
                                <td><span class="permission-actions">
                                    <button type="button" class="permission-action view" data-permission-action="view" :data-permission-id="permission.id"><i class="ri-eye-line" aria-hidden="true"></i>Lihat</button>
                                    <button type="button" class="permission-action edit" data-permission-action="edit" :data-permission-id="permission.id"><i class="ri-pencil-line" aria-hidden="true"></i>Edit</button>
                                    <button type="button" class="permission-action delete" data-permission-action="delete" :data-permission-id="permission.id"><i class="ri-delete-bin-line" aria-hidden="true"></i>Hapus</button>
                                </span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="filteredCount === 0" class="permission-empty">Tidak ada permission yang sesuai.</div>
            </div>
            <div class="permission-table-footer">
                <span>Menampilkan {{ firstRow }} – {{ lastRow }} dari {{ filteredCount }} permission</span>
                <nav class="permission-pagination" aria-label="Halaman permission">
                    <button type="button" :disabled="currentPage === 1" aria-label="Halaman sebelumnya" @click="goToPage(currentPage - 1)"><i class="ri-arrow-left-s-line" aria-hidden="true"></i></button>
                    <button v-for="number in pageNumbers" :key="number" type="button" :class="{ active: currentPage === number }" :aria-current="currentPage === number ? 'page' : undefined" @click="goToPage(number)">{{ number }}</button>
                    <button type="button" :disabled="currentPage === pageCount" aria-label="Halaman berikutnya" @click="goToPage(currentPage + 1)"><i class="ri-arrow-right-s-line" aria-hidden="true"></i></button>
                </nav>
            </div>
        </div>
    </section>

    <Teleport to="body">
        <Transition name="permission-dialog" @after-leave="afterModalLeave">
        <div v-if="modalMode" class="permission-modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
            <div class="modal-dialog modal-dialog-centered" role="dialog" aria-modal="true" :aria-label="modalMode === 'create' ? 'Tambah Permission' : modalMode === 'edit' ? 'Edit Permission' : 'Detail Permission'">
                <div class="modal-content permission-modal">
                    <div class="permission-modal-header">
                        <span class="permission-modal-icon"><i :class="modalMode === 'view' ? 'ri-eye-line' : modalMode === 'edit' ? 'ri-pencil-line' : 'ri-add-line'" aria-hidden="true"></i></span>
                        <div>
                            <h2>{{ modalMode === 'create' ? 'Tambah Permission' : modalMode === 'edit' ? 'Edit Permission' : 'Detail Permission' }}</h2>
                            <p>{{ modalMode === 'create' ? 'Buat izin akses baru untuk aplikasi.' : modalMode === 'edit' ? 'Perbarui nama izin akses ini.' : 'Informasi lengkap izin akses.' }}</p>
                        </div>
                        <button type="button" class="permission-modal-close" aria-label="Tutup" @click="closeModal"><i class="ri-close-line" aria-hidden="true"></i></button>
                    </div>
                    <form v-if="modalMode !== 'view'" @submit.prevent="submit">
                        <div class="permission-modal-body">
                            <label for="permission-name">Nama Permission <span>*</span></label>
                            <input id="permission-name" v-model="form.name" type="text" :class="{ invalid: form.errors.name }" placeholder="Contoh: view reports" maxlength="125" required autofocus />
                            <p v-if="form.errors.name" class="permission-error" role="alert">{{ form.errors.name }}</p>
                            <p v-else class="permission-hint">Gunakan nama yang jelas, misalnya <strong>view reports</strong>.</p>
                            <label>Guard</label>
                            <div class="permission-guard-field"><i class="ri-global-line" aria-hidden="true"></i>web</div>
                        </div>
                        <div class="permission-modal-footer">
                            <button type="button" class="permission-cancel-button" @click="closeModal">Batal</button>
                            <button type="submit" class="permission-save-button" :disabled="form.processing"><i class="ri-save-3-line" aria-hidden="true"></i>{{ form.processing ? 'Menyimpan...' : 'Simpan Permission' }}</button>
                        </div>
                    </form>
                    <template v-else>
                        <div class="permission-modal-body">
                            <dl class="permission-detail">
                                <div><dt>Nama Permission</dt><dd><strong>{{ selectedPermission.name }}</strong></dd></div>
                                <div><dt>Guard</dt><dd><span class="permission-guard"><i class="ri-global-line" aria-hidden="true"></i>{{ selectedPermission.guard_name }}</span></dd></div>
                                <div><dt>Dibuat</dt><dd>{{ selectedPermission.created_at ? new Date(selectedPermission.created_at).toLocaleString('id-ID') : '-' }}</dd></div>
                                <div><dt>Terakhir Diubah</dt><dd>{{ selectedPermission.updated_at ? new Date(selectedPermission.updated_at).toLocaleString('id-ID') : '-' }}</dd></div>
                            </dl>
                        </div>
                        <div class="permission-modal-footer"><button type="button" class="permission-save-button" @click="closeModal">Tutup</button></div>
                    </template>
                </div>
            </div>
        </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.permission-page {
    padding: 22px 12px 26px;
    color: #17133c;
}
.permission-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 18px;
    color: #666a9e;
    font-size: 14px;
}
.permission-breadcrumb strong { color: #17133c; }
.permission-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 28px;
}
.permission-heading-main { display: flex; align-items: center; gap: 20px; }
.permission-heading-icon,
.permission-modal-icon {
    display: grid;
    place-items: center;
    flex: none;
    width: 58px;
    height: 58px;
    border-radius: 11px;
    background: linear-gradient(145deg, #858aff, #4c41d9 65%, #3529b5);
    box-shadow: 0 8px 18px #5148dd33;
    color: white;
    font-size: 29px;
}
.permission-heading h1 { margin: 0 0 3px; font-size: 30px; font-weight: 800; line-height: 1.15; }
.permission-heading p { margin: 0; color: #666a9e; font-size: 16px; }
.permission-add-button,
.permission-save-button {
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
.permission-add-button:hover,
.permission-save-button:hover { background: #4638d5; }
.permission-add-button i { font-size: 20px; }
.permission-card {
    overflow: hidden;
    border: 1px solid #eeeeF8;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 8px 22px #16124b0d;
}
.permission-toolbar { display: flex; align-items: center; gap: 18px; padding: 16px; }
.permission-search,
.permission-filter {
    display: flex;
    align-items: center;
    gap: 12px;
    height: 46px;
    padding: 0 15px;
    border: 1px solid #cdd0e9;
    border-radius: 9px;
    color: #7579ad;
    background: #fff;
}
.permission-search { width: 345px; max-width: 100%; }
.permission-filter { width: 255px; max-width: 100%; }
.permission-search i,
.permission-filter i { flex: none; font-size: 21px; }
.permission-search input,
.permission-filter select { width: 100%; border: 0; outline: 0; background: transparent; color: #17133c; }
.permission-search input::placeholder { color: #767ba8; }
.permission-filter select { appearance: none; cursor: pointer; }
.permission-refresh {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    margin-left: auto;
    border: 1px solid #cdd0e9;
    border-radius: 9px;
    background: #fff;
    color: #23204b;
    font-size: 23px;
}
.permission-refresh:hover { background: #f2f2ff; }
.permission-table-area { padding: 0 10px; }
.permission-table-wrap { border: 1px solid #ececf7; border-radius: 11px; }
.permission-table-wrap :deep(.Selc),
.permission-table-wrap :deep(.asterisk) { display: none; }
.permission-table-wrap :deep(table) { width: 100%; min-width: 780px; margin: 0; color: #17133c; }
.permission-table-wrap :deep(th) {
    padding: 16px 14px;
    border: 0;
    background: #f7f7fc;
    color: #15152c;
    font-size: 14px;
    font-weight: 750;
    white-space: nowrap;
}
.permission-table-wrap :deep(th:not(:last-child)::after) {
    content: '↕';
    margin-left: 8px;
    color: #45436b;
    font-weight: 400;
}
.permission-table-wrap :deep(th:last-child) { min-width: 325px; text-align: center; }
.permission-table-wrap :deep(td) { padding: 10px 14px; border-color: #ececf7; vertical-align: middle; }
.permission-table-wrap :deep(tbody tr:last-child td) { border-bottom: 0; }
.permission-table-wrap :deep(tbody tr:nth-child(even)) { background: #f4f4ff; }
.permission-table-wrap :deep(tbody tr:hover) { background: #eeeefe; }
.permission-table-wrap :deep(.permission-name) { display: inline-flex; align-items: center; gap: 14px; min-width: 260px; }
.permission-table-wrap :deep(.permission-name strong) { font-size: 15px; font-weight: 700; }
.permission-table-wrap :deep(.permission-name-icon) {
    display: grid;
    place-items: center;
    width: 41px;
    height: 41px;
    border-radius: 10px;
    background: #f0f0ff;
    color: #5548e8;
    font-size: 19px;
}
.permission-guard, .permission-table-wrap :deep(.permission-guard) { display: inline-flex; align-items: center; gap: 9px; padding: 6px 13px; border-radius: 10px; background: #f0f0ff; color: #5147e6; font-weight: 700; }
.permission-guard i, .permission-table-wrap :deep(.permission-guard i) { font-size: 17px; }
.permission-table-wrap :deep(.permission-date) { display: inline-flex; align-items: center; gap: 10px; white-space: nowrap; }
.permission-table-wrap :deep(.permission-date i) { color: #24234c; font-size: 18px; }
.permission-table-wrap :deep(.permission-actions) { display: flex; justify-content: center; gap: 10px; white-space: nowrap; }
.permission-table-wrap :deep(.permission-action) { display: inline-flex; align-items: center; gap: 7px; min-height: 34px; padding: 0 10px; border: 1px solid; border-radius: 8px; background: transparent; font-size: 14px; font-weight: 700; }
.permission-table-wrap :deep(.permission-action i) { font-size: 17px; }
.permission-table-wrap :deep(.permission-action.view) { border-color: #6961f0; color: #5147e6; }
.permission-table-wrap :deep(.permission-action.edit) { border-color: #9697b0; color: #2f3053; }
.permission-table-wrap :deep(.permission-action.delete) { border-color: #fb597e; color: #ef2f5c; }
.permission-table-wrap :deep(.permission-action:hover) { background: #f0f0ff; }
.permission-table-wrap :deep(.permission-action.delete:hover) { background: #fff0f3; }
.permission-empty { padding: 26px 14px; color: #77799f; text-align: center; }
.permission-table-footer { display: flex; justify-content: space-between; align-items: center; gap: 15px; padding: 22px; font-size: 14px; }
.permission-pagination { display: flex; align-items: center; gap: 5px; }
.permission-pagination button { display: grid; place-items: center; min-width: 38px; height: 40px; padding: 0 7px; border: 1px solid #e2e3f2; border-radius: 8px; background: #fff; color: #30305d; }
.permission-pagination button.active { border-color: #5548e8; background: #5548e8; color: #fff; }
.permission-pagination button:disabled { opacity: .45; cursor: not-allowed; }
.permission-pagination button:not(:disabled):hover { border-color: #5548e8; }
.permission-pagination i { font-size: 20px; }
.permission-modal-backdrop {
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
.permission-dialog-enter-active,
.permission-dialog-leave-active { transition: opacity .24s ease; }
.permission-dialog-enter-from,
.permission-dialog-leave-to { opacity: 0; }
.permission-dialog-enter-active .modal-dialog,
.permission-dialog-leave-active .modal-dialog { transition: opacity .24s ease, transform .24s cubic-bezier(.2, .8, .2, 1); }
.permission-dialog-enter-from .modal-dialog,
.permission-dialog-leave-to .modal-dialog { opacity: 0; transform: translateY(16px) scale(.97); }
.permission-modal-backdrop .modal-dialog { width: min(100%, 550px); margin: auto; }
.permission-modal { overflow: hidden; border: 0; border-radius: 17px; background: #fff; color: #17133c; box-shadow: 0 20px 70px #100c3e40; }
.permission-modal-header { display: flex; align-items: center; gap: 16px; padding: 24px 26px; border-bottom: 1px solid #ececf7; }
.permission-modal-icon { width: 48px; height: 48px; font-size: 23px; }
.permission-modal-header h2 { margin: 0 0 3px; font-size: 21px; font-weight: 800; }
.permission-modal-header p { margin: 0; color: #77799f; font-size: 14px; }
.permission-modal-close { display: grid; place-items: center; width: 32px; height: 32px; margin: -12px -12px auto auto; border: 0; border-radius: 8px; background: transparent; color: #73759b; font-size: 24px; }
.permission-modal-close:hover { background: #f0f0ff; }
.permission-modal-body { padding: 26px; }
.permission-modal-body label { display: block; margin: 0 0 9px; font-size: 14px; font-weight: 700; }
.permission-modal-body label span { color: #ed315b; }
.permission-modal-body input { width: 100%; height: 46px; padding: 0 14px; border: 1px solid #cdd0e9; border-radius: 9px; outline: 0; color: #17133c; }
.permission-modal-body input:focus { border-color: #5548e8; box-shadow: 0 0 0 3px #5548e81c; }
.permission-modal-body input.invalid { border-color: #ed315b; }
.permission-hint, .permission-error { min-height: 22px; margin: 7px 0 18px; font-size: 13px; }
.permission-hint { color: #77799f; }
.permission-error { color: #ed315b; }
.permission-guard-field { display: flex; align-items: center; gap: 10px; height: 46px; padding: 0 14px; border: 1px solid #e0e1f1; border-radius: 9px; background: #f7f7ff; color: #4d46cc; font-weight: 700; }
.permission-modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 18px 26px 24px; border-top: 1px solid #ececf7; }
.permission-cancel-button { min-height: 44px; padding: 0 20px; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #30305d; font-weight: 700; }
.permission-save-button { min-height: 44px; }
.permission-save-button:disabled { opacity: .65; cursor: wait; }
.permission-detail { margin: 0; }
.permission-detail div { display: grid; grid-template-columns: 150px 1fr; gap: 14px; align-items: center; padding: 13px 0; border-bottom: 1px solid #eeeefa; }
.permission-detail div:last-child { border-bottom: 0; }
.permission-detail dt { color: #77799f; font-weight: 600; }
.permission-detail dd { margin: 0; }
@media (prefers-reduced-motion: reduce) {
    .permission-dialog-enter-active,
    .permission-dialog-leave-active,
    .permission-dialog-enter-active .modal-dialog,
    .permission-dialog-leave-active .modal-dialog { transition: none; }
}
@media (max-width: 767px) {
    .permission-page { padding: 18px 0 24px; }
    .permission-heading { align-items: flex-start; flex-direction: column; }
    .permission-heading h1 { font-size: 25px; }
    .permission-heading p { font-size: 14px; }
    .permission-add-button { width: 100%; }
    .permission-toolbar { flex-wrap: wrap; gap: 10px; }
    .permission-search { flex: 1 1 100%; width: 100%; }
    .permission-filter { flex: 1 1 auto; }
    .permission-table-footer { align-items: flex-start; flex-direction: column; }
    .permission-pagination { flex-wrap: wrap; }
}
</style>

<style>
[data-theme="dark"] .permission-page,
[data-theme="dark"] .permission-breadcrumb strong { color: #f4f4f5; }
[data-theme="dark"] .permission-card,
[data-theme="dark"] .permission-modal { background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .permission-search,
[data-theme="dark"] .permission-filter,
[data-theme="dark"] .permission-refresh,
[data-theme="dark"] .permission-pagination button,
[data-theme="dark"] .permission-cancel-button { border-color: #3b4259; background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .permission-search input,
[data-theme="dark"] .permission-filter select,
[data-theme="dark"] .permission-modal-body input { background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .permission-table-wrap { border-color: #393e50; }
[data-theme="dark"] .permission-table-wrap table {
    --bs-table-bg: transparent;
    --bs-table-color: #f4f4f5;
    --bs-table-border-color: #393e50;
    color: #f4f4f5;
}
[data-theme="dark"] .permission-table-wrap th { background: #292d3b; color: #f4f4f5; }
[data-theme="dark"] .permission-table-wrap td { border-color: #393e50; background: #1e2227; color: #f4f4f5; box-shadow: none; }
[data-theme="dark"] .permission-table-wrap tbody tr:nth-child(even) td { background: #2b2d44; }
[data-theme="dark"] .permission-table-wrap tbody tr:hover td { background: #34374b; }
[data-theme="dark"] .permission-table-wrap .permission-name-icon,
[data-theme="dark"] .permission-table-wrap .permission-guard,
[data-theme="dark"] .permission-modal .permission-guard { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .permission-table-wrap .permission-name strong,
[data-theme="dark"] .permission-table-wrap .permission-date,
[data-theme="dark"] .permission-table-wrap .permission-date i,
[data-theme="dark"] .permission-table-wrap .permission-action.edit,
[data-theme="dark"] .permission-table-wrap .permission-action.edit i { color: #f4f4f5; }
[data-theme="dark"] .permission-table-wrap .permission-action.view,
[data-theme="dark"] .permission-table-wrap .permission-action.view i { color: #aaa4ff; }
[data-theme="dark"] .permission-table-wrap .permission-action:hover { background: #34374b; }
[data-theme="dark"] .permission-modal-header,
[data-theme="dark"] .permission-modal-footer,
[data-theme="dark"] .permission-detail div { border-color: #393e50; }
[data-theme="dark"] .permission-guard-field { background: #30314f; color: #aaa4ff; border-color: #3b4259; }
[data-theme="dark"] .permission-pagination button.active { background: #5548e8; color: #fff; }
[data-theme="dark"] .permission-modal-body input { border-color: #3b4259; }
</style>
