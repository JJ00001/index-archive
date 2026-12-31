<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { weight } from '../lib/weight'

defineProps<{
  etf: { name: string, ticker: string }
  displayName: string
  isin: string | null
  history: { reportDate: string, rank: number | null, reportedWeight: string | null }[]
}>()
</script>

<template>
  <main class="mx-auto max-w-3xl px-4 py-8 text-slate-900 sm:px-8">
    <Head :title="displayName + ' · ' + etf.ticker" />
    <Link :href="route('home')" class="text-sm text-blue-700 hover:underline">← Index Archive</Link>
    <h1 class="mt-6 text-3xl font-semibold">{{ displayName }}</h1>
    <p class="mt-1 text-sm text-slate-600">{{ isin ?? 'No ISIN' }}</p>
    <h2 class="mt-8 font-semibold">{{ etf.name }} ({{ etf.ticker }})</h2>
    <p v-if="!isin" class="mt-2 text-sm">Without an ISIN, we can’t link this Security across Report Dates.</p>
    <table class="mt-4 w-full text-left text-sm tabular-nums">
      <thead class="text-slate-600">
        <tr class="border-b border-slate-300">
          <th scope="col" class="py-2 whitespace-nowrap" aria-sort="descending">Report Date</th>
          <th scope="col" class="px-3 text-right">Holding Rank</th>
          <th scope="col" class="text-right">Reported Weight</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-200">
        <tr v-for="row in history" :key="row.reportDate">
          <td class="py-3 whitespace-nowrap">{{ row.reportDate }}</td>
          <td class="px-3 text-right">{{ row.rank ?? '—' }}</td>
          <td class="text-right">{{ row.reportedWeight !== null ? weight(row.reportedWeight) : (isin ? 'Not reported' : 'Unlinked') }}</td>
        </tr>
      </tbody>
    </table>
  </main>
</template>
