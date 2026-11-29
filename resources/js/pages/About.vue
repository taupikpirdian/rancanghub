<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });
const page = usePage();
</script>

<template>
    <Head title="Tentang" />
    <div class="dashboard-grid">
        <div class="main-column">
            <section class="panel">
                <div class="section-header">
                    <div>
                        <h2>Tentang {{ page.props.appName }}</h2>
                        <small>Laravel + Inertia.js + Vue 3 + Template Farol</small>
                    </div>
                </div>
                <p class="mb-0">
                    Halaman ini dirender menggunakan Inertia.js dan Vue 3 di dalam layout template dashboard yang sama
                    dengan proyek Garuda.
                </p>
            </section>
        </div>
    </div>
</template>
