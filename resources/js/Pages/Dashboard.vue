<script setup lang="ts">
import { Link, router, useRemember } from '@inertiajs/vue3'
import { computed, toRefs, unref, watch } from 'vue'
import { route } from 'ziggy-js'
import { weight } from '../lib/weight'

type Holding = {
  securityId: number
  rank: number
  displayName: string
  isin: string | null
  reportedWeight: string
}

const props = defineProps<{
  etfId: number | null
  reportDates: string[]
  reportDate: string | null
  holdings: Holding[]
}>()

const { search, page } = toRefs(unref(useRemember({ search: '', page: 1 })))
const pageSize = 50
const matches = computed(() => {
  const query = search.value.trim().toLowerCase()
  return props.holdings.filter(holding =>
    holding.displayName.toLowerCase().includes(query) || holding.isin?.toLowerCase().includes(query)
  )
})
const pageCount = computed(() => Math.ceil(matches.value.length / pageSize))
const rows = computed(() => matches.value.slice((page.value - 1) * pageSize, page.value * pageSize))

watch(search, () => { page.value = 1 })
watch(pageCount, count => { page.value = Math.min(page.value, Math.max(count, 1)) })

function changeDate(event: Event) {
  const date = (event.target as HTMLSelectElement).value
  router.get(route('home'), { date }, { preserveState: true })
}
</script>

<template>
  <main class="mx-auto max-w-5xl px-4 py-8 text-slate-900 sm:px-8">
    <p class="text-sm font-semibold">Index Archive</p>
    <h1 class="mt-6 text-3xl font-semibold">MSCI World</h1>
    <p class="mt-1 text-sm text-slate-600">Reference ETF · iShares MSCI World ETF (URTH)</p>

    <p v-if="!etfId" class="mt-8">No Equity Snapshots available yet.</p>
    <template v-else>
      <div class="my-6 flex flex-wrap items-end gap-4">
        <label class="grid gap-1 text-sm">
          Report Date
          <select class="rounded border border-slate-300 p-2 text-base" :value="reportDate" @change="changeDate">
            <option v-for="date in reportDates" :key="date">{{ date }}</option>
          </select>
        </label>
        <label class="grid min-w-48 flex-1 gap-1 text-sm">
          Search Securities
          <input v-model="search" type="search" placeholder="Display Name or ISIN"
            class="min-w-0 rounded border border-slate-300 p-2 text-base" />
        </label>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <p aria-live="polite">{{ matches.length }} {{ matches.length === 1 ? 'ETF Holding' : 'ETF Holdings' }}</p>
        <nav v-if="pageCount > 1" aria-label="ETF Holdings" class="flex items-center gap-3">
          <button :disabled="page === 1" class="p-2 text-blue-700 disabled:text-slate-400" @click="page--">Previous</button>
          <span>{{ page }} / {{ pageCount }}</span>
          <button :disabled="page === pageCount" class="p-2 text-blue-700 disabled:text-slate-400" @click="page++">Next</button>
        </nav>
      </div>

      <table v-if="rows.length" class="mt-3 w-full text-left text-sm tabular-nums">
        <thead class="text-slate-600">
          <tr class="border-b border-slate-300">
            <th class="py-2 pr-3" scope="col">Rank</th>
            <th scope="col">Security</th>
            <th class="hidden sm:table-cell" scope="col">ISIN</th>
            <th class="text-right" scope="col" aria-sort="descending">Reported Weight</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          <tr v-for="holding in rows" :key="holding.securityId">
            <td class="py-3 text-slate-600">{{ holding.rank }}</td>
            <td class="pr-2">
              <Link :href="route('etfs.securities.show', { etf: etfId, security: holding.securityId })"
                class="text-blue-700 hover:underline">{{ holding.displayName }}</Link>
              <span class="block font-mono text-xs text-slate-600 sm:hidden">{{ holding.isin ?? 'No ISIN' }}</span>
            </td>
            <td class="hidden font-mono text-xs text-slate-600 sm:table-cell">{{ holding.isin ?? 'No ISIN' }}</td>
            <td class="text-right">{{ weight(holding.reportedWeight) }}</td>
          </tr>
        </tbody>
      </table>
      <p v-else class="mt-6">No matching Security for this Report Date.</p>
    </template>
  </main>
</template>
