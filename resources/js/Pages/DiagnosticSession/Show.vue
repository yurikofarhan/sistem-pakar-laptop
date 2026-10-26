<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <!-- Header halaman -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="px-6 py-8">
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
                        Hasil Diagnosa
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">
                        Diagnosa selesai. Berikut spesifikasi laptop yang direkomendasikan
                        sistem serta contoh laptop yang sesuai anggaran Anda.
                    </p>
                    <!-- Ringkas status pemenuhan persyaratan -->
                    <p
                        v-if="recommendations.length > 0"
                        class="mt-3 text-sm font-medium"
                        :class="fullMatchRecs.length > 0
                            ? 'text-green-700 dark:text-green-300'
                            : 'text-amber-700 dark:text-amber-300'"
                    >
                        <template v-if="fullMatchRecs.length > 0">
                            {{ fullMatchRecs.length }} laptop memenuhi seluruh persyaratan
                            <template v-if="alternativeRecs.length > 0">
                                dan {{ alternativeRecs.length }} lainnya merupakan alternatif.
                            </template>
                        </template>
                        <template v-else>
                            Tidak ada laptop yang memenuhi seluruh persyaratan — semua kandidat adalah alternatif dengan kompromi.
                        </template>
                    </p>
                </div>
            </div>

            <!-- Umpan balik pemilihan perbandingan (role=status untuk pembaca layar) -->
            <p
                v-if="announce"
                role="status"
                class="-mt-3 mb-4 px-1 text-sm text-green-700 dark:text-green-300"
            >
                {{ announce }}
            </p>

            <!-- Layout dua kolom: sidebar menu + panel konten -->
            <div class="lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:items-start lg:gap-6">
                <!-- Sidebar navigasi internal halaman (bukan sidebar global).
                 Sticky: header global tidak sticky (ikut menggungsi keluar viewport),
                 jadi offset top-0 di mobile & top-4 di desktop sudah cukup. -->
                <nav
                    aria-label="Navigasi hasil diagnosis"
                    class="sticky top-0 z-10 mb-6 lg:top-4 lg:mb-0 lg:self-start bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden"
                >
                    <div
                        role="tablist"
                        aria-label="Bagian halaman hasil diagnosis"
                        aria-orientation="vertical"
                        class="flex overflow-x-auto border-b border-gray-200 dark:border-gray-700 lg:flex-col lg:border-b-0"
                        @keydown="onTabKeydown"
                    >
                        <button
                            v-for="(tab, index) in tabs"
                            :key="tab.key"
                            :ref="(el) => setTabButton(el, index)"
                            type="button"
                            role="tab"
                            :id="`tab-${tab.key}`"
                            :aria-selected="activeTab === tab.key"
                            :aria-controls="`panel-${tab.key}`"
                            :tabindex="activeTab === tab.key ? 0 : -1"
                            class="shrink-0 lg:w-full whitespace-nowrap flex items-center gap-2 px-4 py-3 border-b-2 lg:border-b-0 lg:border-l-4 text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500"
                            :class="activeTab === tab.key
                                ? 'border-indigo-600 bg-indigo-50 text-indigo-700 dark:border-indigo-400 dark:bg-indigo-900/30 dark:text-indigo-300'
                                : 'border-transparent text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 hover:text-gray-700 dark:hover:text-gray-300'"
                            @click="activateTab(tab.key)"
                        >
                            <!-- Ikon menu -->
                            <svg
                                class="w-4 h-4 shrink-0"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    v-if="tab.key === 'ringkasan'"
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h7"
                                />
                                <path
                                    v-else-if="tab.key === 'rekomendasi'"
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                                />
                                <path
                                    v-else
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 6h6m6 0h6M3 12h4m4 0h10M3 18h10m4 0h4m-9-6l-2 6m6-6l2 6"
                                />
                            </svg>
                            <span>{{ tabLabel(tab.key) }}</span>
                            <!-- Penanda menu aktif tidak hanya warna: tebal + latar + garis sisi -->
                        </button>
                    </div>
                </nav>

                <!-- Panel konten menu aktif -->

                <!-- ======================= PANEL: RINGKASAN ======================= -->
                <section
                    v-if="activeTab === 'ringkasan'"
                    id="panel-ringkasan"
                    ref="activePanel"
                    role="tabpanel"
                    aria-labelledby="tab-ringkasan"
                    tabindex="-1"
                    class="bg-white dark:bg-gray-800 rounded-xl shadow-sm focus:outline-none"
                >
                    <div class="px-6 py-6 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                            Ringkasan Kebutuhan Anda
                        </h2>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                            <div v-if="formatFactValue('brand')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Merek</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatFactValue('brand') }}
                                </p>
                            </div>
                            <div v-if="formatFactValue('processor')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Processor</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatFactValue('processor') }}
                                </p>
                            </div>
                            <div v-if="formatFactValue('ram_gb')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">RAM</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatFactValue('ram_gb') }} GB
                                </p>
                            </div>
                            <div v-if="formatFactValue('storage_gb')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Penyimpanan</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatFactValue('storage_gb') }} GB
                                </p>
                            </div>
                            <div v-if="formatFactValue('usage')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Kebutuhan Utama</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatFactValue('usage') }}
                                </p>
                            </div>
                            <div v-if="formatFactValue('application')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Aplikasi</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatFactValue('application') }}
                                </p>
                            </div>
                            <div v-if="formatFactValue('secondary_needs')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Kebutuhan Tambahan</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatFactValue('secondary_needs') }}
                                </p>
                            </div>
                            <div v-if="formatFactValue('budget_range')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Anggaran</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatBudget(formatFactValue('budget_range')) }}
                                </p>
                            </div>
                            <div v-if="formatFactValue('portability')">
                                <p class="text-sm text-gray-500 dark:text-gray-400">Portabilitas</p>
                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ formatFactValue('portability') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- ===== Spesifikasi Rekomendasi (output utama Forward Chaining) ===== -->
                    <div class="px-6 py-6 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                                Spesifikasi Rekomendasi
                            </h2>
                            <StatusBadge variant="info">Hasil Inferensi</StatusBadge>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                            Spesifikasi berikut disimpulkan dari evaluasi aturan
                            Forward Chaining atas kebutuhan yang Anda pilih — bukan
                            rekomendasi di luar pertimbangan sistem.
                        </p>

                        <template v-if="recommendedSpecs.length > 0">
                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div
                                    v-for="spec in recommendedSpecs"
                                    :key="spec.key"
                                    class="bg-gray-50 dark:bg-gray-900/50 rounded-lg p-4 border border-gray-200 dark:border-gray-700"
                                >
                                    <dt class="text-sm text-gray-500 dark:text-gray-400 mb-1">
                                        {{ spec.label }}
                                    </dt>
                                    <dd class="text-base font-semibold text-gray-900 dark:text-white">
                                        {{ spec.value }}
                                    </dd>
                                </div>
                            </dl>
                        </template>

                        <!-- Tidak ada aturan yang menyimpulkan spesifikasi -->
                        <div
                            v-else
                            class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4"
                        >
                            <p class="text-sm text-amber-800 dark:text-amber-200">
                                <span class="font-semibold">Spesifikasi belum dapat disimpulkan lengkap.</span>
                                Tidak ada aturan yang terpicu oleh kebutuhan yang Anda
                                pilih untuk menentukan spesifikasi yang direkomendasikan.
                            </p>
                        </div>
                    </div>

                    <div class="px-6 py-6 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">
                            Status Evaluasi Aturan
                        </h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            <template v-if="recommendations.length === 0">
                                Tidak ada laptop yang lolos batas anggaran yang Anda pilih.
                            </template>
                            <template v-else-if="fullMatchRecs.length > 0">
                                {{ fullMatchRecs.length }} kandidat memenuhi seluruh persyaratan yang dievaluasi,
                                {{ alternativeRecs.length }} kandidat lainnya merupakan alternatif dengan kompromi.
                            </template>
                            <template v-else>
                                Tidak ada kandidat yang memenuhi seluruh persyaratan — seluruh {{ alternativeRecs.length }}
                                kandidat adalah alternatif dengan kompromi spesifikasi.
                            </template>
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <StatusBadge variant="success">
                                {{ fullMatchRecs.length }} memenuhi persyaratan
                            </StatusBadge>
                            <StatusBadge variant="warning">
                                {{ alternativeRecs.length }} alternatif
                            </StatusBadge>
                            <StatusBadge variant="neutral">
                                {{ recommendations.length }} kandidat dalam anggaran
                            </StatusBadge>
                        </div>
                    </div>

                    <div v-if="knowledgeLimitations.length > 0" class="px-6 py-6">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">
                            Keterbatasan Basis Pengetahuan
                        </h2>
                        <ul class="list-disc list-inside text-sm text-gray-600 dark:text-gray-400 space-y-1">
                            <li v-for="(item, idx) in knowledgeLimitations" :key="idx">
                                {{ item }}
                            </li>
                        </ul>
                    </div>
                </section>

                <!-- ===================== PANEL: REKOMENDASI ===================== -->
                <section
                    v-else-if="activeTab === 'rekomendasi'"
                    id="panel-rekomendasi"
                    ref="activePanel"
                    role="tabpanel"
                    aria-labelledby="tab-rekomendasi"
                    tabindex="-1"
                    class="focus:outline-none"
                >
                    <!-- Empty state: tidak ada laptop lolos batas anggaran -->
                    <div v-if="recommendations.length === 0" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm">
                        <EmptyState
                            title="Tidak Ada Laptop dalam Anggaran Anda"
                            description="Tidak ada laptop yang lolos batas anggaran yang dipilih. Coba ubah preferensi atau anggaran Anda."
                        >
                            <template #icon>
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                            </template>
                            <template #action>
                                <Button :href="route('diagnostic-sessions.create')" variant="primary">
                                    Coba Lagi
                                </Button>
                            </template>
                        </EmptyState>
                    </div>

                    <!-- Penjelasan bila tidak ada kandidat yang memenuhi seluruh persyaratan -->
                    <div
                        v-else-if="fullMatchRecs.length === 0"
                        class="mb-6 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl"
                    >
                        <p class="text-sm text-amber-800 dark:text-amber-200">
                            <span class="font-semibold">Tidak ada laptop yang memenuhi seluruh persyaratan Anda.</span>
                            Rekomendasi di bawah merupakan alternatif dengan kompromi pada spesifikasi tertentu —
                            persyaratan yang belum terpenuhi dicantumkan pada tiap kandidat.
                        </p>
                    </div>

                    <!-- Keterangan: katalog = contoh laptop pendukung, bukan output utama -->
                    <div class="mb-6 p-4 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-xl">
                        <p class="text-sm text-indigo-800 dark:text-indigo-200">
                            <span class="font-semibold">Contoh Laptop yang Sesuai.</span>
                            Daftar ini adalah katalog pendukung — contoh laptop yang sesuai
                            spesifikasi hasil inferensi pada menu Ringkasan, bukan hasil
                            utama sistem pakar.
                        </p>
                    </div>

                    <!-- Daftar rekomendasi: sesuai lalu alternatif -->
                    <template v-for="group in groups" :key="group.key">
                        <section
                            v-if="group.recs.length > 0"
                            class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden mb-6"
                            :aria-labelledby="`group-${group.key}`"
                        >
                            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center gap-3">
                                <h2
                                    :id="`group-${group.key}`"
                                    class="text-xl font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ group.title }}
                                </h2>
                                <StatusBadge :variant="group.key === 'sesuai' ? 'success' : 'warning'">
                                    {{ group.recs.length }} laptop
                                </StatusBadge>
                                <span class="text-sm text-gray-500 dark:text-gray-400 hidden sm:inline">
                                    {{ group.description }}
                                </span>
                            </div>

                            <div class="p-6 space-y-6">
                                <div
                                    v-for="(recommendation, index) in group.recs"
                                    :key="recommendation.id"
                                    class="p-5 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-gray-200 dark:border-gray-700"
                                >
                                    <!-- Kop kandidat -->
                                    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                                        <div class="flex items-center">
                                            <span class="flex items-center justify-center w-10 h-10 bg-indigo-100 dark:bg-indigo-900 rounded-full text-indigo-700 dark:text-indigo-300 font-bold text-lg mr-4">
                                                {{ index + 1 }}
                                            </span>
                                            <div>
                                                <h3 v-if="recommendation.laptopSpec" class="text-lg font-semibold text-gray-900 dark:text-white">
                                                    {{ recommendation.laptopSpec.model }}
                                                    <span v-if="recommendation.laptopSpec.brand" class="text-gray-500 dark:text-gray-400">({{ recommendation.laptopSpec.brand }})</span>
                                                </h3>
                                                <h3 v-else class="text-lg font-semibold text-red-600 dark:text-red-400">
                                                    Data laptop tidak tersedia (ID: {{ recommendation.laptop_spec_id }})
                                                </h3>
                                                <p v-if="recommendation.laptopSpec?.price" class="text-2xl font-bold text-indigo-600 dark:text-indigo-400 mt-1">
                                                    {{ formatRupiah(recommendation.laptopSpec.price) }}
                                                </p>
                                                <p v-else class="text-sm font-medium text-red-600 dark:text-red-400 mt-1">
                                                    Harga tidak tersedia
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex flex-col items-end gap-2">
                                            <StatusBadge :variant="group.key === 'sesuai' ? 'success' : 'warning'">
                                                {{ group.badge }}
                                            </StatusBadge>
                                            <!-- Perbandingan (maksimal 3 kandidat) -->
                                            <label
                                                class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 select-none cursor-pointer"
                                            >
                                                <input
                                                    type="checkbox"
                                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"
                                                    :checked="compareIds.includes(recommendation.id)"
                                                    :disabled="!compareIds.includes(recommendation.id) && compareIds.length >= maxCompare"
                                                    @change="toggleCompare(recommendation.id)"
                                                />
                                                Bandingkan
                                            </label>
                                            <Button
                                                v-if="compareIds.includes(recommendation.id)"
                                                variant="ghost"
                                                class="text-xs"
                                                @click="activateTab('perbandingan', true)"
                                            >
                                                Lihat Perbandingan
                                            </Button>
                                        </div>
                                    </div>

                                    <!-- Spesifikasi -->
                                    <div v-if="recommendation.laptopSpec" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Processor</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ recommendation.laptopSpec.processor || 'Tidak tersedia' }}
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">RAM</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ recommendation.laptopSpec.ram_gb != null ? `${recommendation.laptopSpec.ram_gb} GB` : 'Tidak tersedia' }}
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Penyimpanan</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ recommendation.laptopSpec.storage_gb != null ? `${recommendation.laptopSpec.storage_gb} GB SSD` : 'Tidak tersedia' }}
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Berat</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ recommendation.laptopSpec.weight_kg != null ? `${recommendation.laptopSpec.weight_kg} kg` : 'Tidak tersedia' }}
                                            </p>
                                        </div>
                                        <div v-if="recommendation.laptopSpec.graphics">
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Graphics</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ recommendation.laptopSpec.graphics }}
                                            </p>
                                        </div>
                                        <div v-if="recommendation.laptopSpec.battery_wh != null">
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Baterai</p>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ recommendation.laptopSpec.battery_wh }} Wh
                                            </p>
                                        </div>
                                    </div>
                                    <div v-else class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                                        <p class="text-sm text-red-600 dark:text-red-400">
                                            Spesifikasi tidak dapat ditampilkan karena data laptop tidak ditemukan.
                                        </p>
                                    </div>

                                    <!-- Persyaratan: terpenuhi / belum terpenuhi / keterbatasan -->
                                    <div v-if="recommendationRequirements(recommendation).length > 0" class="space-y-3">
                                        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                                            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                                Persyaratan terpenuhi
                                            </h4>
                                            <ul
                                                v-if="passedRequirements(recommendation).length > 0"
                                                class="list-disc list-inside text-sm text-gray-600 dark:text-gray-400 space-y-1"
                                            >
                                                <li v-for="(item, idx) in passedRequirements(recommendation)" :key="idx">
                                                    {{ item }}
                                                </li>
                                            </ul>
                                            <p v-else class="text-sm text-gray-500 dark:text-gray-400">
                                                Tidak ada persyaratan yang terpenuhi.
                                            </p>
                                        </div>

                                        <div
                                            v-if="unmetRequirements(recommendation).length > 0"
                                            class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4 rounded-lg"
                                        >
                                            <h4 class="text-sm font-semibold text-amber-800 dark:text-amber-200 mb-2">
                                                Persyaratan yang belum terpenuhi
                                            </h4>
                                            <ul class="list-disc list-inside text-sm text-amber-700 dark:text-amber-300 space-y-1">
                                                <li v-for="(item, idx) in unmetRequirements(recommendation)" :key="idx">
                                                    {{ item }}
                                                </li>
                                            </ul>
                                        </div>

                                        <div
                                            v-if="recommendationLimitations(recommendation).length > 0"
                                            class="bg-gray-100 dark:bg-gray-800 p-4 rounded-lg"
                                        >
                                            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                                Keterbatasan aturan
                                            </h4>
                                            <ul class="list-disc list-inside text-sm text-gray-600 dark:text-gray-400 space-y-1">
                                                <li v-for="(item, idx) in recommendationLimitations(recommendation)" :key="idx">
                                                    {{ item }}
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    <!-- Aturan terkait -->
                                    <div
                                        v-if="firedRules(recommendation).length > 0"
                                        class="mt-3 flex flex-wrap items-center gap-2"
                                    >
                                        <span class="text-xs text-gray-500 dark:text-gray-400">Aturan terkait:</span>
                                        <StatusBadge v-for="(rule, idx) in firedRules(recommendation)" :key="idx" variant="info">
                                            {{ rule }}
                                        </StatusBadge>
                                    </div>

                                    <!-- Paragraf alasan: hanya untuk data lama tanpa struktur requirements -->
                                    <div v-if="!hasStructuredRequirements(recommendation) && recommendation.match_reason" class="mt-3 bg-white dark:bg-gray-800 p-4 rounded-lg">
                                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                            Alasan Rekomendasi
                                        </h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ recommendation.match_reason }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </template>
                </section>

                <!-- ==================== PANEL: PERBANDINGAN ==================== -->
                <section
                    v-else
                    id="panel-perbandingan"
                    ref="activePanel"
                    role="tabpanel"
                    aria-labelledby="tab-perbandingan"
                    tabindex="-1"
                    class="bg-white dark:bg-gray-800 rounded-xl shadow-sm focus:outline-none"
                >
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                            Perbandingan Laptop
                        </h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            Pilih 2–3 laptop dari menu Rekomendasi untuk membandingkan spesifikasinya.
                        </p>
                    </div>

                    <!-- Batas tercapai -->
                    <p
                        v-if="compareIds.length >= maxCompare"
                        class="px-6 pt-3 text-sm text-amber-700 dark:text-amber-300"
                    >
                        Maksimal {{ maxCompare }} laptop. Batalkan salah satu pilihan untuk mengganti kandidat.
                    </p>

                    <!-- Chip pilihan aktif -->
                    <div v-if="comparedRecs.length > 0" class="px-6 py-3 flex flex-wrap gap-2">
                        <span
                            v-for="rec in comparedRecs"
                            :key="rec.id"
                            class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-sm bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800"
                        >
                            {{ recLabel(rec) }}
                            <button
                                type="button"
                                class="rounded-full hover:bg-indigo-100 dark:hover:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                :aria-label="`Hapus ${recLabel(rec)} dari perbandingan`"
                                @click="toggleCompare(rec.id)"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </span>
                    </div>

                    <!-- Tabel perbandingan (muncul bila >= 2 kandidat) -->
                    <div v-if="compareState === 'table'" class="overflow-x-auto border-t border-gray-200 dark:border-gray-700">
                        <table class="w-full min-w-[640px]">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Spesifikasi
                                    </th>
                                    <th
                                        v-for="rec in comparedRecs"
                                        :key="rec.id"
                                        scope="col"
                                        class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider"
                                    >
                                        {{ recLabel(rec) }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                                <tr v-for="row in compareRows" :key="row.label" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <th scope="row" class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                        {{ row.label }}
                                    </th>
                                    <td
                                        v-for="rec in comparedRecs"
                                        :key="rec.id"
                                        class="px-4 py-3"
                                        :class="row.value(rec) === unavailable
                                            ? 'text-gray-400 dark:text-gray-500 italic'
                                            : 'text-gray-900 dark:text-white'"
                                    >
                                        {{ row.value(rec) }}
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row" class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap align-top">
                                        Status aturan
                                    </th>
                                    <td v-for="rec in comparedRecs" :key="rec.id" class="px-4 py-3 align-top">
                                        <StatusBadge :variant="recommendationStatus(rec) === 'sesuai' ? 'success' : 'warning'">
                                            {{ recommendationStatus(rec) === 'sesuai' ? 'Memenuhi persyaratan' : 'Alternatif' }}
                                        </StatusBadge>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row" class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap align-top">
                                        Alasan aturan
                                    </th>
                                    <td
                                        v-for="rec in comparedRecs"
                                        :key="rec.id"
                                        class="px-4 py-3 text-sm align-top"
                                        :class="unmetRequirements(rec).length > 0
                                            ? 'text-amber-700 dark:text-amber-300'
                                            : 'text-gray-900 dark:text-white'"
                                    >
                                        <template v-if="unmetRequirements(rec).length > 0">
                                            Belum terpenuhi: {{ unmetRequirements(rec).join('; ') }}
                                        </template>
                                        <template v-else>
                                            Memenuhi seluruh persyaratan yang dievaluasi.
                                        </template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty state bila < 2 kandidat terpilih -->
                    <div v-else class="px-6 py-10 text-center">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                            Belum Cukup Laptop Dipilih
                        </h3>
                        <p class="text-gray-500 dark:text-gray-400 mb-1">
                            <template v-if="comparedRecs.length === 0">
                                Belum ada laptop yang dipilih.
                            </template>
                            <template v-else>
                                Baru {{ comparedRecs.length }} laptop dipilih.
                            </template>
                        </p>
                        <p class="text-gray-500 dark:text-gray-400 mb-6">
                            Pilih minimal 2 laptop pada menu Rekomendasi untuk mulai membandingkan.
                        </p>
                        <Button
                            v-if="recommendations.length > 0"
                            variant="primary"
                            @click="activateTab('rekomendasi', true)"
                        >
                            Pilih Laptop
                        </Button>
                    </div>
                </section>

            </div>

            <!-- Aksi -->
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-3">
                <Button :href="route('diagnostic-sessions.index')" variant="ghost">
                    Kembali ke Riwayat
                </Button>
                <Button :href="route('diagnostic-sessions.create')" variant="primary">
                    Mulai Diagnosa Baru
                </Button>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref } from 'vue';
import { route } from '@/route';
import { formatRupiah } from '@/utils/format';
import {
    COMPARE_ROW_LABELS,
    COMPARE_UNAVAILABLE,
    MAX_COMPARE,
    RESULT_TABS,
    compareCellValue,
    comparisonTabLabel,
    compareView,
    nextResultTab,
    requirementTexts as requirementTextsFromDetails,
    statusFromDetails,
    toggleCompareId,
    type MatchDetails,
    type ResultTabKey,
} from '@/utils/resultTabs';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/components/Button.vue';
import EmptyState from '@/components/EmptyState.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { collectRecommendedSpecs, hasAnyInferredSpec } from '@/utils/specRecommendation';
import type { DiagnosticSession } from '@/types/diagnostic-session';

type Recommendation = {
    id: number;
    laptop_spec_id: number;
    laptopSpec?: {
        id: number;
        brand: string;
        model: string;
        price: string;
        processor: string;
        ram_gb: number;
        storage_gb: number;
        graphics?: string | null;
        battery_wh?: number | string | null;
        weight_kg: string;
    } | null;
    match_score?: number | string | null;
    match_reason: string;
    match_details?: {
        status?: string;
        full_match?: boolean;
        requirements?: Array<{
            key?: string;
            label?: string;
            required?: string;
            actual?: string;
            passed?: boolean;
            source_label?: string;
            reason?: string;
        }>;
        met?: string[];
        unmet?: string[];
        matches?: string[];
        limitations?: string[];
        fired_rules?: string[];
    } | null;
};

const props = defineProps<{
    session: DiagnosticSession;
    // Controller selalu mengirim array (boleh kosong) — bukan opsional.
    recommendations: Recommendation[];
    hasFullMatch?: boolean;
    isCompromise?: boolean;
}>();

// ---------------------------------------------------------------
// Menu internal halaman (sidebar, state frontend tanpa route baru)
// ---------------------------------------------------------------

type TabKey = ResultTabKey;

const tabs = RESULT_TABS;

const activeTab = ref<TabKey>('ringkasan');
const tabButtons = ref<Array<HTMLButtonElement | null>>([]);
const activePanel = ref<HTMLElement | null>(null);

const setTabButton = (el: unknown, index: number) => {
    tabButtons.value[index] = el as HTMLButtonElement | null;
};

/** Label menu perbandingan menyertakan jumlah pilihan (n/3). */
const tabLabel = (key: TabKey): string => {
    if (key === 'perbandingan') {
        return comparisonTabLabel(compareIds.value.length, maxCompare);
    }
    return tabs.find((tab) => tab.key === key)?.label ?? key;
};

const activateTab = (key: TabKey, focusPanel = false) => {
    activeTab.value = key;
    if (focusPanel) {
        nextTick(() => activePanel.value?.focus());
    }
};

/** Perilaku keyboard tablist (roving tabindex): panah, Home, End. */
const onTabKeydown = (event: KeyboardEvent) => {
    const nextKey = nextResultTab(activeTab.value, event.key);
    if (nextKey === null) return;

    event.preventDefault();
    const nextIndex = tabs.findIndex((tab) => tab.key === nextKey);
    activeTab.value = nextKey;
    nextTick(() => tabButtons.value[nextIndex]?.focus());
};

// ---------------------------------------------------------------
// Perbandingan (murni client-side, state lintas tab)
// ---------------------------------------------------------------

const maxCompare = MAX_COMPARE;
const compareIds = ref<number[]>([]);
const announce = ref('');
let announceTimer: ReturnType<typeof setTimeout> | null = null;

const unavailable = COMPARE_UNAVAILABLE;

const recLabel = (recommendation: Recommendation): string =>
    recommendation.laptopSpec
        ? `${recommendation.laptopSpec.brand} ${recommendation.laptopSpec.model}`
        : `Laptop #${recommendation.laptop_spec_id}`;

const comparedRecs = computed(() =>
    compareIds.value
        .map((id) => props.recommendations.find((rec) => rec.id === id))
        .filter((rec): rec is Recommendation => rec !== undefined)
);

/** Mode tampilan panel perbandingan (empty / single / table). */
const compareState = computed(() => compareView(comparedRecs.value.length));

const setAnnounce = (message: string) => {
    announce.value = message;
    if (announceTimer !== null) clearTimeout(announceTimer);
    announceTimer = setTimeout(() => {
        announce.value = '';
        announceTimer = null;
    }, 4000);
};

onUnmounted(() => {
    if (announceTimer !== null) clearTimeout(announceTimer);
});

const toggleCompare = (id: number) => {
    const result = toggleCompareId(compareIds.value, id, maxCompare);
    compareIds.value = result.ids;
    if (result.added) {
        const rec = props.recommendations.find((item) => item.id === id);
        setAnnounce(rec ? `${recLabel(rec)} ditambahkan ke perbandingan.` : 'Ditambahkan ke perbandingan.');
    }
};

// ---------------------------------------------------------------
// Data rekomendasi & evaluasi aturan
// ---------------------------------------------------------------

const recommendationStatus = (recommendation: Recommendation): string =>
    statusFromDetails(recommendation.match_details as MatchDetails | null | undefined);

const fullMatchRecs = computed(() =>
    props.recommendations.filter((rec) => recommendationStatus(rec) === 'sesuai')
);

const alternativeRecs = computed(() =>
    props.recommendations.filter((rec) => recommendationStatus(rec) !== 'sesuai')
);

const groups = computed(() => [
    {
        key: 'sesuai',
        title: 'Contoh Laptop yang Sesuai',
        badge: 'Contoh sesuai',
        description: 'Seluruh persyaratan yang dievaluasi lolos untuk kandidat ini.',
        recs: fullMatchRecs.value,
    },
    {
        key: 'alternatif',
        title: 'Contoh Laptop Alternatif dengan Kompromi',
        badge: 'Alternatif',
        description: 'Ada persyaratan yang belum terpenuhi — detailnya tercantum per kandidat.',
        recs: alternativeRecs.value,
    },
]);

/** Keterbatasan basis pengetahuan (unik) dari seluruh kandidat. */
const knowledgeLimitations = computed(() => {
    const all = props.recommendations.flatMap((rec) => rec.match_details?.limitations ?? []);
    return Array.from(new Set(all));
});

/** Data baru: struktur requirements dari evaluasi aturan. */
const hasStructuredRequirements = (recommendation: Recommendation): boolean =>
    Array.isArray(recommendation.match_details?.requirements)
    && (recommendation.match_details?.requirements?.length ?? 0) > 0;

const recommendationRequirements = (recommendation: Recommendation): NonNullable<Recommendation['match_details']>['requirements'] =>
    recommendation.match_details?.requirements ?? [];

const requirementTexts = (recommendation: Recommendation, passed: boolean): string[] =>
    requirementTextsFromDetails(recommendation.match_details as MatchDetails | null | undefined, passed);

const passedRequirements = (recommendation: Recommendation): string[] => requirementTexts(recommendation, true);

const unmetRequirements = (recommendation: Recommendation): string[] => requirementTexts(recommendation, false);

const recommendationLimitations = (recommendation: Recommendation): string[] =>
    recommendation.match_details?.limitations ?? [];

const firedRules = (recommendation: Recommendation): string[] =>
    recommendation.match_details?.fired_rules ?? [];

/** Baris tabel perbandingan: label + pembaca nilai per kandidat. */
const compareRows: Array<{ label: string; value: (rec: Recommendation) => string }> =
    COMPARE_ROW_LABELS.map((label) => ({
        label,
        value: (rec: Recommendation) =>
            compareCellValue(label, rec.laptopSpec ?? null, (price) => formatRupiah(price)),
    }));

const formatFactValue = (key: string): string | null => {
    if (!props.session.input_facts) return null;
    const facts = props.session.input_facts as Record<string, any>;
    const value = facts[key];

    // Multi-select (application / secondary_needs) dapat berupa array;
    // tampilkan sebagai daftar yang dipisah koma, bukan representasi mentah.
    if (Array.isArray(value)) {
        return value.length === 0 ? null : value.join(', ');
    }

    return value ?? null;
};

/** Spesifikasi rekomendasi dari inferensi Forward Chaining (final_facts rec_*). */
const recommendedSpecs = computed(() => {
    const finalFacts = props.session.inference_result?.final_facts as
        | Record<string, any>
        | undefined;
    return collectRecommendedSpecs(finalFacts);
});

// Format budget_range mentah ("< 10000000", "10000000 - 15000000", "> 15000000")
// menjadi label Rupiah yang mudah dibaca.
const formatBudget = (raw: string | null): string => {
    if (!raw) return 'Tidak tersedia';
    const trimmed = raw.trim();
    if (trimmed.startsWith('<')) {
        return `< ${formatRupiah(trimmed.slice(1).trim())}`;
    }
    if (trimmed.startsWith('>')) {
        return `> ${formatRupiah(trimmed.slice(1).trim())}`;
    }
    const parts = trimmed.split('-').map((p) => p.trim()).filter(Boolean);
    if (parts.length === 2) {
        return `${formatRupiah(parts[0])} - ${formatRupiah(parts[1])}`;
    }
    return trimmed;
};
</script>
