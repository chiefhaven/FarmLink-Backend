<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
  <div class="relative flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">

    <!-- Background -->
    <div class="absolute inset-0 bg-[url('/images/maize.png')] bg-cover bg-center bg-no-repeat"></div>

    <!-- Black Overlay -->
    <div class="absolute inset-0 bg-black/60"></div>

    <!-- Card -->
    <div class="relative z-10 w-full max-w-sm rounded-xl bg-white/90 backdrop-blur p-8 shadow-xl flex flex-col gap-8">
      <div class="flex flex-col items-center gap-4">
        <Link
          :href="home()"
          class="flex flex-col items-center gap-2 font-medium"
        >
          <div class="mb-1 flex h-9 w-9 items-center justify-center rounded-md">
            <AppLogoIcon class="size-9 text-gray-800" />
          </div>

          <span class="sr-only">{{ title }}</span>
        </Link>

        <div class="space-y-2 text-center">
          <h1 class="text-2xl font-semibold text-gray-900">{{ title }}</h1>
          <p class="text-sm text-gray-600">{{ description }}</p>
        </div>
      </div>

      <slot />
    </div>

    <!-- Footer (outside card) -->
    <div class="absolute bottom-6 left-1/2 -translate-x-1/2 text-xs text-gray-300 z-10 text-center">
      &copy; {{ new Date().getFullYear() }} FarmLink. All rights reserved. <br>
      Supported by
      <a
        href="https://www.havenplustechnologies.co.mw"
        class="underline hover:text-white transition"
        target="_blank"
      >
        HavenPlus Technologies
      </a>.
    </div>

  </div>
</template>
