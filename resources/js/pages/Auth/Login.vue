<script setup>
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthLayout from '../../layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const page = usePage();
const props = defineProps({
    loginUrl: { type: String, required: true },
});

const showPassword = ref(false);
const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(props.loginUrl, {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head :title="`Masuk - ${page.props.appName}`" />
    <main class="login-page">
        <section class="brand-panel" :aria-label="page.props.appName">
            <div>
                <div class="brand-lockup">
                    <img src="/assets/images/logo-icon.png" :alt="page.props.appName" />
                    <div>
                        <strong>{{ page.props.appName }}</strong>
                        <small>Workspace Application</small>
                    </div>
                </div>
                <h2>
                    Kelola Aplikasi
                    <br />
                    Lebih Cepat &amp;
                    <span>Terstruktur</span>
                </h2>
                <p>Platform terintegrasi dengan kontrol akses role, permission, dan manajemen pengguna yang aman.</p>
            </div>
            <div class="features">
                <div>
                    <i class="ri-shield-user-line" aria-hidden="true"></i>
                    <span>Manajemen User</span>
                </div>
                <div>
                    <i class="ri-user-settings-line" aria-hidden="true"></i>
                    <span>Role &amp; Akses</span>
                </div>
                <div>
                    <i class="ri-shield-keyhole-line" aria-hidden="true"></i>
                    <span>Permission Guard</span>
                </div>
                <div>
                    <i class="ri-layout-masonry-line" aria-hidden="true"></i>
                    <span>Dashboard Farol</span>
                </div>
            </div>
        </section>

        <section class="form-panel" aria-labelledby="login-title">
            <div class="login-card">
                <div class="brand-lockup card-brand">
                    <img src="/assets/images/logo-icon.png" :alt="page.props.appName" />
                    <div>
                        <strong>{{ page.props.appName }}</strong>
                        <small>Workspace Application</small>
                    </div>
                </div>
                <header>
                    <h1 id="login-title">Selamat Datang</h1>
                    <p>Masuk ke akun Anda untuk melanjutkan.</p>
                </header>

                <p v-if="page.props.errors?.account" class="account-notice" role="alert">
                    <i class="ri-lock-2-line" aria-hidden="true"></i>{{ page.props.errors.account }}
                </p>

                <form class="login-form" @submit.prevent="submit">
                    <div class="field">
                        <label for="email">
                            <i class="ri-mail-line" aria-hidden="true"></i>
                            Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            name="email"
                            :aria-invalid="Boolean(form.errors.email)"
                            :aria-describedby="form.errors.email ? 'email-error' : undefined"
                            placeholder="nama@domain.com"
                            autocomplete="username"
                            maxlength="255"
                            :class="{ invalid: form.errors.email }"
                            required
                        />
                        <p v-if="form.errors.email" id="email-error" class="field-error" role="alert">{{ form.errors.email }}</p>
                    </div>

                    <div class="field">
                        <label for="password">
                            <i class="ri-lock-line" aria-hidden="true"></i>
                            Password
                        </label>
                        <div class="password-wrap">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                name="password"
                                :aria-invalid="Boolean(form.errors.password)"
                                :aria-describedby="form.errors.password ? 'password-error' : undefined"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                :class="{ invalid: form.errors.password }"
                                required
                            />
                            <button
                                type="button"
                                class="password-toggle"
                                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                :aria-pressed="showPassword"
                                @click="showPassword = !showPassword"
                            >
                                <i :class="showPassword ? 'ri-eye-line' : 'ri-eye-off-line'" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p v-if="form.errors.password" id="password-error" class="field-error" role="alert">{{ form.errors.password }}</p>
                    </div>

                    <div class="form-options">
                        <label class="remember">
                            <input v-model="form.remember" type="checkbox" name="remember" aria-describedby="remember-hint" />
                            <span class="remember-copy">
                                <span class="remember-title">Ingat saya</span>
                                <span id="remember-hint" class="remember-hint">Tetap masuk di perangkat ini.</span>
                            </span>
                        </label>
                    </div>

                    <button type="submit" class="submit-button" :disabled="form.processing" :aria-busy="form.processing">
                        <i class="ri-login-box-line" aria-hidden="true"></i>
                        {{ form.processing ? 'Memproses...' : 'Masuk' }}
                    </button>
                </form>
            </div>
        </section>
    </main>
</template>

<style scoped>
.login-page {
    min-height: 100svh;
    display: grid;
    grid-template-columns: 52% 48%;
    background: radial-gradient(ellipse at 95% 85%, #d6e0ff, transparent 55%), linear-gradient(120deg, #e3e7ff, #f5f6ff);
    color: #11113c;
    font-family: 'Instrument Sans', sans-serif;
}
.brand-panel {
    position: relative;
    min-height: 100svh;
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 56px 5vw 64px 6vw;
    background: linear-gradient(145deg, #272275 0%, #4b3fd6 58%, #757fef 100%);
    border-radius: 0 42px 42px 0;
}
.brand-lockup {
    display: flex;
    align-items: center;
    gap: 14px;
}
.brand-lockup img {
    width: 48px;
    height: 48px;
    object-fit: contain;
    border-radius: 10px;
}
.brand-lockup strong {
    display: block;
    font-size: 24px;
    font-weight: 800;
    line-height: 1.1;
}
.brand-lockup small {
    display: block;
    font-size: 12px;
    opacity: .85;
    margin-top: 3px;
}
.brand-panel h2 {
    font-size: clamp(28px, 3vw, 44px);
    font-weight: 800;
    line-height: 1.15;
    margin: 44px 0 14px;
}
.brand-panel h2 span {
    color: #ffda58;
}
.brand-panel > div > p {
    font-size: 16px;
    line-height: 1.5;
    opacity: .92;
    max-width: 480px;
}
.features {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}
.features > div {
    border: 1px solid rgb(255 255 255 / 24%);
    background: rgb(255 255 255 / 12%);
    border-radius: 16px;
    text-align: center;
    padding: 14px 8px;
    backdrop-filter: blur(6px);
}
.features i {
    display: block;
    font-size: 26px;
    margin-bottom: 6px;
}
.features span {
    font-size: 12px;
    font-weight: 600;
    line-height: 1.25;
    display: block;
}
.form-panel {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 36px 24px;
}
.login-card {
    width: min(100%, 450px);
    padding: 40px 34px;
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 20px 60px rgb(23 19 60 / 10%);
}
.card-brand {
    display: none;
    margin-bottom: 24px;
}
.card-brand strong {
    color: #17133c;
}
.card-brand small {
    color: #666a9e;
}
.login-card header {
    margin-bottom: 26px;
}
.login-card header h1 {
    margin: 0 0 6px;
    font-size: 26px;
    font-weight: 800;
    color: #17133c;
}
.login-card header p {
    margin: 0;
    font-size: 14px;
    color: #666a9e;
}
.account-notice {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 18px;
    padding: 12px 14px;
    border-radius: 10px;
    background: #fff1f2;
    color: #be123c;
    font-size: 13px;
    font-weight: 600;
}
.login-form {
    display: grid;
    gap: 18px;
}
.field label {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 700;
    color: #17133c;
}
.field label i {
    color: #5548e8;
    font-size: 16px;
}
.field input {
    width: 100%;
    height: 46px;
    padding: 0 14px;
    border: 1px solid #cdd0e9;
    border-radius: 10px;
    font-size: 14px;
    outline: 0;
    color: #17133c;
    background: #fff;
}
.field input:focus {
    border-color: #5548e8;
    box-shadow: 0 0 0 3px #5548e81c;
}
.field input.invalid {
    border-color: #ed315b;
}
.password-wrap {
    position: relative;
}
.password-wrap input {
    padding-right: 46px;
}
.password-toggle {
    position: absolute;
    inset: 0 0 0 auto;
    width: 46px;
    border: 0;
    background: transparent;
    color: #777b92;
    font-size: 18px;
    cursor: pointer;
}
.field-error {
    margin: 6px 0 0;
    font-size: 12px;
    color: #ed315b;
}
.remember {
    display: inline-flex;
    align-items: flex-start;
    gap: 10px;
    cursor: pointer;
}
.remember input {
    width: 17px;
    height: 17px;
    margin-top: 2px;
    accent-color: #5548e8;
}
.remember-copy {
    display: flex;
    flex-direction: column;
}
.remember-title {
    font-size: 13px;
    font-weight: 600;
    color: #17133c;
}
.remember-hint {
    font-size: 12px;
    color: #767ba8;
}
.submit-button {
    height: 48px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    border-radius: 11px;
    background: #5548e8;
    box-shadow: 0 8px 18px #5548e830;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
}
.submit-button:hover {
    background: #4638d5;
}
.submit-button:disabled {
    opacity: .65;
    cursor: wait;
}
@media (max-width: 960px) {
    .login-page {
        grid-template-columns: 1fr;
    }
    .brand-panel {
        display: none;
    }
    .card-brand {
        display: flex;
    }
}
</style>

<style>
[data-theme="dark"] .login-page {
    background: #14171c;
    color: #f4f4f5;
}
[data-theme="dark"] .login-card {
    background: #1e2227;
    color: #f4f4f5;
    box-shadow: 0 20px 60px rgb(0 0 0 / 40%);
}
[data-theme="dark"] .card-brand strong,
[data-theme="dark"] .login-card header h1,
[data-theme="dark"] .field label,
[data-theme="dark"] .remember-title {
    color: #f4f4f5;
}
[data-theme="dark"] .card-brand small,
[data-theme="dark"] .login-card header p,
[data-theme="dark"] .remember-hint {
    color: #9aa1b9;
}
[data-theme="dark"] .field input {
    background: #20242c;
    border-color: #3b4259;
    color: #f4f4f5;
}
</style>
