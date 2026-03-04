<script setup lang="ts">
import { dashboard, login } from '@/routes';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, ref } from 'vue';

const appVersion = ref(null);
const fetchAppVersion = async () => {
    const { data } = await axios.get('/api/farmlink-version');
    appVersion.value = data.requiredVersion;
};

onMounted(() => {
    fetchAppVersion();
});
</script>

<template>
    <Head title="Welcome">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>
    <div
        class="h-screen w-screen flex-col items-center bg-brand-green-lighter bg-[url('/public/images/maize.png')] bg-no-repeat p-6 text-[#1b1b18] bg-blend-multiply lg:justify-center lg:p-8 dark:bg-[#0a0a0a]"
    >
        <header class="bg-brand-green p-6">
            <nav class="flex items-center justify-end gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="dashboard()"
                    class="inline-block rounded-sm border border-[#19140035] px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#1915014a] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#62605b]"
                >
                    Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="rounded-full border-2 border-brand-yellow-lighter p-2 px-5 text-brand-yellow-lighter"
                    >
                        Log in
                    </Link>
                </template>
            </nav>
        </header>
        <div
            class="flex h-125 w-full flex-col items-center justify-center bg-brand-green/40"
        >
            <div class="">
                <!-- <img src="./../../../public/images/FarmLink.png" alt="" /> -->
            </div>
            <div class="flex flex-col text-white">
                <h1 class="text-6xl">FarmLink</h1>
                <p class="max-w-100">
                    Mtengowakumunda - GIZ MGF Project App provides farmers with
                    accessible, localized and interactive maize farming
                    knowledge, practical tools and market connections
                </p>
                <p class="pt-5 italic">
                    App Version:
                    <span class="text-brand-yellow">{{ appVersion }}</span>
                </p>
            </div>
        </div>
        <div class="flex flex-row-reverse items-end-safe text-white">
            <p>
                powered by
                <span
                    ><a href="https://havenplustechnologies.co.mw"
                        >havenPlus Technologies</a
                    ></span
                >
            </p>
        </div>
    </div>
</template>
