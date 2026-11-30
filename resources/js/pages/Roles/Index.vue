<script setup>
import { computed, onMounted, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../layouts/DashboardLayout.vue';
import { loadDashboardScript } from '../../lib/dashboardAssets';
import { useAlert } from '../../lib/useAlert';
import { useUnsavedChanges } from '../../lib/useUnsavedChanges';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    roles: { type: Array, required: true },
    permissions: { type: Array, default: () => [] },
});

const page = usePage();
const modalMode = ref(null);
const pendingSuccess = ref('');
const selectedRole = ref(null);
const notice = ref('');
const alert = useAlert();
const searchTerm = ref('');
const guardFilter = ref('all');
const permissionSearch = ref('');
const currentPage = ref(1);
const pageCount = ref(1);
const filteredCount = ref(props.roles.length);

const form = useForm({
    name: '',
    permissions: [],
});
useUnsavedChanges(form, modalMode);

const permissionSections = [
    { key: 'general', label: 'Umum', icon: 'ri-dashboard-line', names: ['view dashboard'] },
    { key: 'users', label: 'User Management', icon: 'ri-group-line', names: ['view users', 'create users', 'update users', 'delete users', 'view roles', 'create roles', 'update roles', 'delete roles', 'view permissions', 'create permissions', 'update permissions', 'delete permissions'] },
    { key: 'clients', label: 'Client', icon: 'ri-building-2-line', names: ['view clients', 'create clients', 'update clients', 'delete clients'] },
    { key: 'services', label: 'Service Management', icon: 'ri-customer-service-2-line', names: ['view service categories', 'create service categories', 'update service categories', 'delete service categories', 'view service catalogs', 'create service catalogs', 'update service catalogs', 'delete service catalogs'] },
    { key: 'infra', label: 'Infra', icon: 'ri-server-line', names: ['view infra sources', 'create infra sources', 'update infra sources', 'delete infra sources', 'view infra servers', 'create infra servers', 'update infra servers', 'delete infra servers'] },
];
const permissionSectionByName = new Map(permissionSections.flatMap(section => section.names.map(name => [name, section.key])));
const guards = computed(() => [...new Set(props.roles.map(role => role.guard_name))]);

const pageNumbers = computed(() => {
    const start = Math.max(1, Math.min(currentPage.value - 3, pageCount.value - 6));
    return Array.from({ length: Math.min(7, pageCount.value) }, (_, index) => start + index);
});

const firstRow = computed(() => filteredCount.value === 0 ? 0 : (currentPage.value - 1) * 5 + 1);
const lastRow = computed(() => Math.min(currentPage.value * 5, filteredCount.value));

const filteredAvailablePermissions = computed(() => {
    if (!permissionSearch.value.trim()) {
        return props.permissions;
    }
    const q = permissionSearch.value.toLowerCase();
    return props.permissions.filter(p => p.name.toLowerCase().includes(q));
});

const visiblePermissionSections = computed(() => {
    const sections = [...permissionSections, { key: 'other', label: 'Lainnya', icon: 'ri-shield-keyhole-line' }];

    return sections.map(section => ({
        ...section,
        permissions: filteredAvailablePermissions.value.filter(permission => (permissionSectionByName.get(permission.name) ?? 'other') === section.key),
    })).filter(section => section.permissions.length > 0);
});

const isAllFilteredSelected = computed(() => {
    if (!filteredAvailablePermissions.value.length) return false;
    return filteredAvailablePermissions.value.every(p => form.permissions.includes(p.name));
});

function toggleSelectAllFiltered() {
    if (isAllFilteredSelected.value) {
        const filteredNames = new Set(filteredAvailablePermissions.value.map(p => p.name));
        form.permissions = form.permissions.filter(name => !filteredNames.has(name));
    } else {
        const currentSet = new Set(form.permissions);
        filteredAvailablePermissions.value.forEach(p => currentSet.add(p.name));
        form.permissions = Array.from(currentSet);
    }
}

function selectedInSection(section) {
    return section.permissions.filter(permission => form.permissions.includes(permission.name)).length;
}

function toggleSection(section) {
    const names = new Set(section.permissions.map(permission => permission.name));
    if (selectedInSection(section) === section.permissions.length) {
        form.permissions = form.permissions.filter(name => !names.has(name));
    } else {
        form.permissions = [...new Set([...form.permissions, ...names])];
    }
}

let dataTable = null;

onMounted(async () => {
    try {
        await loadDashboardScript('/assets/js/data-table.js');
        dataTable = new window.RdataTB('roleTable');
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
        const role = props.roles[index];
        return (guardFilter.value === 'all' || role.guard_name === guardFilter.value)
            && (role.name.toLowerCase().includes(term) || role.guard_name.toLowerCase().includes(term));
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

function reloadRoles() {
    window.location.reload();
}

function roleIcon(name) {
    if (name.includes('superadmin')) return 'ri-shield-star-line';
    if (name.includes('admin')) return 'ri-admin-line';
    if (name.includes('operator')) return 'ri-user-settings-line';
    if (name.includes('teller')) return 'ri-bank-card-line';
    if (name.includes('manager')) return 'ri-briefcase-4-line';
    return 'ri-shield-user-line';
}

function openCreate() {
    selectedRole.value = null;
    form.reset();
    form.clearErrors();
    permissionSearch.value = '';
    modalMode.value = 'create';
}

function openRole(role, mode) {
    selectedRole.value = role;
    form.name = role.name;
    form.permissions = role.permissions ? role.permissions.map(p => p.name) : [];
    form.clearErrors();
    permissionSearch.value = '';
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
            pendingSuccess.value = mode === 'create' ? 'Role berhasil ditambahkan.' : 'Role berhasil diperbarui.';
            modalMode.value = null;
        },
    };
    if (modalMode.value === 'create') {
        form.post(page.props.navigation.roles, options);
    } else if (modalMode.value === 'edit') {
        form.put(`${page.props.navigation.roles}/${selectedRole.value.id}`, options);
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
    window.location.assign(page.props.navigation.roles);
}

async function confirmDelete(role) {
    if (role.name === 'superadmin') {
        await alert.error('Role superadmin tidak boleh dihapus.', { title: 'Tidak Diizinkan' });
        return;
    }

    const confirmed = await alert.confirm({
        title: 'Hapus role?',
        text: `Role "${role.name}" akan dihapus. Pengguna dengan role ini akan kehilangan akses terkait.`,
    });
    if (confirmed === null) {
        notice.value = 'Konfirmasi hapus gagal dimuat. Silakan coba lagi.';
        return;
    }
    if (confirmed) {
        router.delete(`${page.props.navigation.roles}/${role.id}`, {
            onSuccess: () => showSuccess('Role berhasil dihapus.'),
            onError: () => { notice.value = 'Role gagal dihapus.'; },
        });
    }
}

function handleTableClick(event) {
    const button = event.target.closest('button[data-role-action]');
    if (!button) return;

    const role = props.roles.find(item => item.id === Number(button.dataset.roleId));
    if (!role) return;

    const action = button.dataset.roleAction;
    if (action === 'delete') {
        confirmDelete(role);
    } else {
        openRole(role, action);
    }
}
</script>

<template>
    <section class="role-page">
        <nav class="role-breadcrumb" aria-label="Breadcrumb">
            <span>User Management</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i><strong>Role</strong>
        </nav>
        <div class="role-heading">
            <div class="role-heading-main">
                <span class="role-heading-icon"><i class="ri-shield-user-line" aria-hidden="true"></i></span>
                <div>
                    <h1>Role</h1>
                    <p>Kelola role dan penetapan izin akses (permission) untuk pengguna.</p>
                </div>
            </div>
            <button type="button" class="role-add-button" @click="openCreate">
                <i class="ri-add-line" aria-hidden="true"></i>Tambah Role
            </button>
        </div>

        <div v-if="notice" class="alert alert-danger" role="alert">{{ notice }}</div>
        <div class="role-card gv-data-table">
            <div class="role-toolbar">
                <label class="role-search">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <input v-model="searchTerm" type="search" placeholder="Cari role..." aria-label="Cari role" @input="applyFilters" />
                </label>
                <label class="role-filter">
                    <i class="ri-filter-3-line" aria-hidden="true"></i>
                    <select v-model="guardFilter" aria-label="Filter guard" @change="applyFilters">
                        <option value="all">Semua Guard</option>
                        <option v-for="guard in guards" :key="guard" :value="guard">{{ guard }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <button type="button" class="role-refresh" aria-label="Muat ulang role" title="Muat ulang" @click="reloadRoles">
                    <i class="ri-refresh-line" aria-hidden="true"></i>
                </button>
            </div>
            <div class="role-table-area" @click="handleTableClick">
                <div class="table-responsive role-table-wrap">
                    <table id="roleTable" v-once class="table align-middle mb-0">
                        <thead><tr>
                            <th scope="col">Nama Role</th>
                            <th scope="col">Guard</th>
                            <th scope="col">Permission</th>
                            <th scope="col">Pengguna</th>
                            <th scope="col">Dibuat</th>
                            <th scope="col">Aksi</th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="role in roles" :key="role.id">
                                <td><span class="role-name"><span class="role-name-icon"><i :class="roleIcon(role.name)" aria-hidden="true"></i></span><strong>{{ role.name }}</strong></span></td>
                                <td><span class="role-guard"><i class="ri-global-line" aria-hidden="true"></i>{{ role.guard_name }}</span></td>
                                <td><span class="role-badge"><i class="ri-key-2-line" aria-hidden="true"></i>{{ role.permissions_count ?? (role.permissions?.length || 0) }} permission</span></td>
                                <td><span class="role-badge"><i class="ri-user-line" aria-hidden="true"></i>{{ role.users_count ?? 0 }} user</span></td>
                                <td><span class="role-date"><i class="ri-calendar-line" aria-hidden="true"></i>{{ role.created_at ? new Date(role.created_at).toLocaleDateString('id-ID') : '-' }}</span></td>
                                <td><span class="role-actions">
                                    <button type="button" class="role-action view" data-role-action="view" :data-role-id="role.id"><i class="ri-eye-line" aria-hidden="true"></i>Lihat</button>
                                    <button type="button" class="role-action edit" data-role-action="edit" :data-role-id="role.id"><i class="ri-pencil-line" aria-hidden="true"></i>Edit</button>
                                    <button v-if="role.name !== 'superadmin'" type="button" class="role-action delete" data-role-action="delete" :data-role-id="role.id"><i class="ri-delete-bin-line" aria-hidden="true"></i>Hapus</button>
                                </span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="filteredCount === 0" class="role-empty">Tidak ada role yang sesuai.</div>
            </div>
            <div class="role-table-footer">
                <span>Menampilkan {{ firstRow }} – {{ lastRow }} dari {{ filteredCount }} role</span>
                <nav class="role-pagination" aria-label="Halaman role">
                    <button type="button" :disabled="currentPage === 1" aria-label="Halaman sebelumnya" @click="goToPage(currentPage - 1)"><i class="ri-arrow-left-s-line" aria-hidden="true"></i></button>
                    <button v-for="number in pageNumbers" :key="number" type="button" :class="{ active: currentPage === number }" :aria-current="currentPage === number ? 'page' : undefined" @click="goToPage(number)">{{ number }}</button>
                    <button type="button" :disabled="currentPage === pageCount" aria-label="Halaman berikutnya" @click="goToPage(currentPage + 1)"><i class="ri-arrow-right-s-line" aria-hidden="true"></i></button>
                </nav>
            </div>
        </div>
    </section>

    <Teleport to="body">
        <Transition name="role-dialog" @after-leave="afterModalLeave">
        <div v-if="modalMode" class="role-modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
            <div class="modal-dialog modal-dialog-centered" :class="{ 'modal-lg': modalMode !== 'view' || (selectedRole?.permissions?.length > 10) }" role="dialog" aria-modal="true" :aria-label="modalMode === 'create' ? 'Tambah Role' : modalMode === 'edit' ? 'Edit Role' : 'Detail Role'">
                <div class="modal-content role-modal">
                    <div class="role-modal-header">
                        <span class="role-modal-icon"><i :class="modalMode === 'view' ? 'ri-eye-line' : modalMode === 'edit' ? 'ri-pencil-line' : 'ri-add-line'" aria-hidden="true"></i></span>
                        <div>
                            <h2>{{ modalMode === 'create' ? 'Tambah Role' : modalMode === 'edit' ? 'Edit Role' : 'Detail Role' }}</h2>
                            <p>{{ modalMode === 'create' ? 'Buat role baru dan tentukan izin aksesnya.' : modalMode === 'edit' ? 'Perbarui nama role dan daftar izin aksesnya.' : 'Informasi lengkap role dan hak akses terkait.' }}</p>
                        </div>
                        <button type="button" class="role-modal-close" aria-label="Tutup" @click="closeModal"><i class="ri-close-line" aria-hidden="true"></i></button>
                    </div>
                    <form v-if="modalMode !== 'view'" @submit.prevent="submit">
                        <div class="role-modal-body">
                            <label for="role-name">Nama Role <span>*</span></label>
                            <input id="role-name" v-model="form.name" type="text" :class="{ invalid: form.errors.name }" placeholder="Contoh: teller" maxlength="125" required autofocus />
                            <p v-if="form.errors.name" class="role-error" role="alert">{{ form.errors.name }}</p>
                            <p v-else class="role-hint">Gunakan nama role yang jelas, misalnya <strong>teller</strong> atau <strong>manager</strong>.</p>
                            
                            <label>Guard</label>
                            <div class="role-guard-field"><i class="ri-global-line" aria-hidden="true"></i>web</div>

                            <div class="role-permissions-section">
                                <div class="role-permissions-heading">
                                    <div class="role-permissions-heading-title">
                                        <span class="role-permissions-heading-icon"><i class="ri-shield-keyhole-line" aria-hidden="true"></i></span>
                                        <div>
                                            <h3>Izin Akses</h3>
                                            <p>Pilih permission sesuai tugas role ini.</p>
                                        </div>
                                    </div>
                                    <span class="role-selected-count"><i class="ri-check-double-line" aria-hidden="true"></i>{{ form.permissions.length }} dari {{ permissions.length }} dipilih</span>
                                </div>
                                <div class="role-permissions-tools">
                                    <div class="role-permissions-search">
                                        <i class="ri-search-line" aria-hidden="true"></i>
                                        <input v-model="permissionSearch" type="search" placeholder="Cari permission..." aria-label="Cari permission" />
                                        <button v-if="permissionSearch" type="button" aria-label="Hapus pencarian" @click="permissionSearch = ''"><i class="ri-close-line" aria-hidden="true"></i></button>
                                    </div>
                                    <button type="button" class="role-select-all-btn" :disabled="filteredAvailablePermissions.length === 0" @click="toggleSelectAllFiltered">
                                        <i :class="isAllFilteredSelected ? 'ri-checkbox-circle-line' : 'ri-checkbox-multiple-line'" aria-hidden="true"></i>
                                        {{ isAllFilteredSelected ? 'Batalkan semua hasil' : 'Pilih semua hasil' }}
                                    </button>
                                </div>
                                <p class="role-permissions-result" aria-live="polite">{{ filteredAvailablePermissions.length }} permission {{ permissionSearch ? 'ditemukan' : 'tersedia' }}</p>
                                <div class="role-permissions-list">
                                    <section v-for="section in visiblePermissionSections" :key="section.key" class="role-permission-group" :aria-label="section.label">
                                        <div class="role-permission-group-heading">
                                            <span class="role-permission-group-icon"><i :class="section.icon" aria-hidden="true"></i></span>
                                            <div class="role-permission-group-title"><h4>{{ section.label }}</h4><span>{{ selectedInSection(section) }} / {{ section.permissions.length }} dipilih</span></div>
                                            <button type="button" class="role-permission-group-toggle" :aria-label="`${selectedInSection(section) === section.permissions.length ? 'Batalkan' : 'Pilih'} semua permission ${section.label}`" @click="toggleSection(section)">
                                                {{ selectedInSection(section) === section.permissions.length ? 'Batalkan grup' : 'Pilih grup' }}
                                            </button>
                                        </div>
                                        <div class="role-permissions-grid">
                                            <label v-for="permission in section.permissions" :key="permission.id" class="role-permission-checkbox-card" :class="{ checked: form.permissions.includes(permission.name) }">
                                                <input v-model="form.permissions" type="checkbox" :value="permission.name" />
                                                <span>{{ permission.name }}</span>
                                            </label>
                                        </div>
                                    </section>
                                    <div v-if="visiblePermissionSections.length === 0" class="role-permissions-empty">
                                        <i class="ri-search-eye-line" aria-hidden="true"></i>
                                        <strong>Permission tidak ditemukan</strong>
                                        <span>Coba kata kunci lain untuk mencari izin akses.</span>
                                    </div>
                                </div>
                                <p v-if="form.errors.permissions" class="role-error" role="alert">{{ form.errors.permissions }}</p>
                            </div>
                        </div>
                        <div class="role-modal-footer">
                            <button type="button" class="role-cancel-button" @click="closeModal">Batal</button>
                            <button type="submit" class="role-save-button" :disabled="form.processing"><i class="ri-save-3-line" aria-hidden="true"></i>{{ form.processing ? 'Menyimpan...' : 'Simpan Role' }}</button>
                        </div>
                    </form>
                    <template v-else>
                        <div class="role-modal-body">
                            <dl class="role-detail">
                                <div><dt>Nama Role</dt><dd><strong>{{ selectedRole.name }}</strong></dd></div>
                                <div><dt>Guard</dt><dd><span class="role-guard"><i class="ri-global-line" aria-hidden="true"></i>{{ selectedRole.guard_name }}</span></dd></div>
                                <div><dt>Total Pengguna</dt><dd><span class="role-badge"><i class="ri-user-line" aria-hidden="true"></i>{{ selectedRole.users_count ?? 0 }} Pengguna</span></dd></div>
                                <div><dt>Dibuat</dt><dd>{{ selectedRole.created_at ? new Date(selectedRole.created_at).toLocaleString('id-ID') : '-' }}</dd></div>
                                <div><dt>Terakhir Diubah</dt><dd>{{ selectedRole.updated_at ? new Date(selectedRole.updated_at).toLocaleString('id-ID') : '-' }}</dd></div>
                                <div>
                                    <dt>Izin Akses</dt>
                                    <dd>
                                        <div v-if="selectedRole.permissions && selectedRole.permissions.length" class="role-view-chips">
                                            <span v-for="perm in selectedRole.permissions" :key="perm.id" class="role-view-chip">
                                                <i class="ri-key-2-line" aria-hidden="true"></i>{{ perm.name }}
                                            </span>
                                        </div>
                                        <span v-else class="text-muted">Tidak ada permission yang ditugaskan ke role ini.</span>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                        <div class="role-modal-footer"><button type="button" class="role-save-button" @click="closeModal">Tutup</button></div>
                    </template>
                </div>
            </div>
        </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.role-page {
    padding: 22px 12px 26px;
    color: #17133c;
}
.role-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 18px;
    color: #666a9e;
    font-size: 14px;
}
.role-breadcrumb strong { color: #17133c; }
.role-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 28px;
}
.role-heading-main { display: flex; align-items: center; gap: 20px; }
.role-heading-icon,
.role-modal-icon {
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
.role-heading h1 { margin: 0 0 3px; font-size: 30px; font-weight: 800; line-height: 1.15; }
.role-heading p { margin: 0; color: #666a9e; font-size: 16px; }
.role-add-button,
.role-save-button {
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
.role-add-button:hover,
.role-save-button:hover { background: #4638d5; }
.role-add-button i { font-size: 20px; }
.role-card {
    overflow: hidden;
    border: 1px solid #eeeeF8;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 8px 22px #16124b0d;
}
.role-toolbar { display: flex; align-items: center; gap: 18px; padding: 16px; }
.role-search,
.role-filter {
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
.role-search { width: 345px; max-width: 100%; }
.role-filter { width: 255px; max-width: 100%; }
.role-search i,
.role-filter i { flex: none; font-size: 21px; }
.role-search input,
.role-filter select { width: 100%; border: 0; outline: 0; background: transparent; color: #17133c; }
.role-search input::placeholder { color: #767ba8; }
.role-filter select { appearance: none; cursor: pointer; }
.role-refresh {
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
.role-refresh:hover { background: #f2f2ff; }
.role-table-area { padding: 0 10px; }
.role-table-wrap { border: 1px solid #ececf7; border-radius: 11px; }
.role-table-wrap :deep(.Selc),
.role-table-wrap :deep(.asterisk) { display: none; }
.role-table-wrap :deep(table) { width: 100%; min-width: 850px; margin: 0; color: #17133c; }
.role-table-wrap :deep(th) {
    padding: 16px 14px;
    border: 0;
    background: #f7f7fc;
    color: #15152c;
    font-size: 14px;
    font-weight: 750;
    white-space: nowrap;
}
.role-table-wrap :deep(th:not(:last-child)::after) {
    content: '↕';
    margin-left: 8px;
    color: #45436b;
    font-weight: 400;
}
.role-table-wrap :deep(th:last-child) { min-width: 325px; text-align: center; }
.role-table-wrap :deep(td) { padding: 10px 14px; border-color: #ececf7; vertical-align: middle; }
.role-table-wrap :deep(tbody tr:last-child td) { border-bottom: 0; }
.role-table-wrap :deep(tbody tr:nth-child(even)) { background: #f4f4ff; }
.role-table-wrap :deep(tbody tr:hover) { background: #eeeefe; }
.role-table-wrap :deep(.role-name) { display: inline-flex; align-items: center; gap: 14px; min-width: 200px; }
.role-table-wrap :deep(.role-name strong) { font-size: 15px; font-weight: 700; }
.role-table-wrap :deep(.role-name-icon) {
    display: grid;
    place-items: center;
    width: 41px;
    height: 41px;
    border-radius: 10px;
    background: #f0f0ff;
    color: #5548e8;
    font-size: 19px;
}
.role-guard, .role-table-wrap :deep(.role-guard) { display: inline-flex; align-items: center; gap: 9px; padding: 6px 13px; border-radius: 10px; background: #f0f0ff; color: #5147e6; font-weight: 700; }
.role-guard i, .role-table-wrap :deep(.role-guard i) { font-size: 17px; }
.role-badge, .role-table-wrap :deep(.role-badge) { display: inline-flex; align-items: center; gap: 7px; padding: 5px 11px; border-radius: 8px; background: #eef2f6; color: #364152; font-weight: 600; font-size: 13px; }
.role-badge i, .role-table-wrap :deep(.role-badge i) { font-size: 15px; color: #5548e8; }
.role-table-wrap :deep(.role-date) { display: inline-flex; align-items: center; gap: 10px; white-space: nowrap; }
.role-table-wrap :deep(.role-date i) { color: #24234c; font-size: 18px; }
.role-table-wrap :deep(.role-actions) { display: flex; justify-content: center; gap: 10px; white-space: nowrap; }
.role-table-wrap :deep(.role-action) { display: inline-flex; align-items: center; gap: 7px; min-height: 34px; padding: 0 10px; border: 1px solid; border-radius: 8px; background: transparent; font-size: 14px; font-weight: 700; }
.role-table-wrap :deep(.role-action i) { font-size: 17px; }
.role-table-wrap :deep(.role-action.view) { border-color: #6961f0; color: #5147e6; }
.role-table-wrap :deep(.role-action.edit) { border-color: #9697b0; color: #2f3053; }
.role-table-wrap :deep(.role-action.delete) { border-color: #fb597e; color: #ef2f5c; }
.role-table-wrap :deep(.role-action:hover) { background: #f0f0ff; }
.role-table-wrap :deep(.role-action.delete:hover) { background: #fff0f3; }
.role-empty { padding: 26px 14px; color: #77799f; text-align: center; }
.role-table-footer { display: flex; justify-content: space-between; align-items: center; gap: 15px; padding: 22px; font-size: 14px; }
.role-pagination { display: flex; align-items: center; gap: 5px; }
.role-pagination button { display: grid; place-items: center; min-width: 38px; height: 40px; padding: 0 7px; border: 1px solid #e2e3f2; border-radius: 8px; background: #fff; color: #30305d; }
.role-pagination button.active { border-color: #5548e8; background: #5548e8; color: #fff; }
.role-pagination button:disabled { opacity: .45; cursor: not-allowed; }
.role-pagination button:not(:disabled):hover { border-color: #5548e8; }
.role-pagination i { font-size: 20px; }
.role-modal-backdrop {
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
.role-dialog-enter-active,
.role-dialog-leave-active { transition: opacity .24s ease; }
.role-dialog-enter-from,
.role-dialog-leave-to { opacity: 0; }
.role-dialog-enter-active .modal-dialog,
.role-dialog-leave-active .modal-dialog { transition: opacity .24s ease, transform .24s cubic-bezier(.2, .8, .2, 1); }
.role-dialog-enter-from .modal-dialog,
.role-dialog-leave-to .modal-dialog { opacity: 0; transform: translateY(16px) scale(.97); }
.role-modal-backdrop .modal-dialog { width: min(100%, 600px); margin: auto; }
.role-modal-backdrop .modal-dialog.modal-lg { width: min(100%, 820px); }
.role-modal { overflow: hidden; border: 0; border-radius: 17px; background: #fff; color: #17133c; box-shadow: 0 20px 70px #100c3e40; }
.role-modal-header { display: flex; align-items: center; gap: 16px; padding: 24px 26px; border-bottom: 1px solid #ececf7; }
.role-modal-icon { width: 48px; height: 48px; font-size: 23px; }
.role-modal-header h2 { margin: 0 0 3px; font-size: 21px; font-weight: 800; }
.role-modal-header p { margin: 0; color: #77799f; font-size: 14px; }
.role-modal-close { display: grid; place-items: center; width: 32px; height: 32px; margin: -12px -12px auto auto; border: 0; border-radius: 8px; background: transparent; color: #73759b; font-size: 24px; }
.role-modal-close:hover { background: #f0f0ff; }
.role-modal-body { padding: 26px; max-height: calc(90vh - 160px); overflow-y: auto; }
.role-modal-body label { display: block; margin: 0 0 9px; font-size: 14px; font-weight: 700; }
.role-modal-body label[for="role-name"] span { color: #ed315b; }
.role-modal-body input[type="text"] { width: 100%; height: 46px; padding: 0 14px; border: 1px solid #cdd0e9; border-radius: 9px; outline: 0; color: #17133c; }
.role-modal-body input[type="text"]:focus { border-color: #5548e8; box-shadow: 0 0 0 3px #5548e81c; }
.role-modal-body input[type="text"].invalid { border-color: #ed315b; }
.role-hint, .role-error { min-height: 22px; margin: 7px 0 18px; font-size: 13px; }
.role-hint { color: #77799f; }
.role-error { color: #ed315b; }
.role-guard-field { display: flex; align-items: center; gap: 10px; height: 46px; padding: 0 14px; border: 1px solid #e0e1f1; border-radius: 9px; background: #f7f7ff; color: #4d46cc; font-weight: 700; margin-bottom: 22px; }

.role-permissions-section {
    border-top: 1px solid #ececf7;
    padding-top: 22px;
    margin-top: 8px;
}
.role-permissions-heading,
.role-permissions-heading-title {
    display: flex;
    align-items: center;
    gap: 13px;
}
.role-permissions-heading { justify-content: space-between; margin-bottom: 20px; }
.role-permissions-heading-icon,
.role-permission-group-icon {
    display: grid;
    place-items: center;
    flex: none;
    width: 40px;
    height: 40px;
    border-radius: 11px;
    background: #eeeeff;
    color: #5548e8;
    font-size: 20px;
}
.role-permissions-heading h3 { margin: 0; font-size: 17px; font-weight: 800; }
.role-permissions-heading p { margin: 2px 0 0; color: #77799f; font-size: 13px; }
.role-selected-count {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    flex: none;
    padding: 8px 11px;
    border-radius: 8px;
    background: #f0efff;
    color: #5147d8;
    font-size: 12px;
    font-weight: 700;
}
.role-selected-count i { font-size: 17px; }
.role-permissions-tools { display: flex; align-items: center; gap: 12px; }
.role-modal-body .role-permissions-search {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    height: 44px;
    margin: 0;
    padding: 0 13px;
    border: 1px solid #cdd0e9;
    border-radius: 9px;
    background: #fff;
    color: #77799f;
}
.role-permissions-search > i { font-size: 19px; }
.role-permissions-search input {
    width: 100%;
    border: 0;
    outline: 0;
    background: transparent;
    color: #17133c;
    font-size: 13px;
}
.role-permissions-search button { display: grid; place-items: center; padding: 2px; border: 0; background: transparent; color: #77799f; font-size: 18px; }
.role-permissions-search:focus-within { border-color: #5548e8; box-shadow: 0 0 0 3px #5548e81c; }
.role-select-all-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 44px;
    padding: 0 14px;
    border: 1px solid #d8d6fa;
    border-radius: 9px;
    background: #f6f5ff;
    color: #5147d8;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}
.role-select-all-btn i { font-size: 17px; }
.role-select-all-btn:hover { background: #eae8ff; }
.role-select-all-btn:disabled { opacity: .5; cursor: not-allowed; }
.role-permissions-result { margin: 12px 0 9px; color: #77799f; font-size: 12px; }
.role-permissions-list {
    display: flex;
    flex-direction: column;
    gap: 11px;
    max-height: 348px;
    padding: 1px 5px 3px 1px;
    overflow-y: auto;
    scrollbar-color: #c8c5ed transparent;
    scrollbar-width: thin;
}
.role-permission-group { flex: none; overflow: hidden; border: 1px solid #e5e6f3; border-radius: 11px; background: #fff; }
.role-permission-group-heading { display: flex; align-items: center; gap: 11px; padding: 11px 13px; background: #f7f7fc; }
.role-permission-group-icon { width: 33px; height: 33px; border-radius: 8px; font-size: 17px; }
.role-permission-group-title { display: flex; align-items: baseline; gap: 8px; min-width: 0; }
.role-permission-group-title h4 { margin: 0; font-size: 13px; font-weight: 800; }
.role-permission-group-title span { color: #77799f; font-size: 11px; white-space: nowrap; }
.role-permission-group-toggle { margin-left: auto; padding: 5px 8px; border: 0; border-radius: 6px; background: transparent; color: #5147d8; font-size: 12px; font-weight: 700; white-space: nowrap; }
.role-permission-group-toggle:hover { background: #eae8ff; }
.role-permissions-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    padding: 11px 13px 13px;
}
.role-modal-body .role-permission-checkbox-card {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 43px;
    margin: 0;
    padding: 8px 11px;
    border: 1px solid #e2e3f2;
    border-radius: 8px;
    background: #fff;
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease, box-shadow .15s ease;
    user-select: none;
    font-size: 13px;
    font-weight: 600;
}
.role-permission-checkbox-card input[type="checkbox"] {
    appearance: none;
    display: grid;
    place-items: center;
    flex: none;
    width: 19px;
    height: 19px;
    margin: 0;
    border: 1.5px solid #aaaecd;
    border-radius: 5px;
    background: #fff;
    cursor: pointer;
}
.role-permission-checkbox-card input[type="checkbox"]:checked { border-color: #5548e8; background: #5548e8; }
.role-permission-checkbox-card input[type="checkbox"]:checked::after { content: '✓'; color: #fff; font-size: 13px; font-weight: 800; line-height: 1; }
.role-permission-checkbox-card input[type="checkbox"]:focus-visible { outline: 3px solid #5548e866; outline-offset: 2px; }
.role-permission-checkbox-card span { text-transform: capitalize; }
.role-modal-body .role-permission-checkbox-card.checked {
    border-color: #5548e8;
    background: #f4f4ff;
    color: #5147d8;
}
.role-modal-body .role-permission-checkbox-card:hover { border-color: #a8a2f5; box-shadow: 0 2px 6px #5148dd12; }
.role-permissions-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    padding: 34px 20px;
    border: 1px dashed #cdd0e9;
    border-radius: 11px;
    color: #77799f;
    font-size: 13px;
}
.role-permissions-empty i { margin-bottom: 4px; color: #5548e8; font-size: 29px; }
.role-permissions-empty strong { color: #17133c; font-size: 14px; }
.role-modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 18px 26px 24px; border-top: 1px solid #ececf7; }
.role-cancel-button { min-height: 44px; padding: 0 20px; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #30305d; font-weight: 700; }
.role-save-button { min-height: 44px; }
.role-save-button:disabled { opacity: .65; cursor: wait; }
.role-detail { margin: 0; }
.role-detail div { display: grid; grid-template-columns: 150px 1fr; gap: 14px; align-items: start; padding: 13px 0; border-bottom: 1px solid #eeeefa; }
.role-detail div:last-child { border-bottom: 0; }
.role-detail dt { color: #77799f; font-weight: 600; padding-top: 2px; }
.role-detail dd { margin: 0; }
.role-view-chips { display: flex; flex-wrap: wrap; gap: 7px; max-height: 200px; overflow-y: auto; padding-right: 4px; }
.role-view-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 6px;
    background: #f0f0ff;
    color: #5147e6;
    font-size: 12px;
    font-weight: 600;
}
.role-view-chip i { font-size: 14px; }

@media (prefers-reduced-motion: reduce) {
    .role-dialog-enter-active,
    .role-dialog-leave-active,
    .role-dialog-enter-active .modal-dialog,
    .role-dialog-leave-active .modal-dialog { transition: none; }
}
@media (max-width: 767px) {
    .role-page { padding: 18px 0 24px; }
    .role-heading { align-items: flex-start; flex-direction: column; }
    .role-heading h1 { font-size: 25px; }
    .role-heading p { font-size: 14px; }
    .role-add-button { width: 100%; }
    .role-toolbar { flex-wrap: wrap; gap: 10px; }
    .role-search { flex: 1 1 100%; width: 100%; }
    .role-filter { flex: 1 1 auto; }
    .role-table-footer { align-items: flex-start; flex-direction: column; }
    .role-pagination { flex-wrap: wrap; }
    .role-modal-body { padding: 20px; }
    .role-permissions-heading { align-items: flex-start; flex-direction: column; }
    .role-permissions-tools { align-items: stretch; flex-direction: column; }
    .role-select-all-btn { width: 100%; }
    .role-permission-group-title { align-items: flex-start; flex-direction: column; gap: 1px; }
    .role-permissions-grid { grid-template-columns: 1fr; }
}
</style>

<style>
[data-theme="dark"] .role-page,
[data-theme="dark"] .role-breadcrumb strong { color: #f4f4f5; }
[data-theme="dark"] .role-card,
[data-theme="dark"] .role-modal { background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .role-search,
[data-theme="dark"] .role-filter,
[data-theme="dark"] .role-refresh,
[data-theme="dark"] .role-pagination button,
[data-theme="dark"] .role-cancel-button { border-color: #3b4259; background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .role-search input,
[data-theme="dark"] .role-filter select,
[data-theme="dark"] .role-modal-body input[type="text"],
[data-theme="dark"] .role-permissions-search input { background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .role-table-wrap { border-color: #393e50; }
[data-theme="dark"] .role-table-wrap table {
    --bs-table-bg: transparent;
    --bs-table-color: #f4f4f5;
    --bs-table-border-color: #393e50;
    color: #f4f4f5;
}
[data-theme="dark"] .role-table-wrap th { background: #292d3b; color: #f4f4f5; }
[data-theme="dark"] .role-table-wrap td { border-color: #393e50; background: #1e2227; color: #f4f4f5; box-shadow: none; }
[data-theme="dark"] .role-table-wrap tbody tr:nth-child(even) td { background: #2b2d44; }
[data-theme="dark"] .role-table-wrap tbody tr:hover td { background: #34374b; }
[data-theme="dark"] .role-table-wrap .role-name-icon,
[data-theme="dark"] .role-guard { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .role-badge { background: #2c3245; color: #d0d7de; }
[data-theme="dark"] .role-badge i { color: #858aff; }
[data-theme="dark"] .role-table-wrap .role-date i,
[data-theme="dark"] .role-table-wrap .role-action.edit { color: #e5e5f5; }
[data-theme="dark"] .role-table-wrap .role-action:hover { background: #34374b; }
[data-theme="dark"] .role-modal-header,
[data-theme="dark"] .role-modal-footer,
[data-theme="dark"] .role-detail div,
[data-theme="dark"] .role-permissions-section { border-color: #393e50; }
[data-theme="dark"] .role-guard-field { background: #30314f; color: #aaa4ff; border-color: #3b4259; }
[data-theme="dark"] .role-pagination button.active { background: #5548e8; color: #fff; }
[data-theme="dark"] .role-modal-body input[type="text"],
[data-theme="dark"] .role-modal-body .role-permissions-search { border-color: #3b4259; background: #20242c; }
[data-theme="dark"] .role-modal-body .role-permissions-search input { background: transparent; }
[data-theme="dark"] .role-selected-count,
[data-theme="dark"] .role-permissions-heading-icon,
[data-theme="dark"] .role-permission-group-icon { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .role-select-all-btn { border-color: #494775; background: #30314f; color: #c5c1ff; }
[data-theme="dark"] .role-select-all-btn:hover,
[data-theme="dark"] .role-permission-group-toggle:hover { background: #3b3c62; }
[data-theme="dark"] .role-permission-group { border-color: #393e50; background: #20242c; }
[data-theme="dark"] .role-permission-group-heading { background: #292d3b; }
[data-theme="dark"] .role-permission-group-toggle { color: #aaa4ff; }
body[data-theme="dark"] .role-modal-body .role-permission-checkbox-card { border-color: #3b4259; background-color: #20242c; color: #f4f4f5; }
body[data-theme="dark"] .role-modal-body .role-permission-checkbox-card.checked { border-color: #7771f0; background-color: #30314f; color: #c5c1ff; }
body[data-theme="dark"] .role-permission-checkbox-card input[type="checkbox"] { border-color: #767b99; background-color: #20242c; }
body[data-theme="dark"] .role-permission-checkbox-card input[type="checkbox"]:checked { border-color: #7771f0; background-color: #645ced; }
[data-theme="dark"] .role-permissions-empty { border-color: #3b4259; }
[data-theme="dark"] .role-permissions-empty strong { color: #f4f4f5; }
[data-theme="dark"] .role-view-chip { background: #30314f; color: #aaa4ff; }
</style>
