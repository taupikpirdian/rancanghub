<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    form: { type: Object, required: true },
    mode: { type: String, required: true },
    selectedCatalog: { type: Object, default: null },
    options: { type: Object, required: true },
});

const selectableCategories = computed(() => {
    const activeCategories = (props.options.categories ?? []).filter(category => category.status === 'active');

    if (props.mode === 'edit' && props.selectedCatalog?.service_category_id) {
        const currentId = Number(props.selectedCatalog.service_category_id);
        const alreadyIncluded = activeCategories.some(category => Number(category.id) === currentId);

        if (!alreadyIncluded) {
            const existing = (props.options.categories ?? []).find(category => Number(category.id) === currentId);
            if (existing) {
                return [
                    { ...existing, labelSuffix: ' (Nonaktif)' },
                    ...activeCategories,
                ];
            }
        }
    }

    return activeCategories;
});

function formatDecimalInput(rawValue) {
    if (rawValue === null || rawValue === undefined || rawValue === '') {
        return '';
    }

    const stringValue = String(rawValue).trim();
    if (stringValue === '') {
        return '';
    }

    const [integerPart, fractionPart] = stringValue.split('.');
    const groupedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    if (fractionPart === undefined) {
        return groupedInteger;
    }

    if (fractionPart === '00') {
        return groupedInteger;
    }

    return `${groupedInteger},${fractionPart.replace(/0+$/, '') || '0'}`;
}

const priceDisplay = ref(formatDecimalInput(props.form.default_price));

watch(() => props.form.default_price, (value) => {
    const formatted = formatDecimalInput(value);
    if (value === null || value === '') {
        priceDisplay.value = '';
    } else if (parsePriceDisplay(priceDisplay.value) !== normalizePriceValue(value)) {
        priceDisplay.value = formatted;
    }
});

watch(() => props.mode, () => {
    priceDisplay.value = formatDecimalInput(props.form.default_price);
});

watch(() => props.form.billing_type, (type) => {
    if (type === 'one_time') {
        props.form.billing_cycle = '';
    } else if (!props.form.billing_cycle) {
        props.form.billing_cycle = 'monthly';
    }
});

function normalizePriceValue(val) {
    if (val === null || val === undefined || val === '') {
        return null;
    }
    return String(val).replace(/\.00$/, '');
}

function parsePriceDisplay(input) {
    const raw = String(input ?? '').trim();
    if (raw === '') {
        return null;
    }

    // Remove Indonesian thousand dots; convert comma decimal separator to dot.
    const cleaned = raw.replace(/\./g, '').replace(/[^0-9,]/g, '');
    if (cleaned === '') {
        return null;
    }

    const parts = cleaned.split(',');
    const intDigits = parts[0].replace(/^0+(?=\d)/, '') || '0';
    if (parts.length === 1) {
        return intDigits;
    }

    const decDigits = parts[1].slice(0, 2);
    return decDigits === '' ? intDigits : `${intDigits}.${decDigits}`;
}

function onPriceInput(event) {
    const inputValue = event.target.value;
    const raw = String(inputValue ?? '').trim();

    if (raw === '') {
        priceDisplay.value = '';
        props.form.default_price = null;
        return;
    }

    const hasComma = raw.includes(',');
    const sanitized = raw.replace(/\./g, '').replace(/[^0-9,]/g, '');
    if (sanitized === '') {
        priceDisplay.value = '';
        props.form.default_price = null;
        return;
    }

    const [intRaw, ...rest] = sanitized.split(',');
    const intDigits = (intRaw.replace(/^0+(?=\d)/, '') || '0').slice(0, 16);
    const grouped = intDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    if (hasComma) {
        const decDigits = rest.join('').slice(0, 2);
        priceDisplay.value = `${grouped},${decDigits}`;
        props.form.default_price = decDigits === '' ? intDigits : `${intDigits}.${decDigits}`;
    } else {
        priceDisplay.value = grouped;
        props.form.default_price = intDigits;
    }
}

function fieldError(field) {
    return props.form.errors[field] ?? '';
}

function removeMaintenanceItem(index) {
    props.form.maintenance_items.splice(index, 1);
    props.form.clearErrors(...Object.keys(props.form.errors).filter(field => field.startsWith('maintenance_items')));
}
</script>

<template>
    <div class="svc-form-sections">
        <div class="form-section">
            <h3>General Information</h3>
            <div class="form-grid">
                <div v-if="mode === 'edit' && selectedCatalog" class="form-group full-width">
                    <label>Service Code</label>
                    <div class="svc-readonly-code">
                        <code>{{ selectedCatalog.code }}</code>
                        <small>Dibuat otomatis oleh sistem dan bersifat permanen.</small>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label for="svc-name">Service Name <span>*</span></label>
                    <input
                        id="svc-name"
                        v-model="form.name"
                        type="text"
                        maxlength="150"
                        :class="{ invalid: fieldError('name') }"
                        placeholder="Contoh: VPS Hosting atau Database Backup"
                    />
                    <p v-if="fieldError('name')" class="svc-error">{{ fieldError('name') }}</p>
                </div>

                <div class="form-group">
                    <label for="svc-category">Category <span>*</span></label>
                    <select id="svc-category" v-model="form.service_category_id" :class="{ invalid: fieldError('service_category_id') }">
                        <option value="" disabled>Pilih kategori layanan</option>
                        <option v-for="category in selectableCategories" :key="category.id" :value="category.id">
                            {{ category.name }}{{ category.labelSuffix ?? '' }}
                        </option>
                    </select>
                    <p v-if="fieldError('service_category_id')" class="svc-error">{{ fieldError('service_category_id') }}</p>
                </div>

                <div class="form-group">
                    <label for="svc-status">Status <span>*</span></label>
                    <select id="svc-status" v-model="form.status" :class="{ invalid: fieldError('status') }">
                        <option v-for="option in options.statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <p v-if="fieldError('status')" class="svc-error">{{ fieldError('status') }}</p>
                </div>

                <div class="form-group full-width">
                    <label for="svc-description">Description</label>
                    <textarea
                        id="svc-description"
                        v-model="form.description"
                        rows="2"
                        maxlength="2000"
                        :class="{ invalid: fieldError('description') }"
                        placeholder="Deskripsi layanan dan cakupan yang ditawarkan"
                    ></textarea>
                    <p v-if="fieldError('description')" class="svc-error">{{ fieldError('description') }}</p>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Detail Maintenance</h3>
            <p class="field-hint maintenance-hint">Tambahkan cakupan maintenance satu per satu. Kosongkan daftar jika layanan tidak memerlukan rincian maintenance.</p>
            <div class="maintenance-items">
                <div v-for="(item, index) in form.maintenance_items" :key="index" class="maintenance-item">
                    <div class="form-group">
                        <label :for="`svc-maintenance-${index}`">Cakupan {{ index + 1 }}</label>
                        <textarea
                            :id="`svc-maintenance-${index}`"
                            v-model="form.maintenance_items[index]"
                            rows="3"
                            maxlength="2000"
                            :class="{ invalid: fieldError(`maintenance_items.${index}`) }"
                            placeholder="Contoh: Monitoring performa server dan backup data berkala"
                        ></textarea>
                        <p v-if="fieldError(`maintenance_items.${index}`)" class="svc-error">{{ fieldError(`maintenance_items.${index}`) }}</p>
                    </div>
                    <button type="button" class="maintenance-remove" :aria-label="`Hapus cakupan ${index + 1}`" @click="removeMaintenanceItem(index)">Hapus</button>
                </div>
            </div>
            <button type="button" class="maintenance-add" :disabled="form.maintenance_items.length >= 50" @click="form.maintenance_items.push('')">+ Tambah Cakupan</button>
            <p v-if="fieldError('maintenance_items')" class="svc-error">{{ fieldError('maintenance_items') }}</p>
        </div>

        <div class="form-section">
            <h3>Billing Configuration</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label for="svc-billing-type">Billing Type <span>*</span></label>
                    <select id="svc-billing-type" v-model="form.billing_type" :class="{ invalid: fieldError('billing_type') }">
                        <option v-for="option in options.billing_types" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <p v-if="fieldError('billing_type')" class="svc-error">{{ fieldError('billing_type') }}</p>
                </div>

                <div v-if="form.billing_type === 'recurring'" class="form-group">
                    <label for="svc-billing-cycle">Billing Cycle <span>*</span></label>
                    <select id="svc-billing-cycle" v-model="form.billing_cycle" :class="{ invalid: fieldError('billing_cycle') }">
                        <option v-for="option in options.billing_cycles" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <p v-if="fieldError('billing_cycle')" class="svc-error">{{ fieldError('billing_cycle') }}</p>
                </div>

                <div class="form-group">
                    <label for="svc-billing-unit">Billing Unit <span>*</span></label>
                    <input
                        id="svc-billing-unit"
                        v-model="form.billing_unit"
                        type="text"
                        list="billing-unit-suggestions"
                        maxlength="50"
                        :class="{ invalid: fieldError('billing_unit') }"
                        placeholder="Pilih atau ketik satuan (contoh: Instance)"
                    />
                    <datalist id="billing-unit-suggestions">
                        <option v-for="unit in options.billing_units" :key="unit" :value="unit" />
                    </datalist>
                    <p v-if="fieldError('billing_unit')" class="svc-error">{{ fieldError('billing_unit') }}</p>
                </div>

                <div class="form-group">
                    <label for="svc-currency">Currency <span>*</span></label>
                    <select id="svc-currency" v-model="form.currency" :class="{ invalid: fieldError('currency') }">
                        <option v-for="currency in options.currencies" :key="currency" :value="currency">{{ currency }}</option>
                    </select>
                    <p v-if="fieldError('currency')" class="svc-error">{{ fieldError('currency') }}</p>
                </div>

                <div class="form-group full-width">
                    <label for="svc-default-price">Default Price</label>
                    <input
                        id="svc-default-price"
                        :value="priceDisplay"
                        type="text"
                        inputmode="decimal"
                        :class="{ invalid: fieldError('default_price') }"
                        placeholder="Kosongkan untuk Custom Pricing, atau 0 untuk Free"
                        @input="onPriceInput"
                    />
                    <small class="field-hint">
                        Format ribuan otomatis (contoh: 500.000 atau 500.000,50). Nilai kosong = Custom Pricing; nilai 0 = Free.
                    </small>
                    <p v-if="fieldError('default_price')" class="svc-error">{{ fieldError('default_price') }}</p>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Additional Information</h3>
            <div class="form-grid">
                <div class="form-group full-width">
                    <label for="svc-notes">Notes</label>
                    <textarea
                        id="svc-notes"
                        v-model="form.notes"
                        rows="2"
                        maxlength="2000"
                        :class="{ invalid: fieldError('notes') }"
                        placeholder="Catatan internal atau ketentuan standar layanan"
                    ></textarea>
                    <p v-if="fieldError('notes')" class="svc-error">{{ fieldError('notes') }}</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.svc-form-sections { display: flex; flex-direction: column; gap: 22px; }
.form-section h3 {
    margin: 0 0 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid #ececf7;
    color: #4638d5;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.svc-readonly-code {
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
.svc-readonly-code code { font-weight: 700; color: #3a329b; }
.svc-readonly-code small { color: #767ba8; font-size: 12px; }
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
.field-hint { margin-top: 5px; color: #767ba8; font-size: 12px; }
.maintenance-hint { margin: 0 0 14px; }
.maintenance-items { display: flex; flex-direction: column; gap: 14px; }
.maintenance-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: start; gap: 10px; }
.maintenance-add, .maintenance-remove { border: 1px solid currentColor; border-radius: 8px; padding: 8px 12px; background: transparent; font-size: 13px; font-weight: 700; cursor: pointer; }
.maintenance-add { margin-top: 12px; color: #4638d5; }
.maintenance-remove { margin-top: 23px; color: #cf2449; }
.maintenance-add:disabled { opacity: .5; cursor: not-allowed; }
.svc-error { min-height: 18px; margin: 5px 0 0; font-size: 12px; color: #ed315b; }
@media (max-width: 767px) { .form-grid { grid-template-columns: 1fr; } }
</style>

<style>
[data-theme="dark"] .svc-form-sections .form-section h3 { border-color: #393e50; color: #a5b4fc; }
[data-theme="dark"] .svc-form-sections .form-group label { color: #f4f4f5; }
[data-theme="dark"] .svc-form-sections .form-group input,
[data-theme="dark"] .svc-form-sections .form-group select,
[data-theme="dark"] .svc-form-sections .form-group textarea { background-color: #20242c; color: #f4f4f5; border-color: #3b4259; }
[data-theme="dark"] .svc-form-sections .field-hint,
[data-theme="dark"] .svc-form-sections .svc-readonly-code small { color: #9aa1b9; }
[data-theme="dark"] .svc-form-sections .svc-readonly-code { background: #242834; border-color: #3b4259; }
[data-theme="dark"] .svc-form-sections .svc-readonly-code code { color: #c4bfff; }
[data-theme="dark"] .svc-form-sections .maintenance-add { color: #a5b4fc; }
[data-theme="dark"] .svc-form-sections .maintenance-remove { color: #fda4af; }
</style>
