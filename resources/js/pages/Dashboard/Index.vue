<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });
const page = usePage();

const stats = [
    {
        title: 'Template',
        icon: 'ri-layout-masonry-line',
        value: 'Farol',
        detail: 'Bootstrap & Custom Styles',
        change: 'Siap digunakan',
    },
    {
        title: 'Frontend',
        icon: 'ri-vuejs-line',
        value: 'Vue 3',
        detail: 'Composition API & Vite',
        change: 'Aktif',
    },
    {
        title: 'Routing SPA',
        icon: 'ri-route-line',
        value: 'Inertia',
        detail: 'Server-driven SPA',
        change: 'Terhubung',
    },
    {
        title: 'Tema',
        icon: 'ri-contrast-2-line',
        value: 'Light / Dark',
        detail: 'Toggle di header',
        change: 'Tersimpan otomatis',
    },
];
</script>

<template>
    <Head title="Dashboard" />
    <div class="dashboard-grid">
        <div class="main-column">
            <div class="summary-grid">
                <article v-for="item in stats" :key="item.title" class="panel summary-card">
                    <div class="summary-top">
                        <h2>{{ item.title }}</h2>
                        <i :class="item.icon" aria-hidden="true"></i>
                    </div>
                    <strong>{{ item.value }}</strong>
                    <div class="summary-bottom">
                        <span>{{ item.detail }}</span>
                        <span class="positive">{{ item.change }}</span>
                    </div>
                </article>
            </div>
            <section class="panel">
                <div class="section-header">
                    <div>
                        <h2>Selamat datang di {{ page.props.appName }}</h2>
                        <small>Template dashboard Farol dengan Vue 3 dan Inertia.js telah terpasang.</small>
                    </div>
                </div>
                <p class="mb-0">
                    Gunakan layout <code>DashboardLayout.vue</code> dan komponen di
                    <code>resources/js/components/shared/</code> untuk membangun halaman aplikasi Anda.
                </p>
            </section>
        </div>
    </div>
</template>
