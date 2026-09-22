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
  <div class="relative flex h-screen w-screen flex-col items-center justify-center bg-brand-green-lighter bg-[url('/images/maize.png')] bg-no-repeat bg-center bg-cover bg-blend-multiply p-6 text-[#1b1b18] lg:p-8 dark:bg-[#0a0a0a]">

    <!-- Overlay -->
    <div class="absolute inset-0 bg-black/40"></div>

    <!-- Content -->
    <div class="relative z-10 flex flex-col items-center gap-6 text-white text-center max-w-xl">
      <h1 class="text-6xl font-bold">FarmLink</h1>
      <p>
        Mtengowakumunda - GIZ MGF Project App provides farmers with accessible, localized
        and interactive maize farming knowledge, practical tools and market connections.
      </p>
      <p class="italic pt-2">
        App Version: <span class="text-brand-yellow">{{ appVersion }}</span>
      </p>
    </div>

    <!-- Header -->
    <header class="absolute top-0 left-0 w-full bg-brand-green p-6 flex justify-end gap-4 z-20">
      <Link
        v-if="$page.props.auth.user"
        :href="dashboard()"
        class="rounded-full border-2 border-white p-2 px-5 text-white hover:border-brand-yellow-lighter hover:text-brand-yellow-lighter"
      >
        Dashboard
      </Link>
      <Link
        v-else
        :href="login()"
        class="rounded-full border-2 border-brand-yellow-lighter p-2 px-5 text-brand-yellow-lighter"
      >
        Log in
      </Link>
    </header>

    <!-- Footer -->
    <div class="absolute bottom-6 z-20 flex items-center gap-3 text-xs text-gray-300">
      <span>powered by</span>
      <a href="https://havenplustechnologies.co.mw" class="underline hover:text-white" target="_blank">
        HavenPlus Technologies
      </a>
      <span>•</span>
      <Link href="/privacy" class="underline hover:text-white">
        Privacy Policy
      </Link>
    </div>

  </div>
</template>

