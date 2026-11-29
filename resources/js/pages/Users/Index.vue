<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../layouts/DashboardLayout.vue';
import { useAlert } from '../../lib/useAlert';
import { useUnsavedChanges } from '../../lib/useUnsavedChanges';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
});

const page = usePage();
const alert = useAlert();
const usersUrl = computed(() => page.props.navigation.users);

function getInitials(name) {
    const parts = String(name ?? '').trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return (parts[0] ?? 'U').slice(0, 2).toUpperCase();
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
const roleFilter = ref(props.filters.role ?? '');
const statusFilter = ref(props.filters.status ?? '');
const isLoading = ref(false);
let searchTimer = null;

function currentParams(extra = {}) {
    return Object.fromEntries(Object.entries({
        search: searchTerm.value.trim(),
        role: roleFilter.value,
        status: statusFilter.value,
        ...extra,
    }).filter(([, value]) => value !== '' && value !== null && value !== undefined));
}

function visit(params) {
    router.get(usersUrl.value, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['users', 'filters'],
        onStart: () => { isLoading.value = true; },
        onFinish: () => { isLoading.value = false; },
    });
}

watch(searchTerm, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => visit(currentParams()), 350);
});
watch([roleFilter, statusFilter], () => visit(currentParams()));

const meta = computed(() => props.users.meta);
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

function reloadUsers() {
    visit(currentParams({ page: meta.value.current_page }));
}

/* ---------- Status Toggle ---------- */
const togglingUserId = ref(null);

function canToggle(user) {
    return user.can_manage && !(user.is_self && user.is_active);
}

async function toggleStatus(user) {
    const activate = !user.is_active;
    const confirmed = await alert.confirm({
        title: activate ? 'Aktifkan akun?' : 'Nonaktifkan akun?',
        text: activate
            ? `${user.name} bisa login lagi.`
            : `${user.name} tidak bisa login, dan sesi yang sedang aktif langsung berakhir.`,
        confirmButtonText: activate ? 'Ya, aktifkan' : 'Ya, nonaktifkan',
    });
    if (!confirmed) {
        return;
    }

    router.patch(`${usersUrl.value}/${user.id}/status`, { is_active: activate }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { togglingUserId.value = user.id; },
        onFinish: () => { togglingUserId.value = null; },
        onSuccess: () => alert.success(activate ? `Akun ${user.name} diaktifkan.` : `Akun ${user.name} dinonaktifkan.`),
        onError: errors => alert.error(errors.is_active ?? 'Status akun gagal diperbarui.'),
    });
}

/* ---------- Delete ---------- */
async function deleteUser(user) {
    if (!user.can_delete) {
        return;
    }
    const confirmed = await alert.confirm({
        title: 'Hapus user?',
        text: `${user.name} (${user.email}) akan dihapus dari daftar user aktif.`,
        confirmButtonText: 'Ya, hapus',
    });
    if (!confirmed) {
        return;
    }

    router.delete(`${usersUrl.value}/${user.id}`, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => alert.success(`User ${user.name} berhasil dihapus.`),
        onError: errors => alert.error(errors.user ?? 'User gagal dihapus.'),
    });
}

/* ---------- Modal: create, edit, view ---------- */
const modalMode = ref(null);
const selectedUser = ref(null);
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: '',
    is_active: true,
});

watch(() => form.password, password => {
    if (modalMode.value === 'edit' && !password) {
        form.password_confirmation = '';
        showPasswordConfirmation.value = false;
    }
});
useUnsavedChanges(form, modalMode);

const isEditingSelf = computed(() => modalMode.value === 'edit' && Boolean(selectedUser.value?.is_self));
const modalTitle = computed(() => ({
    create: 'Tambah User',
    edit: 'Ubah User',
    view: 'Detail User',
})[modalMode.value] ?? '');

function openCreate() {
    selectedUser.value = null;
    showPassword.value = false;
    showPasswordConfirmation.value = false;
    form.defaults({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role: '',
        is_active: true,
    });
    form.reset();
    form.clearErrors();
    modalMode.value = 'create';
}

function openUser(user, mode) {
    selectedUser.value = user;
    showPassword.value = false;
    showPasswordConfirmation.value = false;
    form.defaults({
        name: user.name ?? '',
        email: user.email ?? '',
        password: '',
        password_confirmation: '',
        role: user.role ?? '',
        is_active: Boolean(user.is_active),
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
                ? `User ${name} berhasil ditambahkan.`
                : `Data user ${name} berhasil diperbarui.`);
        },
        onError: () => alert.error('Periksa kembali isian yang ditandai merah.', { title: 'Data Belum Lengkap' }),
    };

    if (mode === 'create') {
        form.post(usersUrl.value, options);
    } else {
        form.put(`${usersUrl.value}/${selectedUser.value.id}`, options);
    }
}

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});
</script>

<template>
    <section class="user-page gv-data-table">
        <nav class="user-breadcrumb" aria-label="Breadcrumb">
            <span>User Management</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i><strong>Users</strong>
        </nav>
        <div class="user-heading">
            <div class="user-heading-main">
                <span class="user-heading-icon"><i class="ri-user-settings-line" aria-hidden="true"></i></span>
                <div>
                    <h1>Users</h1>
                    <p>Kelola akun pengguna, role, dan status aktif.</p>
                </div>
            </div>
            <button type="button" class="user-add-button" @click="openCreate">
                <i class="ri-add-line" aria-hidden="true"></i>Tambah User
            </button>
        </div>

        <div class="user-card">
            <div class="user-toolbar">
                <label class="user-search">
                    <i class="ri-search-line" aria-hidden="true"></i>
                    <input v-model="searchTerm" type="search" placeholder="Cari nama atau email..." aria-label="Cari user" />
                </label>
                <label class="user-filter">
                    <i class="ri-shield-keyhole-line" aria-hidden="true"></i>
                    <select v-model="roleFilter" aria-label="Filter role">
                        <option value="">Semua Role</option>
                        <option v-for="role in options.filterRoles" :key="role" :value="role">{{ role }}</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <label class="user-filter user-filter-sm">
                    <i class="ri-toggle-line" aria-hidden="true"></i>
                    <select v-model="statusFilter" aria-label="Filter status">
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                </label>
                <button type="button" class="user-refresh" aria-label="Muat ulang user" title="Muat ulang" @click="reloadUsers">
                    <i class="ri-refresh-line" :class="{ 'user-spin': isLoading }" aria-hidden="true"></i>
                </button>
            </div>
            <div class="user-table-area">
                <div class="table-responsive user-table-wrap" :class="{ 'user-loading': isLoading }">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">No</th>
                                <th scope="col">User</th>
                                <th scope="col">Role</th>
                                <th scope="col">Status</th>
                                <th scope="col">Dibuat</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(user, index) in users.data" :key="user.id">
                                <td class="text-center"><span class="row-number">{{ (meta.from ?? 1) + index }}</span></td>
                                <td>
                                    <div class="user-profile-cell">
                                        <div class="user-avatar-circle">{{ getInitials(user.name) }}</div>
                                        <div class="user-profile-text">
                                            <strong>{{ user.name }}<span v-if="user.is_self" class="user-self-tag">Anda</span></strong>
                                            <small>{{ user.email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span v-if="user.role" class="user-role-badge" :class="user.role">{{ user.role }}</span>
                                    <span v-else class="text-muted">-</span>
                                </td>
                                <td>
                                    <button
                                        v-if="canToggle(user)"
                                        type="button"
                                        role="switch"
                                        class="user-switch"
                                        :class="{ on: user.is_active }"
                                        :aria-checked="user.is_active"
                                        :aria-label="`${user.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${user.name}`"
                                        :disabled="togglingUserId === user.id"
                                        @click="toggleStatus(user)"
                                    >
                                        <span class="user-switch-track"><span class="user-switch-thumb"></span></span>
                                        <span>{{ user.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                    <span v-else class="user-status-pill" :class="user.is_active ? 'active' : 'inactive'">
                                        <span class="status-dot"></span>
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="user-date"><i class="ri-calendar-line" aria-hidden="true"></i>{{ formatDate(user.created_at) }}</span>
                                </td>
                                <td>
                                    <span class="user-actions">
                                        <button type="button" class="user-action view" @click="openUser(user, 'view')">
                                            <i class="ri-eye-line" aria-hidden="true"></i>Lihat
                                        </button>
                                        <button v-if="user.can_manage" type="button" class="user-action edit" @click="openUser(user, 'edit')">
                                            <i class="ri-pencil-line" aria-hidden="true"></i>Edit
                                        </button>
                                        <button v-if="user.can_delete" type="button" class="user-action delete" @click="deleteUser(user)">
                                            <i class="ri-delete-bin-line" aria-hidden="true"></i>Hapus
                                        </button>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="users.data.length === 0" class="user-empty">Tidak ada user yang sesuai.</div>
            </div>
            <div class="user-table-footer">
                <span>Menampilkan {{ meta.from ?? 0 }} – {{ meta.to ?? 0 }} dari {{ meta.total }} user</span>
                <nav class="user-pagination" aria-label="Halaman user">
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
        <Transition name="user-dialog">
            <div v-if="modalMode" class="user-modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
                <div class="modal-dialog modal-dialog-centered" role="dialog" aria-modal="true" :aria-label="modalTitle">
                    <div class="modal-content user-modal">
                        <div class="user-modal-header">
                            <span class="user-modal-icon">
                                <i :class="modalMode === 'view' ? 'ri-eye-line' : modalMode === 'edit' ? 'ri-pencil-line' : 'ri-user-add-line'" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h2>{{ modalTitle }}</h2>
                                <p>{{ modalMode === 'create' ? 'Tambahkan akun pengguna baru dan tetapkan rolenya.' : modalMode === 'edit' ? 'Perbarui informasi akun dan role pengguna.' : 'Informasi lengkap akun pengguna.' }}</p>
                            </div>
                            <button type="button" class="user-modal-close" aria-label="Tutup" @click="closeModal">
                                <i class="ri-close-line" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form v-if="modalMode !== 'view'" @submit.prevent="submit">
                            <div class="user-modal-body">
                                <div class="form-grid">
                                    <div class="form-group full-width">
                                        <label for="user-name">Nama <span>*</span></label>
                                        <input id="user-name" v-model="form.name" type="text" :class="{ invalid: fieldError('name') }" placeholder="Nama lengkap" maxlength="150" />
                                        <p v-if="fieldError('name')" class="user-error">{{ fieldError('name') }}</p>
                                    </div>
                                    <div class="form-group full-width">
                                        <label for="user-email">Email <span>*</span></label>
                                        <input id="user-email" v-model="form.email" type="email" :class="{ invalid: fieldError('email') }" placeholder="nama@domain.com" maxlength="150" />
                                        <p v-if="fieldError('email')" class="user-error">{{ fieldError('email') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="user-password">Password <span v-if="modalMode === 'create'">*</span></label>
                                        <div class="user-password-field">
                                            <input
                                                id="user-password"
                                                v-model="form.password"
                                                :type="showPassword ? 'text' : 'password'"
                                                :class="{ invalid: fieldError('password') }"
                                                :placeholder="modalMode === 'edit' ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'"
                                                autocomplete="new-password"
                                            />
                                            <button type="button" class="user-password-toggle" :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'" @click="showPassword = !showPassword">
                                                <i :class="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <p v-if="fieldError('password')" class="user-error">{{ fieldError('password') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="user-password-confirmation">Konfirmasi Password <span v-if="modalMode === 'create' || form.password">*</span></label>
                                        <div class="user-password-field">
                                            <input
                                                id="user-password-confirmation"
                                                v-model="form.password_confirmation"
                                                :type="showPasswordConfirmation ? 'text' : 'password'"
                                                :class="{ invalid: fieldError('password_confirmation') }"
                                                placeholder="Ulangi password"
                                                autocomplete="new-password"
                                            />
                                            <button type="button" class="user-password-toggle" :aria-label="showPasswordConfirmation ? 'Sembunyikan konfirmasi password' : 'Lihat konfirmasi password'" @click="showPasswordConfirmation = !showPasswordConfirmation">
                                                <i :class="showPasswordConfirmation ? 'ri-eye-off-line' : 'ri-eye-line'" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <p v-if="fieldError('password_confirmation')" class="user-error">{{ fieldError('password_confirmation') }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="user-role">Role <span>*</span></label>
                                        <select id="user-role" v-model="form.role" :disabled="isEditingSelf" :class="{ invalid: fieldError('role') }">
                                            <option value="" disabled>Pilih role</option>
                                            <option v-for="role in options.roles" :key="role" :value="role">{{ role }}</option>
                                        </select>
                                        <p v-if="fieldError('role')" class="user-error">{{ fieldError('role') }}</p>
                                        <p v-else-if="isEditingSelf" class="user-hint">Role akun sendiri tidak bisa diubah.</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="user-status">Status Akun <span>*</span></label>
                                        <select id="user-status" v-model="form.is_active" :disabled="isEditingSelf" :class="{ invalid: fieldError('is_active') }">
                                            <option :value="true">Aktif (bisa login)</option>
                                            <option :value="false">Nonaktif (akses ditutup)</option>
                                        </select>
                                        <p v-if="fieldError('is_active')" class="user-error">{{ fieldError('is_active') }}</p>
                                        <p v-else-if="isEditingSelf" class="user-hint">Akun sendiri tidak bisa dinonaktifkan.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="user-modal-footer">
                                <button type="button" class="user-cancel-button" :disabled="form.processing" @click="closeModal">Batal</button>
                                <button type="submit" class="user-save-button" :disabled="form.processing">
                                    <i class="ri-save-line" aria-hidden="true"></i>{{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>

                        <div v-else-if="selectedUser" class="user-modal-body">
                            <div class="user-view-header-card">
                                <div class="user-view-avatar">{{ getInitials(selectedUser.name) }}</div>
                                <div>
                                    <h3>{{ selectedUser.name }}</h3>
                                    <p class="user-view-email">{{ selectedUser.email }}</p>
                                </div>
                            </div>
                            <dl class="user-detail-list">
                                <div>
                                    <dt>Role</dt>
                                    <dd><span v-if="selectedUser.role" class="user-role-badge" :class="selectedUser.role">{{ selectedUser.role }}</span><span v-else>-</span></dd>
                                </div>
                                <div>
                                    <dt>Status Akun</dt>
                                    <dd>
                                        <span class="user-status-pill" :class="selectedUser.is_active ? 'active' : 'inactive'">
                                            <span class="status-dot"></span>
                                            {{ selectedUser.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Dibuat</dt>
                                    <dd>{{ formatDate(selectedUser.created_at, true) }}</dd>
                                </div>
                                <div>
                                    <dt>Diperbarui</dt>
                                    <dd>{{ formatDate(selectedUser.updated_at, true) }}</dd>
                                </div>
                            </dl>
                        </div>
                        <div v-if="modalMode === 'view'" class="user-modal-footer">
                            <button type="button" class="user-cancel-button" @click="closeModal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.user-page {
    padding: 22px 12px 26px;
    color: #17133c;
}
.user-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 18px;
    color: #666a9e;
    font-size: 14px;
}
.user-breadcrumb strong { color: #17133c; }
.user-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 28px;
}
.user-heading-main { display: flex; align-items: center; gap: 20px; }
.user-heading-icon,
.user-modal-icon {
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
.user-heading h1 { margin: 0 0 3px; font-size: 30px; font-weight: 800; line-height: 1.15; }
.user-heading p { margin: 0; color: #666a9e; font-size: 16px; }
.user-add-button,
.user-save-button {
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
.user-add-button:hover,
.user-save-button:hover { background: #4638d5; }
.user-add-button i { font-size: 20px; }
.user-card {
    overflow: hidden;
    border: 1px solid #eeeef8;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 8px 22px #16124b0d;
}
.user-toolbar { display: flex; align-items: center; gap: 12px; padding: 16px; flex-wrap: wrap; }
.user-search,
.user-filter {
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
.user-search { width: 300px; max-width: 100%; flex: 1 1 250px; }
.user-filter { width: 190px; max-width: 100%; }
.user-filter-sm { width: 170px; }
.user-search i,
.user-filter i { flex: none; font-size: 19px; }
.user-search input,
.user-filter select { width: 100%; border: 0; outline: 0; background: transparent; color: #17133c; font-size: 14px; }
.user-search input::placeholder { color: #767ba8; }
.user-filter select { appearance: none; cursor: pointer; }
.user-refresh {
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
.user-refresh:hover { background: #f2f2ff; }
.user-table-area { padding: 0 10px; }
.user-table-wrap { border: 1px solid #ececf7; border-radius: 11px; }
.user-table-wrap.user-loading { opacity: .55; transition: opacity .15s ease; }
.user-table-wrap :deep(table) { width: 100%; min-width: 760px; margin: 0; color: #17133c; }
.user-table-wrap :deep(th) {
    padding: 16px 14px;
    border: 0;
    background: #f7f7fc;
    color: #15152c;
    font-size: 14px;
    font-weight: 750;
    white-space: nowrap;
}
.user-table-wrap :deep(th:first-child),
.user-table-wrap :deep(td:first-child) { width: 60px; text-align: center; }
.user-table-wrap :deep(th:last-child) { min-width: 240px; text-align: center; }
.user-table-wrap :deep(td) { padding: 12px 14px; border-color: #ececf7; vertical-align: middle; }
.user-table-wrap :deep(tbody tr:last-child td) { border-bottom: 0; }
.user-table-wrap :deep(tbody tr:nth-child(even)) { background: #f4f4ff; }
.user-table-wrap :deep(tbody tr:hover) { background: #eeeefe; }
.user-table-wrap :deep(.row-number) { font-weight: 600; color: #666a9e; font-size: 14px; }

.user-profile-cell { display: flex; align-items: center; gap: 12px; }
.user-avatar-circle {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6259ca, #5548e8);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    flex: none;
}
.user-profile-text { display: flex; flex-direction: column; }
.user-profile-text strong { font-size: 14px; color: #17133c; }
.user-profile-text small { color: #767ba8; font-size: 12px; }
.user-self-tag { margin-left: 6px; padding: 1px 7px; border-radius: 20px; background: #eeedff; color: #4638d5; font-size: 11px; font-weight: 700; vertical-align: 1px; }

.user-role-badge {
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    background: #edf2f7;
    color: #4a5568;
    text-transform: capitalize;
}
.user-role-badge.superadmin { background: #fff0f5; color: #e53e3e; font-weight: 700; }
.user-role-badge.admin { background: #eff6ff; color: #3182ce; }

.user-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}
.user-status-pill.active { background: #e6fcf5; color: #0ca678; }
.user-status-pill.inactive { background: #fff5f5; color: #fa5252; }
.status-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

.user-switch { display: inline-flex; align-items: center; gap: 8px; padding: 2px; border: 0; background: transparent; color: #6b7280; font-size: 13px; font-weight: 700; cursor: pointer; }
.user-switch.on { color: #0b8a63; }
.user-switch:disabled { opacity: .55; cursor: wait; }
.user-switch:focus-visible { outline: 2px solid #5548e8; outline-offset: 2px; border-radius: 20px; }
.user-switch-track { position: relative; width: 38px; height: 22px; flex: none; border-radius: 20px; background: #cfd3e3; transition: background .15s ease; }
.user-switch.on .user-switch-track { background: #12b886; }
.user-switch-thumb { position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px #0000003d; transition: transform .15s ease; }
.user-switch.on .user-switch-thumb { transform: translateX(16px); }

.user-date { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #4b5563; }
.user-table-wrap :deep(.user-actions) { display: flex; justify-content: center; gap: 8px; white-space: nowrap; }
.user-table-wrap :deep(.user-action) { display: inline-flex; align-items: center; gap: 6px; min-height: 32px; padding: 0 10px; border: 1px solid; border-radius: 7px; background: transparent; font-size: 13px; font-weight: 700; }
.user-table-wrap :deep(.user-action i) { font-size: 16px; }
.user-table-wrap :deep(.user-action.view) { border-color: #6961f0; color: #5147e6; }
.user-table-wrap :deep(.user-action.edit) { border-color: #9697b0; color: #2f3053; }
.user-table-wrap :deep(.user-action.delete) { border-color: #fb597e; color: #ef2f5c; }
.user-table-wrap :deep(.user-action:hover) { background: #f0f0ff; }
.user-table-wrap :deep(.user-action.delete:hover) { background: #fff0f3; }

.user-empty { padding: 26px 14px; color: #77799f; text-align: center; }
.user-table-footer { display: flex; justify-content: space-between; align-items: center; gap: 15px; padding: 22px; font-size: 14px; }
.user-pagination { display: flex; align-items: center; gap: 5px; }
.user-pagination button { display: grid; place-items: center; min-width: 38px; height: 40px; padding: 0 7px; border: 1px solid #e2e3f2; border-radius: 8px; background: #fff; color: #30305d; }
.user-pagination button.active { border-color: #5548e8; background: #5548e8; color: #fff; }
.user-pagination button:disabled { opacity: .45; cursor: not-allowed; }
.user-pagination button:not(:disabled):hover { border-color: #5548e8; }
.user-pagination i { font-size: 20px; }
.user-spin { animation: user-spin .8s linear infinite; }
@keyframes user-spin { to { transform: rotate(360deg); } }

.user-modal-backdrop {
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
.user-dialog-enter-active,
.user-dialog-leave-active { transition: opacity .24s ease; }
.user-dialog-enter-from,
.user-dialog-leave-to { opacity: 0; }
.user-dialog-enter-active .modal-dialog,
.user-dialog-leave-active .modal-dialog { transition: opacity .24s ease, transform .24s cubic-bezier(.2, .8, .2, 1); }
.user-dialog-enter-from .modal-dialog,
.user-dialog-leave-to .modal-dialog { opacity: 0; transform: translateY(16px) scale(.97); }
.user-modal-backdrop .modal-dialog { width: min(100%, 640px); margin: auto; }
.user-modal { overflow: hidden; border: 0; border-radius: 17px; background: #fff; color: #17133c; box-shadow: 0 20px 70px #100c3e40; }
.user-modal-header { display: flex; align-items: center; gap: 16px; padding: 22px 26px; border-bottom: 1px solid #ececf7; }
.user-modal-icon { width: 48px; height: 48px; font-size: 23px; }
.user-modal-header h2 { margin: 0 0 3px; font-size: 20px; font-weight: 800; }
.user-modal-header p { margin: 0; color: #77799f; font-size: 14px; }
.user-modal-close { display: grid; place-items: center; width: 32px; height: 32px; margin: -12px -12px auto auto; border: 0; border-radius: 8px; background: transparent; color: #73759b; font-size: 24px; }
.user-modal-close:hover { background: #f0f0ff; }
.user-modal-body { padding: 24px 26px; max-height: calc(85vh - 160px); overflow-y: auto; }

.form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
.form-group { position: relative; display: flex; flex-direction: column; }
.form-group.full-width { grid-column: 1 / -1; }
.form-group label { display: block; margin: 0 0 7px; font-size: 13px; font-weight: 700; color: #17133c; }
.form-group label span { color: #ed315b; }
.user-password-field { position: relative; }
.form-group .user-password-field input { width: 100%; padding-right: 45px; }
.user-password-toggle { position: absolute; top: 0; right: 0; height: 100%; width: 44px; border: 0; background: transparent; color: #777b92; cursor: pointer; font-size: 18px; }
.form-group input,
.form-group select {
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
.form-group select:focus { border-color: #5548e8; box-shadow: 0 0 0 3px #5548e81c; }
.form-group input.invalid,
.form-group select.invalid { border-color: #ed315b; }
.form-group input:disabled,
.form-group select:disabled { background-color: #f1f2f8; color: #8a8cab; cursor: not-allowed; }
.user-hint, .user-error { min-height: 18px; margin: 5px 0 0; font-size: 12px; }
.user-hint { color: #77799f; }
.user-error { color: #ed315b; }

.user-view-header-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 18px;
    border-radius: 12px;
    background: #f6f7fd;
    margin-bottom: 20px;
}
.user-view-avatar {
    width: 58px;
    height: 58px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6259ca, #5548e8);
    display: grid;
    place-items: center;
    font-size: 20px;
    font-weight: 800;
    color: #fff;
    flex: none;
}
.user-view-header-card h3 { margin: 0 0 2px; font-size: 18px; font-weight: 800; color: #17133c; }
.user-view-email { margin: 0; color: #767ba8; font-size: 14px; }
.user-detail-list { margin: 0; }
.user-detail-list div { display: grid; grid-template-columns: 160px 1fr; gap: 14px; padding: 12px 0; border-bottom: 1px solid #eeeefa; font-size: 13px; }
.user-detail-list div:last-child { border-bottom: 0; }
.user-detail-list dt { color: #77799f; font-weight: 600; }
.user-detail-list dd { margin: 0; color: #17133c; }

.user-modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 18px 26px 22px; border-top: 1px solid #ececf7; }
.user-cancel-button { min-height: 44px; padding: 0 20px; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #30305d; font-weight: 700; }
.user-save-button { min-height: 44px; }
.user-save-button:disabled,
.user-cancel-button:disabled { opacity: .65; cursor: wait; }

@media (max-width: 767px) {
    .user-page { padding: 18px 0 24px; }
    .user-heading { align-items: flex-start; flex-direction: column; }
    .user-heading h1 { font-size: 25px; }
    .user-heading p { font-size: 14px; }
    .user-add-button { width: 100%; }
    .user-toolbar { flex-wrap: wrap; gap: 10px; }
    .user-search { flex: 1 1 100%; width: 100%; }
    .user-filter, .user-filter-sm { flex: 1 1 auto; width: 100%; }
    .form-grid { grid-template-columns: 1fr; }
    .user-table-footer { align-items: flex-start; flex-direction: column; }
    .user-pagination { flex-wrap: wrap; }
}
</style>

<style>
[data-theme="dark"] .user-page,
[data-theme="dark"] .user-breadcrumb strong { color: #f4f4f5; }
[data-theme="dark"] .user-card,
[data-theme="dark"] .user-modal { background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .user-search,
[data-theme="dark"] .user-filter,
[data-theme="dark"] .user-refresh,
[data-theme="dark"] .user-pagination button,
[data-theme="dark"] .user-cancel-button { border-color: #3b4259; background: #20242c; color: #f4f4f5; }
[data-theme="dark"] .user-search input,
[data-theme="dark"] .user-filter select,
[data-theme="dark"] .form-group input,
[data-theme="dark"] .form-group select { background-color: #20242c; color: #f4f4f5; border-color: #3b4259; }
[data-theme="dark"] .user-table-wrap { border-color: #393e50; }
[data-theme="dark"] .user-table-wrap table {
    --bs-table-bg: transparent;
    --bs-table-color: #f4f4f5;
    --bs-table-border-color: #393e50;
    color: #f4f4f5;
}
[data-theme="dark"] .user-table-wrap th { background: #292d3b; color: #f4f4f5; }
[data-theme="dark"] .user-table-wrap td { border-color: #393e50; background: #1e2227; color: #f4f4f5; box-shadow: none; }
[data-theme="dark"] .user-table-wrap tbody tr:nth-child(even) td { background: #2b2d44; }
[data-theme="dark"] .user-table-wrap tbody tr:hover td { background: #34374b; }
[data-theme="dark"] .user-table-wrap .row-number { color: #aaa4ff; }
[data-theme="dark"] .user-profile-text strong { color: #f4f4f5; }
[data-theme="dark"] .user-profile-text small { color: #9aa1b9; }
[data-theme="dark"] .user-date { color: #adb5bd; }
[data-theme="dark"] .user-role-badge { background: #2b2f3e; color: #e2e8f0; }
[data-theme="dark"] .user-role-badge.superadmin { background: #4a1d24; color: #feb2b2; }
[data-theme="dark"] .user-role-badge.admin { background: #1a365d; color: #bee3f8; }
[data-theme="dark"] .user-status-pill.active { background: #133a2e; color: #6ee7b7; }
[data-theme="dark"] .user-status-pill.inactive { background: #3d1c24; color: #fca5a5; }
[data-theme="dark"] .user-table-wrap .user-action.edit { color: #e5e5f5; }
[data-theme="dark"] .user-table-wrap .user-action:hover { background: #34374b; }
[data-theme="dark"] .user-modal-header,
[data-theme="dark"] .user-modal-footer,
[data-theme="dark"] .user-detail-list div { border-color: #393e50; }
[data-theme="dark"] .user-pagination button.active { background: #5548e8; color: #fff; }
[data-theme="dark"] .user-view-header-card { background: #252936; }
[data-theme="dark"] .user-view-header-card h3,
[data-theme="dark"] .user-detail-list dd,
[data-theme="dark"] .form-group label { color: #f4f4f5; }
[data-theme="dark"] .user-view-email,
[data-theme="dark"] .user-detail-list dt { color: #9aa1b9; }
[data-theme="dark"] .user-self-tag { background: #2f3354; color: #c7d2fe; }
[data-theme="dark"] .user-switch-track { background: #3b4259; }
[data-theme="dark"] .user-switch.on .user-switch-track { background: #12b886; }
[data-theme="dark"] .user-switch { color: #aeb3cb; }
[data-theme="dark"] .user-switch.on { color: #6ee7b7; }
[data-theme="dark"] .form-group input:disabled,
[data-theme="dark"] .form-group select:disabled { background-color: #262a33; color: #8f93ad; }
</style>
