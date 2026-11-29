<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
    sidebarToggled: { type: Boolean, required: true },
});

const emit = defineEmits(['toggle', 'search', 'darkmode']);
const page = usePage();
const headerSticky = ref(false);
const search = ref('');
const notificationsOpen = ref(false);
const profileOpen = ref(false);
const isDark = ref(false);
const currentDateTime = ref('');
let timer = null;

function updateDateTime() {
    const now = new Date();
    const dateFormatted = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(now);
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const seconds = String(now.getSeconds()).padStart(2, '0');
    currentDateTime.value = `${dateFormatted}, ${hours}:${minutes}:${seconds}`;
}

function updateHeaderPosition() {
    headerSticky.value = window.scrollY >= 150;
}

function applyTheme(dark) {
    isDark.value = dark;
    const mode = dark ? 'dark' : 'light';
    document.body.setAttribute('data-theme', mode);
    document.body.setAttribute('sidebar-dark-light-data-theme', dark ? 'sidebar-dark' : 'sidebar-light');
    document.body.setAttribute('header-dark-light-data-theme', dark ? 'header-dark' : 'header-light');
    document.body.setAttribute('footer-dark-light-data-theme', dark ? 'footer-dark' : 'footer-light');
    document.documentElement.setAttribute('data-theme', mode);
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem('farol_theme', mode);
    emit('darkmode', dark);
}

function toggleDark() {
    applyTheme(!isDark.value);
}

onMounted(() => {
    window.addEventListener('scroll', updateHeaderPosition, { passive: true });
    updateHeaderPosition();
    updateDateTime();
    timer = setInterval(updateDateTime, 1000);
    const saved = localStorage.getItem('farol_theme');
    if (saved === 'dark') {
        applyTheme(true);
    } else if (saved === 'light') {
        applyTheme(false);
    } else {
        applyTheme(document.body.getAttribute('data-theme') === 'dark');
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', updateHeaderPosition);
    if (timer) {
        clearInterval(timer);
    }
});
</script>

<template>
    <header id="header-area" class="dashboard-header" :class="{ sticky: headerSticky }">
        <div class="header-left">
            <button
                type="button"
                class="menu-toggle-button"
                aria-label="Toggle sidebar"
                :aria-expanded="sidebarToggled"
                @click="emit('toggle')"
            >
                <i class="ri-menu-line"></i>
            </button>
            <form @submit.prevent="emit('search', search)">
                <input v-model="search" aria-label="Cari menu" placeholder="Cari menu..." />
                <button type="submit" aria-label="Cari">
                    <i class="ri-search-line"></i>
                </button>
            </form>
        </div>
        <div class="header-right">
            <div class="menu-popover">
                <button
                    type="button"
                    class="notification-button"
                    aria-label="Notifikasi"
                    :aria-expanded="notificationsOpen"
                    @click="notificationsOpen = !notificationsOpen; profileOpen = false"
                >
                    <i class="ri-notification-3-line"></i>
                    <span class="notification-dot"></span>
                </button>
                <div v-if="notificationsOpen" class="popup">
                    <strong>Notifikasi</strong>
                    <p>Belum ada notifikasi terbaru.</p>
                </div>
            </div>
            <button
                type="button"
                class="darkmode-button"
                :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
                :aria-pressed="isDark"
                @click="toggleDark"
            >
                <i :class="isDark ? 'ri-sun-line' : 'ri-moon-line'"></i>
            </button>
            <span class="header-date">
                <i class="ri-calendar-line"></i>
                {{ currentDateTime }}
            </span>
            <div class="menu-popover">
                <button
                    type="button"
                    class="profile-button"
                    :aria-expanded="profileOpen"
                    @click="profileOpen = !profileOpen; notificationsOpen = false"
                >
                    <img src="/assets/images/admin.jpg" alt="" />
                    <span>
                        <small>Akun Saya</small>
                        <strong>{{ page.props.auth?.user?.name || 'Pengguna' }}</strong>
                    </span>
                    <i class="ri-arrow-down-s-line"></i>
                </button>
                <div v-if="profileOpen" class="popup profile-popup">
                    <Link :href="page.props.navigation.home" @click="profileOpen = false">Dashboard</Link>
                    <Link v-if="page.props.auth?.canManageUsers" :href="page.props.navigation.users" @click="profileOpen = false">Users</Link>
                    <Link v-if="page.props.auth?.user" :href="page.props.navigation.logout" method="post" as="button" @click="profileOpen = false">Log Out</Link>
                    <Link v-else :href="page.props.navigation.login" @click="profileOpen = false">Masuk</Link>
                </div>
            </div>
        </div>
    </header>
</template>

<style scoped>
.dashboard-header {
    min-height: 70px;
    background: #fff;
    border-radius: 0 0 10px 10px;
    padding: 10px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 18px;
    z-index: 10;
}
.dashboard-header.sticky {
    position: sticky;
    top: 0;
    box-shadow: 0 6px 22px #24345920;
}
.header-left, .header-right {
    display: flex;
    align-items: center;
    gap: 22px;
}
.menu-toggle-button {
    font-size: 24px;
    color: #253047;
}
.header-left form {
    background: #f3f4fb;
    border-radius: 30px;
    display: flex;
    align-items: center;
    min-width: 225px;
}
.header-left input {
    background: none;
    border: 0;
    outline: 0;
    padding: 9px 15px;
    min-width: 0;
    flex: 1;
    font-size: 13px;
    color: #253047;
}
.header-left input::placeholder {
    color: #818093;
}
.header-left form button {
    padding: 8px 12px;
    color: #7080e7;
    font-size: 18px;
}
.notification-button, .darkmode-button {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #f4f5fa;
    color: #7280e5;
    font-size: 20px;
    position: relative;
    display: grid;
    place-items: center;
    border: none;
    cursor: pointer;
    transition: background-color .3s ease, color .3s ease;
}
.notification-button:hover, .darkmode-button:hover {
    background: #e9ebf8;
    color: #5869dd;
}
.notification-dot {
    position: absolute;
    right: 9px;
    top: 8px;
    width: 6px;
    height: 6px;
    background: #ee5b95;
    border-radius: 50%;
}
.header-date {
    background: transparent;
    border: 1px solid #e4e6f1;
    padding: 8px 11px;
    border-radius: 6px;
    color: #7078bd;
    white-space: nowrap;
    font-size: 12px;
}
.header-date i {
    margin-right: 7px;
    font-size: 16px;
    color: #7280e5;
}
.menu-popover {
    position: relative;
}
.popup {
    position: absolute;
    right: 0;
    top: calc(100% + 10px);
    background: #fff;
    border: 1px solid #e9ebf2;
    box-shadow: 0 8px 30px #29396925;
    border-radius: 8px;
    min-width: 210px;
    padding: 14px;
    z-index: 20;
}
.popup strong {
    color: #253047;
}
.popup p {
    font-size: 13px;
    color: #8586a3;
    margin: 10px 0 0;
}
.profile-button {
    display: flex;
    align-items: center;
    gap: 9px;
    text-align: left;
    white-space: nowrap;
}
.profile-button img {
    width: 38px;
    height: 38px;
    object-fit: cover;
    border-radius: 50%;
}
.profile-button span small {
    display: block;
    font-size: 11px;
    color: #828690;
}
.profile-button span strong {
    display: block;
    font-size: 13px;
    color: #2c2453;
}
.profile-popup button, .profile-popup a {
    display: block;
    padding: 7px 0;
    width: 100%;
    text-align: left;
    color: #444463;
    font-size: 13px;
}
.profile-popup button:hover, .profile-popup a:hover {
    color: #6677e8;
}
.profile-popup a,
.profile-popup a:hover,
.profile-popup a:focus-visible {
    text-decoration: none !important;
}
@media (max-width: 700px) {
    .dashboard-header {
        padding: 9px 12px;
    }
    .header-left, .header-right {
        gap: 9px;
    }
    .header-left form {
        min-width: 0;
        width: 160px;
    }
    .header-date, .profile-button span {
        display: none;
    }
}
@media (max-width: 430px) {
    .header-left form {
        width: 125px;
    }
    .header-left input {
        padding: 8px;
        width: 80px;
    }
    .header-left form button {
        padding: 6px;
    }
    .profile-button img {
        width: 32px;
        height: 32px;
    }
}
</style>
