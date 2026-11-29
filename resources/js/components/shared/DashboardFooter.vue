<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const appName = computed(() => page.props.appName || 'Laravel');
</script>

<template>
    <footer class="footer-area bg-white text-center rounded-top-10">
        <p class="fs-14">© {{ new Date().getFullYear() }} {{ appName }}. All rights reserved.</p>
    </footer>
</template>

<style scoped>
.footer-area {
    margin-top: 24px;
}
</style>
