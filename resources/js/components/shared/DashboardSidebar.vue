<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
    sidebarToggled: { type: Boolean, required: true },
});

const emit = defineEmits(['close']);
const page = usePage();
const sidebar = ref(null);

const appName = computed(() => page.props.appName || 'RancangHub');
function groupForComponent(component) {
    if (['Users/Index', 'Roles/Index', 'Permissions/Index'].includes(component)) {
        return 'User Management';
    }
    return '';
}

const opened = ref(groupForComponent(page.component));

onMounted(() => {
    nextTick(() => {
        window.feather?.replace();
    });
});

watch(() => [page.component, page.url], ([component]) => {
    const group = groupForComponent(component);
    if (group) {
        opened.value = group;
    }
    nextTick(() => {
        window.feather?.replace();
    });
});

const menuGroups = computed(() => {
    const groups = [];

    if (page.props.auth?.canManageUserManagement) {
        groups.push({
            label: 'User Management',
            icon: 'users',
            items: [
                { label: 'Users', href: page.props.navigation.users, component: 'Users/Index', visible: page.props.auth?.canManageUsers },
                { label: 'Role', href: page.props.navigation.roles, component: 'Roles/Index', visible: page.props.auth?.canManageRoles },
                { label: 'Permission', href: page.props.navigation.permissions, component: 'Permissions/Index', visible: page.props.auth?.canManagePermissions },
            ].filter(item => item.visible),
        });
    }

    return groups;
});

const canManageMasterData = computed(() => menuGroups.value.length > 0 || Boolean(page.props.auth?.canViewClients));

function searchMenu(query) {
    const term = query.toLowerCase();
    if ('dashboard'.includes(term)) {
        sidebar.value?.querySelector('[data-menu="Dashboard"]')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return true;
    }
    if (page.props.auth?.canViewClients && 'client'.includes(term)) {
        sidebar.value?.querySelector('[data-menu="Client"]')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return true;
    }
    if (page.props.auth?.canViewServiceCatalogs && ('service catalog'.includes(term) || 'service management'.includes(term))) {
        sidebar.value?.querySelector('[data-menu="Service Catalog"]')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return true;
    }
    if ('source'.includes(term)) {
        sidebar.value?.querySelector('[data-menu="Source"]')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return true;
    }
    if ('server'.includes(term)) {
        sidebar.value?.querySelector('[data-menu="Server"]')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return true;
    }
    const group = menuGroups.value.find(
        g => g.label.toLowerCase().includes(term)
            || g.items.some(item => item.label.toLowerCase().includes(term)),
    );
    if (!group) {
        return false;
    }
    opened.value = group.label;
    sidebar.value?.querySelector(`[data-menu="${group.label}"]`)?.scrollIntoView({ block: 'center', behavior: 'smooth' });
    return true;
}

defineExpose({ searchMenu });
</script>

<template>
    <aside ref="sidebar" class="sidebar-area dashboard-sidebar">
        <div class="logo">
            <Link :href="page.props.navigation.home" class="brand">
                <img src="/assets/images/logo-icon.png" :alt="appName" />
                <span>
                    {{ appName }}
                    <small>Workspace Application</small>
                </span>
            </Link>
            <button type="button" class="close-sidebar" aria-label="Tutup menu" @click="emit('close')">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <nav class="dashboard-menu" aria-label="Menu utama">
            <div data-menu="Dashboard">
                <Link
                    :href="page.props.navigation.home"
                    class="menu-entry"
                    :class="{ selected: page.component === 'Dashboard/Index' }"
                >
                    <i data-feather="grid" class="sidebar-icon"></i>
                    <span>Dashboard</span>
                </Link>
            </div>
            <div v-if="canManageMasterData" class="menu-title" aria-hidden="true"><span>MASTER DATA</span></div>
            <div v-for="group in menuGroups" :key="group.label" :data-menu="group.label">
                <button
                    type="button"
                    class="menu-entry has-children"
                    :aria-expanded="opened === group.label"
                    @click="opened = opened === group.label ? '' : group.label"
                >
                    <i :data-feather="group.icon" class="sidebar-icon"></i>
                    <span>{{ group.label }}</span>
                </button>
                <Transition name="sidebar-submenu">
                    <div v-if="opened === group.label" class="submenu">
                        <div class="submenu-content">
                            <div class="submenu-items">
                                <Link
                                    v-for="item in group.items"
                                    :key="item.label"
                                    :href="item.href"
                                    :class="{ selected: page.component === item.component }"
                                >{{ item.label }}</Link>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
            <div v-if="page.props.auth?.canViewClients" data-menu="Client">
                <Link
                    :href="page.props.navigation.clients"
                    class="menu-entry"
                    :class="{ selected: page.component === 'Clients/Index' }"
                >
                    <i data-feather="briefcase" class="sidebar-icon"></i>
                    <span>Client</span>
                </Link>
            </div>
            <div class="menu-title" aria-hidden="true"><span>INFRA</span></div>
            <div data-menu="Source">
                <Link
                    :href="page.props.navigation.infraSources"
                    class="menu-entry"
                    :class="{ selected: page.component === 'Infra/Sources/Index' }"
                >
                    <i data-feather="database" class="sidebar-icon"></i>
                    <span>Source</span>
                </Link>
            </div>
            <div data-menu="Server">
                <Link
                    :href="page.props.navigation.infraServers"
                    class="menu-entry"
                    :class="{ selected: page.component === 'Infra/Servers/Index' }"
                >
                    <i data-feather="server" class="sidebar-icon"></i>
                    <span>Server</span>
                </Link>
            </div>
            <div v-if="page.props.auth?.canViewServiceCatalogs" class="menu-title" aria-hidden="true"><span>SERVICE MANAGEMENT</span></div>
            <div v-if="page.props.auth?.canViewServiceCatalogs" data-menu="Service Catalog">
                <Link
                    :href="page.props.navigation.serviceCatalogs"
                    class="menu-entry"
                    :class="{ selected: page.component === 'Services/Catalogs/Index' }"
                >
                    <i data-feather="layers" class="sidebar-icon"></i>
                    <span>Service Catalog</span>
                </Link>
            </div>
        </nav>
        <div class="sidebar-user">
            <img src="/assets/images/admin.jpg" alt="" />
            <div>
                <strong>{{ page.props.auth?.user?.name || 'Tamu' }}</strong>
                <Link v-if="page.props.auth?.user" :href="page.props.navigation.logout" method="post" as="button" type="button">Log Out</Link>
                <Link v-else :href="page.props.navigation.login" as="button" type="button">Masuk</Link>
            </div>
        </div>
    </aside>
</template>

<style scoped>
.dashboard-sidebar {
    position: fixed;
    inset: 0 auto 0 0;
    width: 300px;
    height: 100vh;
    z-index: 1030;
    display: flex;
    flex-direction: column;
    padding-bottom: 0;
    background: #fff;
    transition: width .5s ease, transform .5s ease, box-shadow .5s ease;
}
.dashboard-sidebar .logo {
    flex: none;
    padding: 20px 30px;
    min-height: 80px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    overflow: hidden;
    white-space: nowrap;
    transition: padding .5s ease;
}
.brand {
    display: flex;
    align-items: center;
    gap: 15px;
    text-decoration: none;
    color: #260944;
    font-family: Raleway, sans-serif;
    font-size: 24px;
    font-weight: 700;
    line-height: 1.15;
    min-width: 0;
}
.brand img {
    width: 36px;
    height: 36px;
    flex: none;
    object-fit: contain;
    border-radius: 6px;
}
.brand span, .menu-entry span, .sidebar-user div {
    transition: opacity .3s ease .1s;
}
.brand span {
    min-width: 0;
    overflow: hidden;
}
.brand small {
    display: block;
    margin-top: 4px;
    color: #5b5b98;
    font-family: "Open Sans", sans-serif;
    font-size: 10px;
    font-weight: 400;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 170px;
}
.close-sidebar {
    display: none;
    padding: 0;
    color: #818093;
    font-size: 23px;
}
.dashboard-menu {
    flex: 1;
    min-height: 0;
    overflow-x: hidden;
    overflow-y: auto;
    padding: 25px 30px 20px;
    scrollbar-width: thin;
    transition: padding .5s ease;
}
.dashboard-menu > div, .dashboard-menu > a {
    margin-bottom: 6px;
}
.menu-title {
    position: relative;
    margin: 0 0 6px;
    padding: 19px 0;
    color: #a9a9c8;
    font-size: 14px;
    font-weight: 400;
    max-height: 70px;
    overflow: hidden;
    transition: max-height .5s ease, padding .5s ease, margin .5s ease, opacity .3s ease;
}
.menu-title::before {
    content: "";
    display: inline-block;
    width: 17px;
    height: 1px;
    margin-right: 13px;
    vertical-align: middle;
    background: #8f9dbd;
}
.menu-entry {
    position: relative;
    width: 100%;
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px 25px;
    border-radius: 5px;
    color: #260944;
    font-size: 15px;
    font-weight: 600;
    text-align: left;
    text-decoration: none;
    white-space: nowrap;
    transition: color .5s ease, background-color .5s ease, padding .5s ease;
}
.menu-entry:hover, .menu-entry.selected {
    background: #f5f5f9;
    color: #757fef;
}
.menu-entry:hover::after, .menu-entry.selected::after {
    border-color: #757fef;
}
.menu-entry :deep(.sidebar-icon) {
    flex: none;
    width: 24px;
    height: 24px;
    margin-right: 0;
    stroke: #818093;
    transition: stroke .5s ease;
}
.menu-entry:hover :deep(.sidebar-icon), .menu-entry.selected :deep(.sidebar-icon) {
    stroke: #757fef;
}
.menu-entry.has-children::after {
    content: "";
    position: absolute;
    top: 50%;
    right: 25px;
    width: 8px;
    height: 8px;
    border: 2px solid #818093;
    border-bottom: 0;
    border-left: 0;
    margin-left: auto;
    transform: translateY(-50%) rotate(45deg);
    transition: transform .3s ease, opacity .5s ease;
}
.menu-entry[aria-expanded="true"]::after {
    transform: translateY(-50%) rotate(135deg);
}
.submenu {
    display: grid;
    grid-template-rows: 1fr;
    opacity: 1;
    transition: grid-template-rows .3s ease-in-out, opacity .3s ease-in-out;
}
.submenu-content {
    min-height: 0;
    overflow: hidden;
}
.submenu-items {
    padding-top: 15px;
}
.submenu button, .submenu a {
    position: relative;
    display: block;
    width: 100%;
    padding: 11px 25px 11px 60px;
    border-radius: 5px;
    color: #260944;
    font-size: 15px;
    font-weight: 600;
    text-align: left;
    text-decoration: none;
    transition: color .5s ease, background-color .5s ease;
}
.submenu button::before, .submenu a::before {
    content: "";
    position: absolute;
    top: 50%;
    left: 36px;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #818093;
    transform: translateY(-50%);
}
.submenu button:hover, .submenu a:hover:not(.selected) {
    background: #f1f2ff;
    color: #5147c4;
}
.submenu a.selected {
    background: #757fef;
    color: #fff;
}
.submenu button:hover::before, .submenu a:hover:not(.selected)::before {
    background: #757fef;
}
.submenu a.selected::before {
    background: #fff;
}
:global([data-theme="dark"]) .submenu a {
    color: #828690;
}
:global([data-theme="dark"]) .submenu a:hover:not(.selected) {
    background: #34374b;
    color: #c5bfff;
}
:global([data-theme="dark"]) .submenu a.selected {
    background: #757fef;
    color: #fff;
}
.sidebar-submenu-enter-active, .sidebar-submenu-leave-active {
    transition: grid-template-rows .3s ease-in-out, opacity .3s ease-in-out;
}
.sidebar-submenu-enter-from, .sidebar-submenu-leave-to {
    grid-template-rows: 0fr;
    opacity: 0;
}
.sidebar-submenu-enter-to, .sidebar-submenu-leave-from {
    grid-template-rows: 1fr;
    opacity: 1;
}
.sidebar-user {
    flex: none;
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 76px;
    border-top: 1px solid #eef0f6;
    padding: 15px 30px;
    background: #fff;
    overflow: hidden;
    white-space: nowrap;
    transition: padding .5s ease;
}
.sidebar-user img {
    width: 54px;
    height: 54px;
    flex: none;
    border-radius: 50%;
    object-fit: cover;
}
.sidebar-user strong {
    display: block;
    margin-bottom: 4px;
    color: #260944;
    font-family: Raleway, sans-serif;
    font-size: 16px;
    font-weight: 600;
}
.sidebar-user button {
    padding: 0;
    color: #5b5b98;
    font-size: 14px;
}
.sidebar-user button:hover {
    color: #757fef;
}
@media (min-width: 1200px) {
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar {
        width: 80px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover {
        width: 300px;
        box-shadow: 0 7px 29px #64646f33;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .logo {
        padding-left: 17px;
        padding-right: 17px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .logo {
        padding-left: 30px;
        padding-right: 30px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .dashboard-menu {
        padding: 17px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .dashboard-menu {
        padding: 25px 30px 20px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .menu-entry {
        padding: 12px 11px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .menu-entry {
        padding: 12px 25px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .brand span,
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .menu-entry span,
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .sidebar-user div {
        opacity: 0;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .brand span,
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .menu-entry span,
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .sidebar-user div {
        opacity: 1;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .submenu {
        grid-template-rows: 0fr;
        opacity: 0;
        pointer-events: none;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .menu-title {
        max-height: 0;
        margin: 0;
        padding: 0;
        opacity: 0;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .menu-title {
        max-height: 70px;
        margin-bottom: 6px;
        padding: 19px 0;
        opacity: 1;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .menu-entry.has-children::after {
        opacity: 0;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .menu-entry.has-children::after {
        opacity: 1;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .submenu {
        grid-template-rows: 1fr;
        opacity: 1;
        pointer-events: auto;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar .sidebar-user {
        padding-left: 20px;
        padding-right: 20px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .sidebar-user {
        padding-left: 30px;
        padding-right: 30px;
    }
}
@media (min-width: 1200px) and (max-width: 1799px) {
    .dashboard-sidebar {
        width: 250px;
    }
    .dashboard-sidebar .logo {
        padding: 20px 15px;
    }
    .dashboard-menu {
        padding: 0 15px 20px;
    }
    .menu-title {
        font-size: 12px;
    }
    .menu-entry {
        padding: 10px 15px;
    }
    .menu-entry :deep(.sidebar-icon) {
        width: 20px;
        height: 20px;
    }
    .menu-entry.has-children::after {
        right: 15px;
    }
    .submenu button, .submenu a {
        padding-left: 50px;
        font-size: 14px;
    }
    .submenu button::before, .submenu a::before {
        left: 25px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover {
        width: 250px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .logo {
        padding: 20px 15px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .dashboard-menu {
        padding: 0 15px 20px;
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar:hover .menu-entry {
        padding: 10px 15px;
    }
}
@media (min-width: 1200px) and (max-width: 1399px) {
    .menu-entry {
        font-size: 14px;
    }
}
@media (max-width: 1199px) {
    .dashboard-sidebar {
        width: 300px !important;
        transform: translateX(-100%);
    }
    .dashboard-shell[sidebar-data-theme="sidebar-hide"] .dashboard-sidebar {
        z-index: 1030;
        transform: translateX(0);
    }
    .close-sidebar {
        display: block;
    }
}
@media (max-width: 767px) {
    .dashboard-sidebar {
        width: 320px !important;
    }
}
</style>
