<script setup>
import { onMounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { loadDashboardScript } from '../lib/dashboardAssets';
import DashboardNavbar from '../components/shared/DashboardNavbar.vue';
import DashboardSidebar from '../components/shared/DashboardSidebar.vue';
import DashboardFooter from '../components/shared/DashboardFooter.vue';
import '../../../resources/css/dashboard.css';
import '../../../resources/css/data-tables.css';

const sidebarToggled = ref(false);
const page = usePage();
const sidebar = ref(null);
const notice = ref('');

function searchMenu(query) {
    const term = query.trim();
    if (!term) {
        return;
    }
    if (!sidebar.value?.searchMenu(term)) {
        notice.value = 'Menu tidak ditemukan.';
        return;
    }
    if (window.innerWidth < 1200) {
        sidebarToggled.value = true;
    }
}

onMounted(async () => {
    const savedTheme = localStorage.getItem('farol_theme');
    if (savedTheme === 'dark') {
        document.body.setAttribute('data-theme', 'dark');
    }
    try {
        await Promise.all([
            loadDashboardScript('/assets/js/bootstrap.bundle.min.js'),
            loadDashboardScript('/assets/js/feather.min.js'),
        ]);
        window.feather?.replace();
    } catch {
        notice.value = 'Komponen navigasi gagal dimuat. Silakan refresh halaman.';
    }
});
</script>

<template>
    <Head :title="page.props.appName">
        <link rel="stylesheet" href="/assets/css/remixicon.css" />
        <link rel="stylesheet" href="/assets/css/flaticon.css" />
        <link rel="stylesheet" href="/assets/css/sidebar-menu.css" />
        <link rel="stylesheet" href="/assets/css/apexcharts.css" />
        <link rel="stylesheet" href="/assets/css/style.css" />
    </Head>
    <div class="dashboard-shell" :sidebar-data-theme="sidebarToggled ? 'sidebar-hide' : 'sidebar-show'">
        <DashboardSidebar ref="sidebar" :sidebar-toggled="sidebarToggled" @close="sidebarToggled = false" />
        <button
            v-if="sidebarToggled"
            type="button"
            class="sidebar-backdrop"
            aria-label="Tutup menu"
            @click="sidebarToggled = false"
        ></button>
        <div class="container-fluid">
            <div class="main-content d-flex flex-column">
                <DashboardNavbar
                    :sidebar-toggled="sidebarToggled"
                    @toggle="sidebarToggled = !sidebarToggled"
                    @search="searchMenu"
                />
                <div v-if="notice" class="alert alert-info d-flex justify-content-between align-items-center" role="status">
                    <span>{{ notice }}</span>
                    <button type="button" class="btn-close" aria-label="Tutup" @click="notice = ''"></button>
                </div>
                <main>
                    <slot />
                </main>
                <div class="flex-grow-1"></div>
                <DashboardFooter />
            </div>
        </div>
    </div>
</template>

<style scoped>
.dashboard-shell {
    min-height: 100vh;
    background: #f2f6f9;
    color: #5b5b98;
}
.dashboard-shell .main-content {
    padding-left: 312px;
    padding-right: 12px;
    transition: padding-left .5s ease;
}
.dashboard-shell[sidebar-data-theme="sidebar-hide"] .main-content {
    padding-left: 92px;
}
.main-content > main {
    min-width: 0;
    width: 100%;
}
.sidebar-backdrop {
    display: none;
}
@media (min-width: 1200px) and (max-width: 1799px) {
    .dashboard-shell .main-content {
        padding-left: 262px;
    }
}
@media (max-width: 1199px) {
    .sidebar-backdrop {
        display: block;
        position: fixed;
        inset: 0;
        z-index: 1029;
        padding: 0;
        border: 0;
        background: #0005;
    }
    .dashboard-shell .main-content,
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .main-content {
        padding-left: 0;
    }
}
</style>
