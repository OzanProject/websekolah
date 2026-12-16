@extends('layouts.app')

@php
    $profile = $schoolProfile ?? \App\Models\SchoolProfile::first();
    $ppdbActive = $profile?->ppdb_active ?? false;
    $ppdbTitle = $profile?->ppdb_title ?: 'Formulir Pendaftaran PPDB';
    $ppdbYear = $profile?->ppdb_year ?: 'Tahun Ajaran ' . now()->year . '/' . (now()->year + 1);
    $ppdbDesc = $profile?->ppdb_description ?? '';
    $isEditing = isset($ppdb_status) && $ppdb_status === 'ditolak' && !empty($ppdb_nomor);
    $ppdbReqs = $ppdb_requirements ?? [];
    $initialTab = (session('error_cek') || (!empty($check_result) && !$errors->any())) ? 'cek' : 'form';
@endphp

@section('title', $ppdbTitle)
@section('og_title', $ppdbTitle . ' - ' . $ppdbYear)
@section('og_description', \Illuminate\Support\Str::limit(strip_tags($ppdbDesc ?: 'Formulir pendaftaran peserta didik baru online ' . ($globalSchoolName ?? 'Sekolah') . ' ' . $ppdbYear . '.'), 160))

@section('content')
<div class="pt-20 pb-16 bg-slate-50 min-h-screen">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            {{-- Header --}}
            <div class="bg-gradient-to-br from-[#0F172A] via-[#1E3A8A] to-[#1D4ED8] px-6 sm:px-10 py-10 text-white text-center relative overflow-hidden">
                <div class="relative z-10">
                    @if($ppdbActive)
                        <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-semibold bg-emerald-400/20 text-emerald-100 border border-emerald-300/30 mb-4">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            Pendaftaran Dibuka
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-semibold bg-red-400/20 text-red-100 border border-red-300/30 mb-4">
                            <span class="w-2 h-2 rounded-full bg-red-400"></span>
                            Pendaftaran Ditutup
                        </span>
                    @endif
                    <h1 class="text-2xl sm:text-3xl font-bold mb-2 leading-tight">{{ $ppdbTitle }}</h1>
                    <p class="text-blue-100 text-sm sm:text-base">{{ $ppdbYear }}</p>
                </div>
            </div>

            <div class="p-6 sm:p-8" x-data="{ activeTab: '{{ $initialTab }}' }">

                {{-- Accessible Tabs --}}
                <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl mb-8 print:hidden" role="tablist" aria-label="Menu Pendaftaran PPDB">
                    <button type="button"
                            role="tab"
                            :aria-selected="(activeTab === 'form').toString()"
                            @click="activeTab = 'form'"
                            :class="activeTab === 'form' ? 'bg-white text-[#1E3A8A] shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="flex items-center justify-center gap-2 py-3 px-4 rounded-lg font-semibold text-sm sm:text-base transition-all">
                        <x-lucide-file-text class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Formulir</span>
                    </button>
                    <button type="button"
                            role="tab"
                            :aria-selected="(activeTab === 'cek').toString()"
                            @click="activeTab = 'cek'"
                            :class="activeTab === 'cek' ? 'bg-white text-[#1E3A8A] shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="flex items-center justify-center gap-2 py-3 px-4 rounded-lg font-semibold text-sm sm:text-base transition-all">
                        <x-lucide-search class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Cek Status</span>
                    </button>
                </div>

                {{-- TAB: CEK STATUS --}}
                <div x-show="activeTab === 'cek'" x-transition.opacity.duration.200ms x-cloak>
                    <div class="max-w-xl mx-auto">
                        <div class="text-center mb-6">
                            <h2 class="text-xl font-bold text-slate-800 mb-1">Lacak Status Pendaftaran</h2>
                            <p class="text-sm text-slate-500">Masukkan nomor pendaftaran yang Anda terima setelah mengisi formulir.</p>
                        </div>

                        <form action="{{ route('ppdb.check-status') }}" method="POST" class="mb-8">
                            @csrf
                            <label for="cek_nomor" class="sr-only">Nomor Pendaftaran</label>
                            <div class="flex flex-col sm:flex-row gap-3">
                                <input type="text"
                                       id="cek_nomor"
                                       name="nomor"
                                       value="{{ old('nomor', $ppdb_nomor ?? '') }}"
                                       placeholder="Contoh: PPDB-{{ now()->year }}-0001"
                                       autocomplete="off"
                                       required
                                       class="flex-1 h-12 px-4 rounded-xl border border-slate-300 text-slate-800 uppercase placeholder:normal-case focus:outline-none focus:ring-2 focus:ring-[#1E3A8A] focus:border-transparent">
                                <button type="submit" class="h-12 inline-flex items-center justify-center gap-2 bg-[#1E3A8A] hover:bg-blue-800 text-white font-semibold px-6 rounded-xl transition shadow-sm">
                                    <x-lucide-search class="w-4 h-4" aria-hidden="true" />
                                    <span>Cek Status</span>
                                </button>
                            </div>
                            @if(session('error_cek'))
                                <div class="mt-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex items-start gap-2" role="alert">
                                    <x-lucide-alert-triangle class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                                    <span>{{ session('error_cek') }}</span>
                                </div>
                            @endif
                            @error('nomor')
                                <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                            @enderror
                        </form>

                        @if(!empty($check_result))
                            <div class="bg-slate-50 rounded-2xl border border-slate-200 p-6 shadow-sm">
                                <div class="text-center mb-5">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nomor Pendaftaran</p>
                                    <p class="text-xl font-mono font-bold text-slate-900 mb-4">{{ $ppdb_nomor }}</p>

                                    @if($ppdb_status === 'diterima')
                                        <div class="inline-flex items-center justify-center gap-2 bg-emerald-100 text-emerald-800 px-5 py-2.5 rounded-full border border-emerald-200">
                                            <x-lucide-check-circle class="w-5 h-5 shrink-0" aria-hidden="true" />
                                            <span class="text-base sm:text-lg font-bold">Selamat! Anda Diterima</span>
                                        </div>
                                    @elseif($ppdb_status === 'ditolak')
                                        <div class="inline-flex items-center justify-center gap-2 bg-red-100 text-red-800 px-5 py-2.5 rounded-full border border-red-200">
                                            <x-lucide-x-circle class="w-5 h-5 shrink-0" aria-hidden="true" />
                                            <span class="text-base sm:text-lg font-bold">Perlu Perbaikan / Ditolak</span>
                                        </div>
                                    @else
                                        <div class="inline-flex items-center justify-center gap-2 bg-amber-100 text-amber-900 px-5 py-2.5 rounded-full border border-amber-200">
                                            <x-lucide-clock class="w-5 h-5 shrink-0" aria-hidden="true" />
                                            <span class="text-base sm:text-lg font-bold">Menunggu Verifikasi Panitia</span>
                                        </div>
                                    @endif
                                </div>

                                @if($ppdb_status === 'ditolak' && !empty($ppdb_pesan))
                                    <div class="bg-red-50 border-l-4 border-red-500 rounded-r-lg p-4 mb-4">
                                        <p class="text-sm text-red-800 font-bold mb-1">Catatan Panitia:</p>
                                        <p class="text-sm text-red-700 leading-relaxed">{{ $ppdb_pesan }}</p>
                                    </div>
                                @elseif(!empty($ppdb_pesan))
                                    <div class="bg-blue-50 border-l-4 border-blue-500 rounded-r-lg p-4 mb-4">
                                        <p class="text-sm text-blue-800 font-bold mb-1">Informasi Tambahan:</p>
                                        <p class="text-sm text-blue-700 leading-relaxed">{{ $ppdb_pesan }}</p>
                                    </div>
                                @endif

                                @if($ppdb_status === 'ditolak' && $ppdbActive)
                                    <div class="mt-5 pt-5 border-t border-slate-200">
                                        <button type="button"
                                                @click="activeTab = 'form'"
                                                class="w-full inline-flex justify-center items-center gap-2 bg-[#1E3A8A] hover:bg-blue-800 text-white font-bold py-3 px-4 rounded-xl transition shadow-sm">
                                            <x-lucide-file-text class="w-4 h-4" aria-hidden="true" />
                                            <span>Perbaiki Data Pendaftaran</span>
                                        </button>
                                        <p class="text-xs text-slate-500 text-center mt-2">Formulir sudah terisi otomatis dengan data sebelumnya.</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- TAB: FORMULIR --}}
                <div x-show="activeTab === 'form'" x-transition.opacity.duration.200ms>
                    @if($ppdbDesc)
                        <div class="mb-6 p-4 bg-blue-50 text-blue-900 rounded-xl border border-blue-100 text-sm leading-relaxed flex items-start gap-3">
                            <x-lucide-info class="w-5 h-5 text-[#1E3A8A] shrink-0 mt-0.5" aria-hidden="true" />
                            <p>{{ $ppdbDesc }}</p>
                        </div>
                    @endif

                    @if(!$ppdbActive)
                        <div class="text-center py-10">
                            <x-lucide-x-circle class="w-16 h-16 text-red-500 mx-auto mb-4" aria-hidden="true" />
                            <h2 class="text-2xl font-bold text-slate-800 mb-2">Pendaftaran Ditutup</h2>
                            <p class="text-slate-600 max-w-md mx-auto">Mohon maaf, formulir pendaftaran PPDB saat ini sedang tidak menerima pendaftaran baru. Jika Anda sudah mendaftar, silakan cek status kelulusan.</p>
                            <div class="mt-6 flex flex-wrap justify-center gap-3">
                                <button type="button" @click="activeTab = 'cek'" class="inline-flex items-center gap-2 bg-[#1E3A8A] text-white font-semibold px-5 py-2.5 rounded-xl hover:bg-blue-800 transition">
                                    <x-lucide-search class="w-4 h-4" aria-hidden="true" />
                                    <span>Cek Status Pendaftaran</span>
                                </button>
                                <a href="/" class="inline-flex items-center gap-2 border border-slate-300 text-slate-700 font-semibold px-5 py-2.5 rounded-xl hover:bg-slate-100 transition">
                                    <x-lucide-arrow-left class="w-4 h-4" aria-hidden="true" />
                                    <span>Kembali ke Beranda</span>
                                </a>
                            </div>
                        </div>
                    @else
                        @if(session('success'))
                            <div class="mb-8 p-6 sm:p-8 bg-emerald-50 border border-emerald-200 rounded-2xl text-center"
                                 x-data="{
                                     copied: false,
                                     nomor: '{{ session('nomor_pendaftaran') }}',
                                     copyNomor() {
                                         if (navigator.clipboard && window.isSecureContext) {
                                             navigator.clipboard.writeText(this.nomor).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2500); });
                                         } else {
                                             const ta = document.createElement('textarea');
                                             ta.value = this.nomor;
                                             ta.style.position = 'fixed';
                                             ta.style.opacity = '0';
                                             document.body.appendChild(ta);
                                             ta.select();
                                             try { document.execCommand('copy'); this.copied = true; setTimeout(() => this.copied = false, 2500); } catch (e) {}
                                             document.body.removeChild(ta);
                                         }
                                     }
                                 }">
                                <x-lucide-check-circle class="w-12 h-12 text-emerald-600 mx-auto mb-3" aria-hidden="true" />
                                @if(session('is_edit'))
                                    <h2 class="text-xl font-bold text-emerald-900 mb-2">Pembaruan Data Berhasil!</h2>
                                    <p class="text-sm text-emerald-800 mb-4">Data pendaftaran Anda telah diperbarui dan status Anda kembali dalam proses verifikasi panitia.</p>
                                @else
                                    <h2 class="text-xl font-bold text-emerald-900 mb-2">Pendaftaran Berhasil!</h2>
                                    <p class="text-sm text-emerald-800 mb-4">Simpan nomor pendaftaran berikut untuk cek status dan daftar ulang:</p>
                                @endif

                                @if(session('nomor_pendaftaran'))
                                    <div class="inline-flex flex-col sm:flex-row items-center gap-3 bg-white border border-emerald-200 py-3 px-5 rounded-xl shadow-xs mb-4">
                                        <span class="text-2xl sm:text-3xl font-mono font-bold text-[#1E3A8A] tracking-wide select-all">{{ session('nomor_pendaftaran') }}</span>
                                        <button type="button"
                                                @click="copyNomor()"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition print:hidden">
                                            <x-lucide-check x-show="copied" class="w-3.5 h-3.5 text-emerald-600" aria-hidden="true" x-cloak />
                                            <x-lucide-copy x-show="!copied" class="w-3.5 h-3.5" aria-hidden="true" />
                                            <span x-text="copied ? 'Tersalin!' : 'Salin'">Salin</span>
                                        </button>
                                    </div>
                                    <div class="flex flex-wrap justify-center gap-2 mt-2 print:hidden">
                                        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 transition">
                                            <x-lucide-printer class="w-3.5 h-3.5" aria-hidden="true" />
                                            <span>Cetak Bukti</span>
                                        </button>
                                        <button type="button" @click="activeTab = 'cek'" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-[#1E3A8A] hover:bg-blue-800 text-white transition">
                                            <x-lucide-search class="w-3.5 h-3.5" aria-hidden="true" />
                                            <span>Cek Status Sekarang</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="mb-6 p-4 bg-red-50 text-red-900 rounded-xl border border-red-200" role="alert">
                                <div class="flex items-center gap-2 font-bold text-sm mb-2">
                                    <x-lucide-alert-triangle class="w-4 h-4 text-red-600 shrink-0" aria-hidden="true" />
                                    <span>Mohon periksa kembali isian berikut:</span>
                                </div>
                                <ul class="list-disc pl-5 space-y-0.5 text-sm text-red-700">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if($sections->isEmpty())
                            <div class="text-center py-10 border border-dashed border-slate-300 rounded-xl">
                                <p class="text-slate-500">Formulir pendaftaran belum dikonfigurasi oleh Administrator.</p>
                            </div>
                        @else
                            <form id="ppdbForm"
                                  action="{{ route('ppdb.store') }}"
                                  method="POST"
                                  enctype="multipart/form-data"
                                  class="space-y-8"
                                  x-data="{ submitting: false }"
                                  @submit="submitting = true">
                                @csrf

                                @if($isEditing)
                                    <input type="hidden" name="edit_nomor" value="{{ $ppdb_nomor }}">
                                    <div class="bg-blue-50 border border-blue-200 text-blue-900 px-4 py-3.5 rounded-xl flex items-start gap-3" role="alert">
                                        <x-lucide-info class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" aria-hidden="true" />
                                        <div class="text-sm">
                                            <p class="font-bold">Mode Perbaikan Data</p>
                                            <p class="text-blue-700 mt-0.5">Anda sedang memperbaiki pendaftaran bernomor <strong class="font-mono">{{ $ppdb_nomor }}</strong>. Lengkapi perbaikan sesuai catatan panitia lalu kirim ulang.</p>
                                        </div>
                                    </div>
                                @endif

                                @foreach($sections as $sectionIndex => $section)
                                    <fieldset class="space-y-4">
                                        <legend class="w-full flex items-center gap-3 border-b border-slate-200 pb-3 mb-2">
                                            <span class="w-7 h-7 rounded-full bg-[#1E3A8A] text-white text-xs font-bold inline-flex items-center justify-center shrink-0">
                                                {{ $sectionIndex + 1 }}
                                            </span>
                                            <span class="text-lg font-bold text-[#0F172A]">{{ $section->name }}</span>
                                        </legend>

                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            @foreach($section->fields as $field)
                                                @php
                                                    $fieldId = 'field_' . $field->name;
                                                    $inputName = 'fields[' . $field->name . ']';
                                                    $errorKey = 'fields.' . $field->name;
                                                    $hasErr = $errors->has($errorKey);
                                                    $oldVal = old($errorKey, $isEditing ? ($ppdb_data[$field->name] ?? '') : '');
                                                    $borderCls = $hasErr
                                                        ? 'border-red-400 focus:ring-red-500'
                                                        : 'border-slate-300 focus:ring-[#1E3A8A]';
                                                @endphp
                                                <div class="space-y-1.5 {{ $field->type === 'textarea' ? 'md:col-span-2' : '' }}">
                                                    <label for="{{ $fieldId }}" class="block text-sm font-semibold text-slate-700">
                                                        {{ $field->label }}
                                                        @if($field->is_required)
                                                            <span class="text-red-500" aria-hidden="true">*</span>
                                                        @endif
                                                    </label>

                                                    @if($field->type === 'textarea')
                                                        <textarea id="{{ $fieldId }}"
                                                                  name="{{ $inputName }}"
                                                                  {{ $field->is_required ? 'required' : '' }}
                                                                  rows="3"
                                                                  class="w-full p-3 rounded-lg border {{ $borderCls }} text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent">{{ $oldVal }}</textarea>
                                                    @elseif($field->type === 'select')
                                                        <select id="{{ $fieldId }}"
                                                                name="{{ $inputName }}"
                                                                {{ $field->is_required ? 'required' : '' }}
                                                                class="w-full h-11 px-3 rounded-lg border {{ $borderCls }} text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent bg-white">
                                                            <option value="">-- Pilih {{ $field->label }} --</option>
                                                            @if(is_array($field->options))
                                                                @foreach($field->options as $option)
                                                                    <option value="{{ $option }}" {{ $oldVal == $option ? 'selected' : '' }}>{{ $option }}</option>
                                                                @endforeach
                                                            @endif
                                                        </select>
                                                    @elseif($field->type === 'number')
                                                        <input type="text"
                                                               inputmode="numeric"
                                                               pattern="[0-9]*"
                                                               id="{{ $fieldId }}"
                                                               name="{{ $inputName }}"
                                                               {{ $field->is_required ? 'required' : '' }}
                                                               class="w-full h-11 px-3 rounded-lg border {{ $borderCls }} text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent"
                                                               value="{{ $oldVal }}">
                                                    @else
                                                        <input type="{{ $field->type }}"
                                                               id="{{ $fieldId }}"
                                                               name="{{ $inputName }}"
                                                               {{ $field->is_required ? 'required' : '' }}
                                                               class="w-full h-11 px-3 rounded-lg border {{ $borderCls }} text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent"
                                                               value="{{ $oldVal }}">
                                                    @endif

                                                    @error($errorKey)
                                                        <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                                                    @enderror

                                                    @if($field->help_text)
                                                        <p class="text-xs text-slate-500">{{ $field->help_text }}</p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach

                                @if($requirements->isNotEmpty())
                                    <fieldset class="space-y-4">
                                        <legend class="w-full flex items-center gap-3 border-b border-slate-200 pb-3 mb-2">
                                            <span class="w-7 h-7 rounded-full bg-[#1E3A8A] text-white text-xs font-bold inline-flex items-center justify-center shrink-0">
                                                {{ $sections->count() + 1 }}
                                            </span>
                                            <span class="text-lg font-bold text-[#0F172A]">Unggah Syarat Dokumen</span>
                                        </legend>

                                        <div class="bg-blue-50/60 p-4 sm:p-5 rounded-xl border border-blue-100">
                                            <p class="text-xs sm:text-sm text-slate-600 mb-4 flex items-start gap-2">
                                                <x-lucide-upload class="w-4 h-4 text-[#1E3A8A] shrink-0 mt-0.5" aria-hidden="true" />
                                                <span>Format yang didukung: <strong>PDF, JPG, PNG, WEBP</strong> (maksimal 5 MB per berkas). Foto dari kamera HP akan dikompresi otomatis agar proses kirim cepat &amp; ringan.</span>
                                            </p>

                                            <div class="space-y-3">
                                                @foreach($requirements as $req)
                                                    @php
                                                        $reqKey = 'req_' . $req->id;
                                                        $hasExistingFile = $isEditing && !empty($ppdbReqs[$req->id]['file']);
                                                    @endphp
                                                    <div class="bg-white p-4 rounded-xl border {{ $errors->has($reqKey) ? 'border-red-300' : 'border-slate-200' }}">
                                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                                            <label for="{{ $reqKey }}" class="text-sm font-semibold text-slate-800">
                                                                {{ $req->name }}
                                                                @if($req->is_required)
                                                                    <span class="text-red-500" aria-hidden="true">*</span>
                                                                @else
                                                                    <span class="text-slate-400 font-normal">(Opsional)</span>
                                                                @endif
                                                            </label>
                                                            @if($hasExistingFile)
                                                                <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                                                                    <x-lucide-check class="w-3 h-3" aria-hidden="true" />
                                                                    Berkas sebelumnya tersimpan
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <input type="file"
                                                               name="{{ $reqKey }}"
                                                               id="{{ $reqKey }}"
                                                               accept=".pdf,.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp,application/pdf"
                                                               data-preview-target="preview_{{ $req->id }}"
                                                               {{ ($req->is_required && !$isEditing) ? 'required' : '' }}
                                                               class="ppdb-file-input block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs sm:file:text-sm file:font-semibold file:bg-[#1E3A8A] file:text-white hover:file:bg-blue-800 transition cursor-pointer">

                                                        <div id="preview_{{ $req->id }}" class="mt-3 hidden rounded-lg border border-slate-200 p-2.5 bg-slate-50"></div>

                                                        @error($reqKey)
                                                            <p class="text-xs text-red-600 font-medium mt-1.5">{{ $message }}</p>
                                                        @enderror

                                                        @if($isEditing)
                                                            <p class="text-xs text-amber-700 mt-1.5">Biarkan kosong jika tidak ingin mengganti berkas yang sudah diunggah sebelumnya.</p>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </fieldset>
                                @endif

                                <div class="pt-6 border-t border-slate-200 space-y-3">
                                    <button type="submit"
                                            :disabled="submitting"
                                            :class="submitting ? 'opacity-70 cursor-not-allowed' : ''"
                                            class="w-full inline-flex items-center justify-center gap-2 bg-[#F59E0B] hover:bg-[#D97706] text-[#0F172A] font-bold py-3.5 px-6 rounded-xl transition duration-200 text-base sm:text-lg shadow-sm">
                                        <x-lucide-send class="w-5 h-5" aria-hidden="true" />
                                        <span x-text="submitting ? 'Sedang Mengirim Data...' : '{{ $isEditing ? 'Kirim Ulang Perbaikan Data' : 'Kirim Formulir Pendaftaran' }}'">
                                            {{ $isEditing ? 'Kirim Ulang Perbaikan Data' : 'Kirim Formulir Pendaftaran' }}
                                        </span>
                                    </button>
                                    <p class="text-xs text-center text-slate-500">Pastikan seluruh data bertanda <span class="text-red-500">*</span> sudah terisi benar sebelum mengirim formulir.</p>
                                </div>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const MAX_FILE_BYTES = 5 * 1024 * 1024; // 5 MB
    const MAX_IMAGE_WIDTH = 1600;

    function compressImageIfNeeded(file) {
        return new Promise((resolve) => {
            if (!file || !file.type || !file.type.startsWith('image/')) {
                return resolve({ file, compressed: false });
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = function () {
                    let width = img.width;
                    let height = img.height;
                    if (width <= MAX_IMAGE_WIDTH && file.size <= 800 * 1024) {
                        return resolve({ file, compressed: false });
                    }
                    if (width > MAX_IMAGE_WIDTH) {
                        height = Math.round((height * MAX_IMAGE_WIDTH) / width);
                        width = MAX_IMAGE_WIDTH;
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);

                    const targetMime = 'image/webp';
                    canvas.toBlob(function (blob) {
                        if (!blob || blob.size >= file.size) {
                            return resolve({ file, compressed: false });
                        }
                        const baseName = file.name.replace(/\.[^/.]+$/, '');
                        const newFile = new File([blob], baseName + '.webp', { type: targetMime });
                        resolve({ file: newFile, compressed: true });
                    }, targetMime, 0.82);
                };
                img.onerror = () => resolve({ file, compressed: false });
                img.src = ev.target.result;
            };
            reader.onerror = () => resolve({ file, compressed: false });
            reader.readAsDataURL(file);
        });
    }

    function renderError(container, message) {
        container.textContent = '';
        container.classList.remove('hidden');
        const p = document.createElement('p');
        p.className = 'text-xs sm:text-sm text-red-600 font-medium';
        p.textContent = message;
        container.appendChild(p);
    }

    document.querySelectorAll('.ppdb-file-input').forEach(function (input) {
        input.addEventListener('change', async function () {
            const previewId = input.getAttribute('data-preview-target');
            const container = document.getElementById(previewId);
            if (!container) return;

            container.textContent = '';
            const rawFile = input.files && input.files[0];
            if (!rawFile) {
                container.classList.add('hidden');
                return;
            }

            const allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
            const ext = (rawFile.name.split('.').pop() || '').toLowerCase();
            const allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
            if (!allowedMimes.includes(rawFile.type) && !allowedExts.includes(ext)) {
                input.value = '';
                renderError(container, 'Format file tidak didukung. Gunakan PDF, JPG, PNG, atau WEBP.');
                return;
            }

            const originalSizeMB = (rawFile.size / 1024 / 1024).toFixed(2);
            const result = await compressImageIfNeeded(rawFile);
            const finalFile = result.file;

            if (result.compressed && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(finalFile);
                input.files = dt.files;
            }

            if (finalFile.size > MAX_FILE_BYTES) {
                input.value = '';
                renderError(container, 'Ukuran file melebihi batas maksimal 5 MB. Silakan perkecil ukuran berkas Anda.');
                return;
            }

            container.classList.remove('hidden');
            const wrapper = document.createElement('div');
            wrapper.className = 'flex items-center justify-between gap-3';

            const left = document.createElement('div');
            left.className = 'flex items-center gap-3 min-w-0';

            if (finalFile.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.className = 'w-16 h-16 object-cover rounded-lg border border-slate-200 shrink-0';
                img.alt = 'Pratinjau berkas';
                const reader = new FileReader();
                reader.onload = (e) => { img.src = e.target.result; };
                reader.readAsDataURL(finalFile);
                left.appendChild(img);
            } else {
                const badge = document.createElement('div');
                badge.className = 'w-12 h-12 rounded-lg bg-red-100 text-red-700 font-bold text-xs flex items-center justify-center shrink-0';
                badge.textContent = 'PDF';
                left.appendChild(badge);
            }

            const meta = document.createElement('div');
            meta.className = 'min-w-0';

            const nameEl = document.createElement('p');
            nameEl.className = 'text-sm font-semibold text-slate-800 truncate';
            nameEl.textContent = finalFile.name;

            const sizeEl = document.createElement('p');
            sizeEl.className = 'text-xs text-slate-500';
            const finalSizeMB = (finalFile.size / 1024 / 1024).toFixed(2);
            sizeEl.textContent = result.compressed
                ? `${finalSizeMB} MB (dikompresi dari ${originalSizeMB} MB)`
                : `${finalSizeMB} MB`;

            meta.appendChild(nameEl);
            meta.appendChild(sizeEl);
            left.appendChild(meta);

            const clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.className = 'text-xs font-semibold text-red-600 hover:text-red-800 px-2 py-1 rounded shrink-0';
            clearBtn.textContent = 'Batal';
            clearBtn.addEventListener('click', function () {
                input.value = '';
                container.textContent = '';
                container.classList.add('hidden');
            });

            wrapper.appendChild(left);
            wrapper.appendChild(clearBtn);
            container.appendChild(wrapper);
        });
    });
})();
</script>
@endsection
