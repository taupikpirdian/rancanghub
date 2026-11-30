<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { useAlert } from '../../../lib/useAlert';
import { useUnsavedChanges } from '../../../lib/useUnsavedChanges';

const props = defineProps({
    open: { type: Boolean, required: true },
    categories: { type: Array, required: true },
    statuses: { type: Array, required: true },
});

const emit = defineEmits(['close']);

const page = usePage();
const alert = useAlert();

const categoriesUrl = computed(() => page.props.navigation.serviceCategories);
const canCreate = computed(() => Boolean(page.props.auth?.canCreateServiceCategories));
const canUpdate = computed(() => Boolean(page.props.auth?.canUpdateServiceCategories));
const canDelete = computed(() => Boolean(page.props.auth?.canDeleteServiceCategories));

const formMode = ref(null);
const editingCategory = ref(null);
const togglingId = ref(null);

const form = useForm({
    name: '',
    description: '',
    status: 'active',
});
useUnsavedChanges(form, formMode);

watch(() => props.open, (isOpen) => {
    if (!isOpen) {
        formMode.value = null;
        editingCategory.value = null;
        form.reset();
        form.clearErrors();
    }
});

function startCreate() {
    if (!canCreate.value) {
        return;
    }

    editingCategory.value = null;
    form.defaults({
        name: '',
        description: '',
        status: 'active',
    });
    form.reset();
    form.clearErrors();
    formMode.value = 'create';
}

function startEdit(category) {
    if (!canUpdate.value) {
        return;
    }

    editingCategory.value = category;
    form.defaults({
        name: category.name ?? '',
        description: category.description ?? '',
        status: category.status ?? 'active',
    });
    form.reset();
    form.clearErrors();
    formMode.value = 'edit';
}

function cancelForm() {
    if (form.processing) {
        return;
    }
    formMode.value = null;
    editingCategory.value = null;
    form.clearErrors();
}

function closeModal() {
    if (!form.processing) {
        formMode.value = null;
        emit('close');
    }
}

function submitCategory() {
    if (form.processing) {
        return;
    }

    const mode = formMode.value;
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            const name = form.name.trim();
            formMode.value = null;
            editingCategory.value = null;
            form.defaults({ name: '', description: '', status: 'active' });
            form.reset();
            alert.success(mode === 'create'
                ? `Kategori ${name} berhasil ditambahkan.`
                : `Kategori ${name} berhasil diperbarui.`);
        },
        onError: () => alert.error('Periksa kembali isian kategori yang ditandai merah.', { title: 'Data Belum Lengkap' }),
    };

    if (mode === 'create') {
        form.post(categoriesUrl.value, options);
    } else if (editingCategory.value) {
        form.put(`${categoriesUrl.value}/${editingCategory.value.id}`, options);
    }
}

async function toggleStatus(category) {
    if (!canUpdate.value) {
        return;
    }

    const nextStatus = category.status === 'active' ? 'inactive' : 'active';
    const activate = nextStatus === 'active';
    const confirmed = await alert.confirm({
        title: activate ? 'Aktifkan kategori?' : 'Nonaktifkan kategori?',
        text: activate
            ? `Kategori ${category.name} dapat dipilih untuk layanan baru.`
            : `Kategori ${category.name} tidak dapat dipilih untuk layanan baru.`,
        confirmButtonText: activate ? 'Ya, aktifkan' : 'Ya, nonaktifkan',
    });
    if (!confirmed) {
        return;
    }

    router.patch(`${categoriesUrl.value}/${category.id}/status`, { status: nextStatus }, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => { togglingId.value = category.id; },
        onFinish: () => { togglingId.value = null; },
        onSuccess: () => alert.success(activate ? `Kategori ${category.name} diaktifkan.` : `Kategori ${category.name} dinonaktifkan.`),
        onError: errors => alert.error(errors.status ?? 'Status kategori gagal diperbarui.'),
    });
}

async function deleteCategory(category) {
    if (!canDelete.value) {
        return;
    }

    if (category.can_delete === false) {
        await alert.error(category.delete_blocked_reason ?? 'Kategori tidak dapat dihapus.');
        return;
    }

    const confirmed = await alert.confirm({
        title: 'Hapus kategori?',
        text: `Kategori "${category.name}" akan dihapus permanen.`,
        confirmButtonText: 'Ya, hapus',
    });
    if (!confirmed) {
        return;
    }

    router.delete(`${categoriesUrl.value}/${category.id}`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => alert.success(`Kategori ${category.name} berhasil dihapus.`),
        onError: errors => alert.error(errors.category ?? 'Kategori gagal dihapus.'),
    });
}
</script>

<template>
    <Teleport to="body">
        <Transition name="svc-dialog">
            <div v-if="open" class="svc-modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
                <div class="modal-dialog modal-dialog-centered modal-lg-custom" role="dialog" aria-modal="true" aria-label="Manage Categories">
                    <div class="modal-content svc-modal">
                        <div class="svc-modal-header">
                            <span class="svc-modal-icon"><i class="ri-folder-settings-line" aria-hidden="true"></i></span>
                            <div>
                                <h2>Manage Categories</h2>
                                <p>Kelola kategori layanan secara dinamis untuk Service Catalog.</p>
                            </div>
                            <button type="button" class="svc-modal-close" aria-label="Tutup" @click="closeModal">
                                <i class="ri-close-line" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div class="svc-modal-body">
                            <div class="cat-topbar">
                                <span>Total {{ categories.length }} kategori</span>
                                <button v-if="canCreate && !formMode" type="button" class="svc-save-button cat-add-btn" @click="startCreate">
                                    <i class="ri-add-line" aria-hidden="true"></i>Tambah Kategori
                                </button>
                            </div>

                            <form v-if="formMode" class="cat-form-card" @submit.prevent="submitCategory">
                                <h3>{{ formMode === 'create' ? 'Tambah Kategori Baru' : `Ubah Kategori: ${editingCategory?.name}` }}</h3>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label for="cat-name">Nama Kategori <span>*</span></label>
                                        <input
                                            id="cat-name"
                                            v-model="form.name"
                                            type="text"
                                            maxlength="100"
                                            :class="{ invalid: form.errors.name }"
                                            placeholder="Contoh: Cloud Storage"
                                        />
                                        <p v-if="form.errors.name" class="svc-error">{{ form.errors.name }}</p>
                                    </div>
                                    <div class="form-group">
                                        <label for="cat-status">Status <span>*</span></label>
                                        <select id="cat-status" v-model="form.status" :class="{ invalid: form.errors.status }">
                                            <option v-for="opt in statuses" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                        </select>
                                        <p v-if="form.errors.status" class="svc-error">{{ form.errors.status }}</p>
                                    </div>
                                    <div class="form-group full-width">
                                        <label for="cat-description">Deskripsi</label>
                                        <textarea
                                            id="cat-description"
                                            v-model="form.description"
                                            rows="2"
                                            maxlength="2000"
                                            :class="{ invalid: form.errors.description }"
                                            placeholder="Deskripsi singkat kategori layanan"
                                        ></textarea>
                                        <p v-if="form.errors.description" class="svc-error">{{ form.errors.description }}</p>
                                    </div>
                                </div>
                                <div class="cat-form-actions">
                                    <button type="button" class="svc-cancel-button" :disabled="form.processing" @click="cancelForm">Batal</button>
                                    <button type="submit" class="svc-save-button" :disabled="form.processing">
                                        <i class="ri-save-line" aria-hidden="true"></i>{{ form.processing ? 'Menyimpan...' : 'Simpan Kategori' }}
                                    </button>
                                </div>
                            </form>

                            <div class="table-responsive cat-table-wrap">
                                <table class="table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Kategori</th>
                                            <th scope="col" class="text-center">Layanan</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="category in categories" :key="category.id">
                                            <td>
                                                <div class="cat-name-cell">
                                                    <strong>{{ category.name }}</strong>
                                                    <small>{{ category.description || 'Tidak ada deskripsi' }}</small>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="cat-count-badge">{{ category.catalogs_count ?? 0 }}</span>
                                            </td>
                                            <td>
                                                <button
                                                    v-if="canUpdate"
                                                    type="button"
                                                    role="switch"
                                                    class="svc-switch"
                                                    :class="{ on: category.status === 'active' }"
                                                    :aria-checked="category.status === 'active'"
                                                    :disabled="togglingId === category.id"
                                                    @click="toggleStatus(category)"
                                                >
                                                    <span class="svc-switch-track"><span class="svc-switch-thumb"></span></span>
                                                    <span>{{ category.status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                                                </button>
                                                <span v-else class="svc-status-pill" :class="category.status">
                                                    <span class="status-dot"></span>
                                                    {{ category.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="cat-actions">
                                                    <button v-if="canUpdate" type="button" class="cat-btn edit" @click="startEdit(category)">
                                                        <i class="ri-pencil-line" aria-hidden="true"></i>Edit
                                                    </button>
                                                    <button
                                                        v-if="canDelete"
                                                        type="button"
                                                        class="cat-btn delete"
                                                        :disabled="category.can_delete === false"
                                                        :title="category.delete_blocked_reason || 'Hapus kategori'"
                                                        @click="deleteCategory(category)"
                                                    >
                                                        <i class="ri-delete-bin-line" aria-hidden="true"></i>Hapus
                                                    </button>
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="svc-modal-footer">
                            <button type="button" class="svc-cancel-button" @click="closeModal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-lg-custom { width: min(100%, 780px); margin: auto; }
.cat-topbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.cat-topbar span { font-size: 14px; font-weight: 600; color: #666a9e; }
.cat-add-btn { min-height: 40px; padding: 0 16px; font-size: 13px; }
.cat-form-card { padding: 16px; border: 1px solid #dfe1f4; border-radius: 12px; background: #fafafe; }
.cat-form-card h3 { margin: 0 0 12px; font-size: 14px; font-weight: 800; color: #4638d5; }
.cat-form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px; }
.cat-table-wrap { border: 1px solid #ececf7; border-radius: 10px; }
.cat-table-wrap table { width: 100%; margin: 0; color: #17133c; }
.cat-table-wrap th { padding: 12px; background: #f7f7fc; color: #15152c; font-size: 13px; font-weight: 750; border: 0; }
.cat-table-wrap td { padding: 10px 12px; border-color: #ececf7; font-size: 13px; vertical-align: middle; }
.cat-name-cell { display: flex; flex-direction: column; gap: 2px; }
.cat-name-cell small { color: #767ba8; font-size: 12px; }
.cat-count-badge { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 24px; padding: 0 8px; border-radius: 20px; background: #eef0ff; color: #4638d5; font-size: 12px; font-weight: 700; }
.cat-actions { display: flex; justify-content: center; gap: 6px; }
.cat-btn { display: inline-flex; align-items: center; gap: 4px; min-height: 30px; padding: 0 10px; border: 1px solid; border-radius: 7px; background: transparent; font-size: 12px; font-weight: 700; }
.cat-btn.edit { border-color: #9697b0; color: #2f3053; }
.cat-btn.delete { border-color: #fb597e; color: #ef2f5c; }
.cat-btn:disabled { opacity: .45; cursor: not-allowed; }
.cat-btn:not(:disabled):hover { background: #f0f0ff; }
.cat-btn.delete:not(:disabled):hover { background: #fff0f3; }

.svc-modal-backdrop { position: fixed; inset: 0; z-index: 1055; display: flex; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto; background: rgb(20 17 58 / 55%); }
.svc-dialog-enter-active, .svc-dialog-leave-active { transition: opacity .24s ease; }
.svc-dialog-enter-from, .svc-dialog-leave-to { opacity: 0; }
.svc-modal { overflow: hidden; border: 0; border-radius: 17px; background: #fff; color: #17133c; box-shadow: 0 20px 70px #100c3e40; }
.svc-modal-header { display: flex; align-items: center; gap: 16px; padding: 20px 24px; border-bottom: 1px solid #ececf7; }
.svc-modal-icon { display: grid; place-items: center; flex: none; width: 46px; height: 46px; border-radius: 11px; background: linear-gradient(145deg, #858aff, #4c41d9 65%, #3529b5); color: #fff; font-size: 22px; }
.svc-modal-header h2 { margin: 0 0 2px; font-size: 19px; font-weight: 800; }
.svc-modal-header p { margin: 0; color: #77799f; font-size: 13px; }
.svc-modal-close { display: grid; place-items: center; width: 32px; height: 32px; margin: -10px -10px auto auto; border: 0; border-radius: 8px; background: transparent; color: #73759b; font-size: 22px; }
.svc-modal-body { padding: 20px 24px; max-height: calc(85vh - 150px); overflow-y: auto; display: flex; flex-direction: column; gap: 16px; }
.svc-modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #ececf7; }
.svc-save-button { display: inline-flex; align-items: center; gap: 8px; min-height: 42px; padding: 0 18px; border: 0; border-radius: 9px; background: #5548e8; color: #fff; font-weight: 700; }
.svc-save-button:hover { background: #4638d5; }
.svc-cancel-button { min-height: 42px; padding: 0 18px; border: 1px solid #cdd0e9; border-radius: 9px; background: #fff; color: #30305d; font-weight: 700; }
.form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
.form-group { display: flex; flex-direction: column; }
.form-group.full-width { grid-column: 1 / -1; }
.form-group label { margin-bottom: 6px; font-size: 13px; font-weight: 700; }
.form-group label span { color: #ed315b; }
.form-group input, .form-group select, .form-group textarea { width: 100%; height: 42px; padding: 0 12px; border: 1px solid #cdd0e9; border-radius: 8px; outline: 0; font-size: 14px; }
.form-group textarea { height: auto; padding: 8px 12px; }
.form-group input.invalid, .form-group select.invalid, .form-group textarea.invalid { border-color: #ed315b; }
.svc-error { margin: 4px 0 0; font-size: 12px; color: #ed315b; }
.svc-status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; }
.svc-status-pill.active { background: #e6fcf5; color: #0ca678; }
.svc-status-pill.inactive { background: #fff5f5; color: #fa5252; }
.status-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
.svc-switch { display: inline-flex; align-items: center; gap: 8px; padding: 2px; border: 0; background: transparent; color: #6b7280; font-size: 12px; font-weight: 700; cursor: pointer; }
.svc-switch.on { color: #0b8a63; }
.svc-switch-track { position: relative; width: 36px; height: 20px; flex: none; border-radius: 20px; background: #cfd3e3; }
.svc-switch.on .svc-switch-track { background: #12b886; }
.svc-switch-thumb { position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: transform .15s ease; }
.svc-switch.on .svc-switch-thumb { transform: translateX(16px); }
@media (max-width: 767px) { .form-grid { grid-template-columns: 1fr; } }
</style>

<style>
[data-theme="dark"] .svc-modal { background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .svc-modal-header,
[data-theme="dark"] .svc-modal-footer,
[data-theme="dark"] .cat-table-wrap { border-color: #393e50; }
[data-theme="dark"] .cat-form-card { background: #242834; border-color: #3b4259; }
[data-theme="dark"] .cat-form-card h3 { color: #a5b4fc; }
[data-theme="dark"] .cat-table-wrap table { --bs-table-bg: transparent; color: #f4f4f5; }
[data-theme="dark"] .cat-table-wrap th { background: #292d3b; color: #f4f4f5; }
[data-theme="dark"] .cat-table-wrap td { border-color: #393e50; background: #1e2227; color: #f4f4f5; }
[data-theme="dark"] .cat-count-badge { background: #30314f; color: #aaa4ff; }
[data-theme="dark"] .cat-btn.edit { color: #e5e5f5; }
[data-theme="dark"] .cat-btn:hover { background: #34374b; }
[data-theme="dark"] .svc-cancel-button,
[data-theme="dark"] .form-group input,
[data-theme="dark"] .form-group select,
[data-theme="dark"] .form-group textarea { background-color: #20242c; color: #f4f4f5; border-color: #3b4259; }
</style>
