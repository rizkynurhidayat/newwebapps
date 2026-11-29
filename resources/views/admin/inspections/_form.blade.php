@php
    $isEdit = isset($inspection) && $inspection !== null;
    $activeBatch = $selectedBatch ?? $defaultBatch;
    $activeProduct = $singleProduct ?? $activeBatch?->product;

    $defaultYear = $isEdit
        ? ($inspection->inspection_year ?? $inspection->inspection_time?->year ?? now()->year)
        : now()->year;
    $defaultMonth = $isEdit
        ? ($inspection->inspection_month ?? $inspection->inspection_time?->month ?? now()->month)
        : now()->month;
    $defaultWeek = $isEdit
        ? ($inspection->inspection_week ?? ($inspection->inspection_time ? min(4, (int) ceil($inspection->inspection_time->day / 7)) : 1))
        : min(4, (int) ceil(now()->day / 7));

    $selectedYear = (int) old('inspection_year', $defaultYear);
    $selectedMonth = (int) old('inspection_month', $defaultMonth);
    $selectedWeek = (int) old('inspection_week', $defaultWeek);
    $minYear = min(now()->year - 1, $selectedYear);
    $maxYear = max(now()->year + 1, $selectedYear);

    $defaultSampleSize = $isEdit ? $inspection->sample_size_inspected : 100;
    $defaultDefectiveUnits = $isEdit ? $inspection->defective_units_qty : 0;
    $defaultNotes = $isEdit ? $inspection->notes : '';

    $initialDefects = [];
    if (old('defects') !== null) {
        $initialDefects = collect(old('defects'))->values()->map(fn ($row, $idx) => [
            '_uid' => $idx + 1,
            'defect_type_id' => (string) ($row['defect_type_id'] ?? ''),
            'defect_qty' => (int) ($row['defect_qty'] ?? 1),
            'root_cause_category' => (string) ($row['root_cause_category'] ?? 'machine'),
            'root_cause_notes' => (string) ($row['root_cause_notes'] ?? ''),
        ])->all();
    } elseif ($isEdit) {
        $initialDefects = $inspection->inspectionDefects->values()->map(fn ($d, $idx) => [
            '_uid' => $idx + 1,
            'defect_type_id' => (string) $d->defect_type_id,
            'defect_qty' => (int) $d->defect_qty,
            'root_cause_category' => (string) ($d->root_cause_category?->value ?? 'machine'),
            'root_cause_notes' => (string) ($d->root_cause_notes ?? ''),
        ])->all();
    }

    $isBatchCompleted = $isEdit && $activeBatch?->status === \App\Enums\BatchStatus::Completed;
    $completeBatchChecked = $errors->any() ? (bool) old('complete_batch') : $isBatchCompleted;
    $displayInspectionNumber = $isEdit ? $inspection->inspection_number : ($nextInspectionNumber ?? '');
@endphp

<!-- Real-time Six Sigma Live Metric Preview Card -->
<div class="bg-gradient-to-r from-slate-900 to-slate-800 rounded-2xl p-4 sm:p-5 text-white shadow-lg border border-slate-700">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-700/80 pb-3 mb-4">
        <div class="flex items-center space-x-2 min-w-0">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping shrink-0"></span>
            <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-emerald-400">Six Sigma Engine Preview (Real-Time)</span>
        </div>
        <span class="text-xs font-mono text-slate-400">{{ $displayInspectionNumber }}</span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 sm:gap-4 text-center">
        <div class="p-3 bg-slate-800/60 rounded-xl border border-slate-700/50">
            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Total Cacat (D)</span>
            <span class="text-xl font-extrabold text-white mt-1 block font-mono" x-text="totalDefectsCount">0</span>
            <span class="text-[10px] text-slate-400">titik cacat</span>
        </div>

        <div class="p-3 bg-slate-800/60 rounded-xl border border-slate-700/50">
            <span class="text-[10px] text-slate-400 uppercase font-semibold block">DPU (Defects/Unit)</span>
            <span class="text-xl font-extrabold text-white mt-1 block font-mono" x-text="calculatedDpu">0.00</span>
            <span class="text-[10px] text-slate-400">D / N</span>
        </div>

        <div class="p-3 bg-slate-800/60 rounded-xl border border-slate-700/50">
            <span class="text-[10px] text-slate-400 uppercase font-semibold block">DPMO</span>
            <span class="text-xl font-extrabold text-purple-300 mt-1 block font-mono" x-text="calculatedDpmo">0</span>
            <span class="text-[10px] text-slate-400">Per 1 Juta Peluang</span>
        </div>

        <div class="p-3 bg-slate-800/60 rounded-xl border border-slate-700/50">
            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Process Yield</span>
            <span class="text-xl font-extrabold text-emerald-400 mt-1 block font-mono" x-text="calculatedYield + '%'">100%</span>
            <span class="text-[10px] text-slate-400">Unit Lulus / N</span>
        </div>

        <div class="col-span-2 sm:col-span-1 p-3 bg-slate-800/60 rounded-xl border border-slate-700/50" :title="'Formula: NORMSINV(1 - DPO) + 1.5 = ' + calculatedSigmaExact + 'σ'">
            <span class="text-[10px] text-slate-400 uppercase font-semibold block">Sigma Level</span>
            <div class="flex items-center justify-center space-x-1 mt-1">
                <span class="text-2xl font-black text-amber-400 font-mono" x-text="calculatedSigma">6.00</span>
                <span class="text-xs font-bold text-amber-300">&sigma;</span>
            </div>
            <div class="text-[9px] font-mono text-slate-400 mt-0.5" x-show="calculatedSigmaExact !== '6.0000'" x-text="'(' + calculatedSigmaExact + 'σ)'"></div>
            <span class="text-[10px] font-semibold block mt-0.5" :class="calculatedSigma >= 4.0 ? 'text-emerald-400' : (calculatedSigma >= 3.0 ? 'text-amber-400' : 'text-rose-400')" x-text="calculatedSigma >= 4.0 ? 'Kualitas Prima' : (calculatedSigma >= 3.0 ? 'Perlu Perhatian' : 'Kritis / Reject')"></span>
        </div>
    </div>
</div>

<!-- Main Inspection Input / Edit Form -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-6">
    <form action="{{ $formAction }}" method="POST" class="space-y-6">
        @csrf
        @if(strtoupper($formMethod) !== 'POST')
            @method($formMethod)
        @endif

        <!-- Hidden inputs untuk batch dan tahap pemeriksaan otomatis (Konteks 1 Produk) -->
        <input type="hidden" name="production_batch_id" value="{{ old('production_batch_id', $activeBatch?->id ?? ($isEdit ? $inspection->production_batch_id : 1)) }}">
        <input type="hidden" name="inspection_stage" value="{{ old('inspection_stage', $isEdit ? ($inspection->inspection_stage?->value ?? 'in_process') : 'in_process') }}">

        <!-- Banner Identitas Produk Tunggal Pabrik -->
        <div class="p-4 bg-emerald-50/80 border border-emerald-200/90 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start sm:items-center space-x-3 min-w-0">
                <div class="p-2.5 bg-emerald-600 text-white rounded-lg shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-950">Produk Manufaktur: {{ $activeProduct->name ?? 'Komponen Tunggal Pabrik' }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-200 text-emerald-900 font-mono shrink-0">1 Jenis Produk</span>
                    </div>
                    <p class="text-xs text-emerald-800 mt-1 break-words">
                        Part No: <span class="font-mono font-semibold">{{ $activeProduct->part_number ?? 'BSL-7110-RH' }}</span> &bull;
                        Standar Peluang Cacat (CTQ): <span class="font-semibold">{{ $activeProduct->defect_opportunities_per_unit ?? 5 }} Titik Kritis</span>
                        @if($activeBatch)
                            &bull; Lot: <span class="font-mono text-slate-600">{{ $activeBatch->batch_number }}</span>
                        @endif
                    </p>
                </div>
            </div>
            <div class="text-[11px] text-emerald-700 font-medium bg-white/80 px-3 py-1.5 rounded-lg border border-emerald-200/70 self-start sm:self-auto shrink-0">
                {{ $isEdit ? 'Mode Ubah Data QC (' . $inspection->inspection_number . ')' : 'Mode Input Cepat QC (Auto-Lot)' }}
            </div>
        </div>

        <!-- Section 2: Sampling Parameters & Inspection Period -->
        <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ukuran Sampel Diperiksa (N) <span class="text-rose-500">*</span></label>
                    <input type="number" name="sample_size_inspected" x-model.number="sampleSize" @input="recalculate()" min="1" required
                           class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-white">
                    <span class="text-[10px] text-slate-400 mt-1 block">Total unit sampel fisik yang diuji</span>
                    @error('sample_size_inspected') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Unit Ditemukan Cacat <span class="text-rose-500">*</span></label>
                    <input type="number" name="defective_units_qty" x-model.number="defectiveUnits" @input="recalculate()" min="0" :max="sampleSize" required
                           class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-white">
                    <span class="text-[10px] text-slate-400 mt-1 block">Jumlah unit fisik yang tidak lolos QC</span>
                    @error('defective_units_qty') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                </div>
            </div>

            <!-- Waktu Pemeriksaan: Bulan & Minggu (1-4) -->
            <div class="border-t border-slate-200/60 pt-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-3">
                    <label class="block text-xs font-bold text-slate-800 uppercase tracking-wider">
                        Waktu Pemeriksaan (Periode QC) <span class="text-rose-500">*</span>
                    </label>
                    <span class="text-[11px] text-slate-400">Pilih bulan dan minggu pelaksanaan inspeksi</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tahun <span class="text-rose-500">*</span></label>
                        <select name="inspection_year" class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-white" required>
                            @foreach(range($minYear, $maxYear) as $yr)
                                <option value="{{ $yr }}" {{ $selectedYear === $yr ? 'selected' : '' }}>
                                    {{ $yr }}
                                </option>
                            @endforeach
                        </select>
                        @error('inspection_year') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Bulan Pemeriksaan <span class="text-rose-500">*</span></label>
                        <select name="inspection_month" class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-white" required>
                            @php
                                $monthList = [
                                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                ];
                            @endphp
                            @foreach($monthList as $mNum => $mName)
                                <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>
                                    {{ $mName }}
                                </option>
                            @endforeach
                        </select>
                        @error('inspection_month') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Pilihan Minggu Keberapa (1-4) <span class="text-rose-500">*</span></label>
                        <select name="inspection_week" class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-white" required>
                            <option value="1" {{ $selectedWeek === 1 ? 'selected' : '' }}>Minggu ke-1 (Hari 1 - 7)</option>
                            <option value="2" {{ $selectedWeek === 2 ? 'selected' : '' }}>Minggu ke-2 (Hari 8 - 14)</option>
                            <option value="3" {{ $selectedWeek === 3 ? 'selected' : '' }}>Minggu ke-3 (Hari 15 - 21)</option>
                            <option value="4" {{ $selectedWeek === 4 ? 'selected' : '' }}>Minggu ke-4 (Hari 22 - 28/31)</option>
                        </select>
                        @error('inspection_week') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3: Itemized Defect Breakdown (Detail Cacat) -->
        <div class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">Daftar Rincian Cacat Fisik Ditemukan</h2>
                    <p class="text-[11px] text-slate-500">Catat setiap jenis cacat spesifik dan analisis faktor Ishikawa (5M+1E).</p>
                </div>
                <button type="button" @click="addDefectRow()" class="inline-flex items-center justify-center w-full sm:w-auto px-3 py-2 sm:py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-xs font-semibold rounded-lg transition-colors shrink-0">
                    + Tambah Baris Cacat
                </button>
            </div>

            @if($errors->has('defects') || $errors->has('defects.*'))
                <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-700">
                    Periksa kembali isian baris rincian cacat (jenis cacat, jumlah minimal 1, dan kategori 5M+1E wajib diisi).
                </div>
            @endif

            <div class="space-y-3">
                <template x-for="(defect, index) in defectRows" :key="defect._uid">
                    <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Cacat</label>
                            <select :name="`defects[${index}][defect_type_id]`" x-model="defect.defect_type_id" class="w-full text-xs rounded-lg border-slate-200 bg-white" required>
                                <option value="">-- Pilih Jenis Cacat --</option>
                                @foreach($defectTypes as $dt)
                                    <option value="{{ $dt->id }}">{{ $dt->code }} - {{ $dt->name }} ({{ ucfirst($dt->severity->value) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Jumlah (Qty)</label>
                            <input type="number" :name="`defects[${index}][defect_qty]`" x-model.number="defect.defect_qty" @input="recalculate()" min="1" class="w-full text-xs rounded-lg border-slate-200 bg-white" required>
                        </div>

                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Kategori 5M+1E</label>
                            <select :name="`defects[${index}][root_cause_category]`" x-model="defect.root_cause_category" class="w-full text-xs rounded-lg border-slate-200 bg-white" required>
                                <option value="machine">Machine (Mesin)</option>
                                <option value="man">Man (Operator)</option>
                                <option value="method">Method (Metode)</option>
                                <option value="material">Material (Bahan)</option>
                                <option value="measurement">Measurement (Alat Ukur)</option>
                                <option value="environment">Environment (Lingkungan)</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Catatan</label>
                            <input type="text" :name="`defects[${index}][root_cause_notes]`" x-model="defect.root_cause_notes" placeholder="Lokasi goresan, dll" class="w-full text-xs rounded-lg border-slate-200 bg-white">
                        </div>

                        <div class="sm:col-span-1 pt-1 sm:pt-6 flex justify-end sm:block sm:text-right">
                            <button type="button" @click="removeDefectRow(index)" title="Hapus baris cacat" class="inline-flex items-center px-2.5 py-1.5 sm:p-1.5 text-rose-600 hover:text-rose-700 bg-rose-50/70 sm:bg-transparent hover:bg-rose-50 rounded-lg border border-rose-200 sm:border-transparent">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                <span class="sm:hidden ml-1.5 text-xs font-semibold">Hapus Baris</span>
                            </button>
                        </div>
                    </div>
                </template>

                <div x-show="defectRows.length === 0" class="p-4 border border-dashed border-slate-200 rounded-lg text-center text-xs text-slate-400">
                    Tidak ada cacat yang dilaporkan. Klik tombol <span class="font-semibold text-emerald-600">+ Tambah Baris Cacat</span> jika menemukan cacat fisik pada sampel.
                </div>
            </div>
        </div>

        <!-- Notes & Batch Completion Checkbox -->
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pemeriksaan Tambahan</label>
            <textarea name="notes" rows="2" class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500" placeholder="Kondisi pengujian, instrumen uji yang dipakai...">{{ old('notes', $defaultNotes) }}</textarea>
            @error('notes') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
        </div>

        <div class="flex items-start sm:items-center space-x-2 pt-2">
            <input type="checkbox" name="complete_batch" value="1" id="complete_batch" {{ $completeBatchChecked ? 'checked' : '' }} class="mt-0.5 sm:mt-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 shrink-0">
            <label for="complete_batch" class="text-xs text-slate-700 font-medium">Tandai lot produksi ini telah selesai (*Batch Completed*)</label>
        </div>

        <div class="pt-4 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
            <a href="{{ $cancelRoute }}" class="inline-flex items-center justify-center w-full sm:w-auto px-4 py-2.5 sm:py-2 text-xs font-medium text-slate-600 hover:text-slate-800 border border-slate-200 sm:border-transparent rounded-lg">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center w-full sm:w-auto px-5 py-2.5 sm:py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                {{ $submitLabel }}
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
function inspectionForm() {
    const initialRows = @js($initialDefects);
    let nextUid = initialRows.reduce((max, row) => Math.max(max, Number(row._uid) || 0), 0) + 1;

    return {
        selectedBatchId: @js((string) old('production_batch_id', $activeBatch?->id ?? '')),
        opportunitiesPerUnit: {{ (int) ($activeProduct->defect_opportunities_per_unit ?? 5) }},
        sampleSize: {{ (int) old('sample_size_inspected', $defaultSampleSize) }},
        defectiveUnits: {{ (int) old('defective_units_qty', $defaultDefectiveUnits) }},
        defectRows: initialRows,

        totalDefectsCount: 0,
        calculatedDpu: '0.0000',
        calculatedDpmo: '0.00',
        calculatedYield: '100.0',
        calculatedSigma: '6.00',
        calculatedSigmaExact: '6.0000',

        init() {
            this.updateBatchInfo();
            this.recalculate();
        },

        updateBatchInfo() {
            const selectEl = document.querySelector('select[name="production_batch_id"]');
            if (selectEl && selectEl.selectedIndex >= 0) {
                const opt = selectEl.options[selectEl.selectedIndex];
                if (opt && opt.dataset.opportunities) {
                    this.opportunitiesPerUnit = parseInt(opt.dataset.opportunities) || 5;
                }
            }
            this.recalculate();
        },

        addDefectRow() {
            this.defectRows.push({
                _uid: nextUid++,
                defect_type_id: '',
                defect_qty: 1,
                root_cause_category: 'machine',
                root_cause_notes: ''
            });
            if (this.defectiveUnits === 0) {
                this.defectiveUnits = 1;
            }
            this.recalculate();
        },

        removeDefectRow(index) {
            this.defectRows.splice(index, 1);
            this.recalculate();
        },

        recalculate() {
            const n = Math.max(1, this.sampleSize || 1);
            const passed = Math.max(0, n - (this.defectiveUnits || 0));

            let d = 0;
            if (this.defectRows.length > 0) {
                d = this.defectRows.reduce((acc, row) => acc + (parseInt(row.defect_qty) || 0), 0);
            } else {
                d = this.defectiveUnits || 0;
            }
            this.totalDefectsCount = d;

            const dpu = d / n;
            this.calculatedDpu = dpu.toFixed(4);

            const y = (passed / n) * 100;
            this.calculatedYield = y.toFixed(1);

            const o = Math.max(1, this.opportunitiesPerUnit || 5);
            const dpo = d / (n * o);
            const dpmo = dpo * 1000000;
            this.calculatedDpmo = Math.round(dpmo).toLocaleString('id-ID');

            if (dpmo <= 0 || d === 0) {
                this.calculatedSigma = '6.00';
                this.calculatedSigmaExact = '6.0000';
            } else if (dpo >= 0.999999) {
                this.calculatedSigma = '0.00';
                this.calculatedSigmaExact = '0.0000';
            } else {
                const p = 1.0 - dpo;
                const z = this.invNorm(p);
                const sigma = Math.max(0, Math.min(6.0, z + 1.5));
                this.calculatedSigma = sigma.toFixed(2);
                this.calculatedSigmaExact = sigma.toFixed(4);
            }
        },

        invNorm(p) {
            if (p <= 0) return -6;
            if (p >= 1) return 6;

            const a = [
                -3.969683028665376e+01,
                2.209460984245205e+02,
                -2.759285104469687e+02,
                1.383577518672690e+02,
                -3.066479806614716e+01,
                2.506628277459239e+00
            ];
            const b = [
                -5.447609879822406e+01,
                1.615858368580409e+02,
                -1.556989798598866e+02,
                6.680131188771972e+01,
                -1.328068155288572e+01
            ];
            const c = [
                -7.784894002430293e-03,
                -3.223964580411365e-01,
                -2.400758277161838e+00,
                -2.549732539343734e+00,
                4.374664141464968e+00,
                2.938163982698783e+00
            ];
            const d = [
                7.784695709041462e-03,
                3.224671290700398e-01,
                2.445134137142996e+00,
                3.754408661907416e+00
            ];

            const pLow = 0.02425;
            const pHigh = 1.0 - pLow;

            if (p < pLow) {
                const q = Math.sqrt(-2.0 * Math.log(p));
                return (((((c[0] * q + c[1]) * q + c[2]) * q + c[3]) * q + c[4]) * q + c[5]) /
                    ((((d[0] * q + d[1]) * q + d[2]) * q + d[3]) * q + 1.0);
            }

            if (p <= pHigh) {
                const q = p - 0.5;
                const r = q * q;
                return (((((a[0] * r + a[1]) * r + a[2]) * r + a[3]) * r + a[4]) * r + a[5]) * q /
                    (((((b[0] * r + b[1]) * r + b[2]) * r + b[3]) * r + b[4]) * r + 1.0);
            }

            const q = Math.sqrt(-2.0 * Math.log(1.0 - p));
            return -(((((c[0] * q + c[1]) * q + c[2]) * q + c[3]) * q + c[4]) * q + c[5]) /
                ((((d[0] * q + d[1]) * q + d[2]) * q + d[3]) * q + 1.0);
        }
    };
}
</script>
@endpush
