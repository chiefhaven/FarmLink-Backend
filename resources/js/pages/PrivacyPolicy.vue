<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
  <Head title="Privacy Policy" />

  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <div class="mx-auto max-w-4xl px-6 py-16 lg:px-8">
      <div class="mb-8 flex items-center justify-between gap-4">
        <div>
          <p class="text-sm font-medium uppercase tracking-[0.2em] text-brand-green">FarmLink</p>
          <h1 class="mt-2 text-4xl font-bold">Privacy Policy</h1>
        </div>
        <Link href="/" class="rounded-full border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:border-brand-green hover:text-brand-green dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
          Back home
        </Link>
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:p-8">
        <p class="mb-6 text-base leading-7 text-slate-600 dark:text-slate-300">
          This Privacy Policy explains how FarmLink collects, uses, stores, and protects personal information
          from farmers, buyers, suppliers, and other users of the platform.
        </p>

        <div class="space-y-8">
          <section>
            <h2 class="mb-3 text-xl font-semibold">1. Information we collect</h2>
            <p class="leading-7 text-slate-600 dark:text-slate-300">
              We may collect personal information such as your name, phone number, email address, location,
              farm details, crop information, and any content you submit to the platform. We also may collect
              usage data necessary to improve platform performance and user experience.
            </p>
          </section>

          <section>
            <h2 class="mb-3 text-xl font-semibold">2. How we use your information</h2>
            <p class="leading-7 text-slate-600 dark:text-slate-300">
              Your information is used to provide agricultural services, connect users with relevant buyers and
              suppliers, support market information access, improve platform functionality, and communicate
              essential notices, updates, or security alerts.
            </p>
          </section>

          <section>
            <h2 class="mb-3 text-xl font-semibold">3. Data sharing</h2>
            <p class="leading-7 text-slate-600 dark:text-slate-300">
              We do not sell personal data to third parties. Information may be shared only with trusted service
              providers who help operate the platform, comply with legal requirements, or support security and
              service delivery. Any sharing is done in a responsible and limited manner.
            </p>
          </section>

          <section>
            <h2 class="mb-3 text-xl font-semibold">4. Data security</h2>
            <p class="leading-7 text-slate-600 dark:text-slate-300">
              We apply reasonable administrative, technical, and organizational safeguards to protect personal
              information from unauthorized access, disclosure, alteration, or destruction.
            </p>
          </section>

          <section>
            <h2 class="mb-3 text-xl font-semibold">5. Your rights</h2>
            <p class="leading-7 text-slate-600 dark:text-slate-300">
              You have the right to request access to, correction of, or deletion of your personal information,
              subject to applicable laws and operational requirements. You may also contact us to ask questions
              about how your data is handled.
            </p>
          </section>

          <section>
            <h2 class="mb-3 text-xl font-semibold">6. Updates to this policy</h2>
            <p class="leading-7 text-slate-600 dark:text-slate-300">
              This Privacy Policy may be updated periodically to reflect changes in legal requirements or
              platform operations. Continued use of the platform after updates indicates acceptance of the revised
              policy.
            </p>
          </section>

          <section>
            <h2 class="mb-3 text-xl font-semibold">7. Contact</h2>
            <p class="leading-7 text-slate-600 dark:text-slate-300">
              If you have any questions about this Privacy Policy or how your personal data is handled, please
              contact the platform administrator through the official support channels provided within the app.
            </p>
          </section>
        </div>
      </div>
    </div>
  </div>
</template>
