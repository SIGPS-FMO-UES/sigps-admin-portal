<!DOCTYPE html>
<html lang="es" class="h-full bg-[#F8F9FA]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificados y Documentos | Sistema de Proyección Social - UES</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-gray-900 bg-[#F8F9FA] flex flex-col lg:flex-row min-h-screen">

    <!-- BARRA LATERAL DE NAVEGACIÓN COMÚN (BLANCA) -->
    @include('layouts.sidebar', ['active' => 'certificados'])

    <!-- ================================================================= -->
    <!-- CONTENIDO PRINCIPAL: SECCIÓN CERTIFICADOS Y DOCUMENTOS -->
    <!-- ================================================================= -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">

        <!-- CABECERA: TÍTULO Y BOTÓN NUEVO -->
        <header class="bg-white border-b border-gray-200/80 px-4 sm:px-8 py-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                        Certificados y Documentos
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">
                        Control de memorias, actas de aprobación, constancias e inscripciones registradas.
                    </p>
                </div>

                <!-- Botones de Acción de Cabecera -->
                <div class="flex items-center gap-2.5">
                    <!-- Botón Configuración Gmail -->
                    <button
                        type="button"
                        id="openConfigGmailBtn"
                        class="px-3.5 py-2 sm:px-4 sm:py-2.5 @if($configCorreo && $configCorreo->password) bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 @else bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 @endif text-xs sm:text-sm font-semibold rounded-lg shadow-2xs transition-all duration-150 flex items-center gap-2 cursor-pointer"
                        title="Configuración de cuenta Gmail (Cifrado AES-256)"
                    >
                        @if($configCorreo && $configCorreo->password)
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="hidden sm:inline">Gmail:</span>
                            <span class="font-bold">{{ Str::limit($configCorreo->remitente_email, 20) }}</span>
                        @else
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                            <span>Configurar Gmail</span>
                        @endif
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </button>

                    <!-- Botón Nuevo + -->
                    <button
                        type="button"
                        id="openModalBtn"
                        class="px-5 py-2.5 bg-[#8B1D2D] hover:bg-[#721523] active:bg-[#5E101D] text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm hover:shadow-md transition-all duration-150 flex items-center gap-1.5 cursor-pointer"
                    >
                        <span>Nuevo +</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- CUERPO PRINCIPAL -->
        <main class="flex-1 p-4 sm:p-8 space-y-6">

            <!-- MENSAJES DE ESTADO FLASH (ÉXITO O ERROR) -->
            @if (session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs sm:text-sm flex items-center gap-2.5 shadow-2xs">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 rounded-xl text-red-800 text-xs sm:text-sm shadow-2xs">
                    <p class="font-bold mb-1">Por favor verifica los siguientes campos:</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- BARRA DE FILTROS (Search, Tipo, Proyecto) -->
            <form method="GET" action="{{ route('certificados.index') }}" class="bg-white rounded-2xl border border-gray-200/80 p-3 sm:p-4 shadow-2xs flex flex-col md:flex-row items-center gap-3">
                <!-- Buscador de texto -->
                <div class="relative flex-1 w-full">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search documento..."
                        class="w-full pl-9 pr-4 py-2 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:border-[#8B1D2D] focus:ring-1 focus:ring-[#8B1D2D]/30 transition-all"
                    />
                </div>

                <!-- Dropdown Tipo de Documento -->
                <div class="w-full md:w-56">
                    <select
                        name="tipo"
                        onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 focus:bg-white focus:outline-none focus:border-[#8B1D2D] focus:ring-1 focus:ring-[#8B1D2D]/30 transition-all cursor-pointer"
                    >
                        <option value="">Tipo de Documento</option>
                        @foreach ($tipos as $key => $label)
                            <option value="{{ $key }}" @selected($tipoSeleccionado === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Dropdown Proyecto Vinculado -->
                <div class="w-full md:w-64">
                    <select
                        name="id_proyecto"
                        onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 focus:bg-white focus:outline-none focus:border-[#8B1D2D] focus:ring-1 focus:ring-[#8B1D2D]/30 transition-all cursor-pointer"
                    >
                        <option value="">Proyecto Vinculado</option>
                        @foreach ($proyectos as $p)
                            <option value="{{ $p->id_proyecto }}" @selected((string)$proyectoSeleccionado === (string)$p->id_proyecto)>
                                [{{ $p->codigo_proyecto }}] {{ Str::limit($p->nombre_proyecto, 24) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($search || $tipoSeleccionado || $proyectoSeleccionado)
                    <a
                        href="{{ route('certificados.index') }}"
                        class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs font-semibold whitespace-nowrap transition-colors"
                    >
                        Limpiar
                    </a>
                @endif
            </form>

            <!-- TARJETA: LISTA DE CERTIFICADOS -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-2xs p-6 space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                    <h2 class="text-sm sm:text-base font-semibold text-gray-800">
                        Lista de Certificados y Documentos
                    </h2>
                    <span class="text-xs text-gray-400 font-medium">
                        Total en BD: {{ $documentos->total() }} registros
                    </span>
                </div>

                <!-- Tabla -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500 font-bold bg-transparent">
                                <th class="py-3 px-4 font-bold text-gray-800">ID / Código</th>
                                <th class="py-3 px-4 font-bold text-gray-800">Nombre del Documento</th>
                                <th class="py-3 px-4 font-bold text-gray-800">Tipo</th>
                                <th class="py-3 px-4 font-bold text-gray-800">Proyecto Vinculado</th>
                                <th class="py-3 px-4 font-bold text-gray-800 text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-600">
                            @forelse ($documentos as $doc)
                                <tr
                                    class="hover:bg-gray-50/70 transition-colors cursor-pointer"
                                    ondblclick="window.location.href='{{ route('certificados.show', $doc) }}'"
                                    title="Doble clic para abrir revisión documental"
                                >
                                    <!-- ID / Código -->
                                    <td class="py-3.5 px-4 font-semibold text-gray-900 whitespace-nowrap">
                                        DOC-{{ str_pad((string) $doc->id_documento, 3, '0', STR_PAD_LEFT) }}
                                    </td>

                                    <!-- Nombre -->
                                    <td class="py-3.5 px-4 font-medium text-gray-800 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-red-700 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd" />
                                            </svg>
                                            <span class="truncate max-w-xs sm:max-w-md">{{ $doc->nombre_documento }}</span>
                                        </div>
                                    </td>

                                    <!-- Tipo -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @php
                                            $tipoClasses = [
                                                'solicitud' => 'bg-blue-50 text-blue-700 border-blue-200',
                                                'inscripcion' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                                'anteproyecto' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                'mitad_proyecto' => 'bg-purple-50 text-purple-700 border-purple-200',
                                                'memoria' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'otro' => 'bg-gray-50 text-gray-700 border-gray-200',
                                            ];
                                            $badgeClass = $tipoClasses[$doc->tipo] ?? 'bg-gray-50 text-gray-700 border-gray-200';
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                            {{ $tipos[$doc->tipo] ?? ucfirst($doc->tipo) }}
                                        </span>
                                    </td>

                                    <!-- Proyecto Vinculado -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if ($doc->proyectos->isNotEmpty())
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-[#8B1D2D] border border-red-100">
                                                {{ Str::limit($doc->proyectos->first()->nombre_proyecto, 32) }}
                                            </span>
                                        @else
                                            <span class="text-gray-400 text-xs italic">
                                                Sin vincular a proyecto
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Acción: Botón con Panel Pequeño Flotante (Ver, Editar, Enviar, Borrar) -->
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="action-menu-btn px-3.5 py-1.5 bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 rounded-lg text-xs font-semibold transition-all cursor-pointer shadow-2xs hover:border-gray-300 inline-flex items-center gap-1.5"
                                            data-id="{{ $doc->id_documento }}"
                                            data-codigo="DOC-{{ str_pad((string) $doc->id_documento, 3, '0', STR_PAD_LEFT) }}"
                                            data-titulo="{{ $doc->nombre_documento }}"
                                            data-tipo-badge="{{ $tipos[$doc->tipo] ?? $doc->tipo }}"
                                            data-proyecto="{{ $doc->proyectos->isNotEmpty() ? $doc->proyectos->first()->nombre_proyecto : 'Sin proyecto vinculado' }}"
                                            data-has-file="{{ $doc->tiene_archivo_fisico ? '1' : '0' }}"
                                            data-file-name="{{ basename((string) $doc->url_documento) }}"
                                            data-nombre="{{ $doc->nombre_documento }} ({{ $tipos[$doc->tipo] ?? $doc->tipo }})"
                                            data-show-url="{{ route('certificados.show', $doc) }}"
                                            data-edit-url="{{ route('certificados.edit', $doc) }}"
                                            data-delete-url="{{ route('certificados.destroy', $doc) }}"
                                            data-email-url="{{ route('certificados.enviar-correo', $doc) }}"
                                        >
                                            <span>Acción</span>
                                            <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-gray-400 text-sm">
                                        No se encontraron certificados ni documentos registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- PAGINACIÓN INFERIOR (Formato "Pagina 01 - 02") -->
                <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-500">
                    <div>
                        <span>
                            Pagina {{ str_pad((string) $documentos->currentPage(), 2, '0', STR_PAD_LEFT) }} - {{ str_pad((string) max(1, $documentos->lastPage()), 2, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5 font-medium">
                        <a
                            href="{{ $documentos->url(1) }}"
                            class="px-2 py-1 rounded hover:bg-gray-100 @if($documentos->onFirstPage()) text-gray-300 pointer-events-none @endif"
                        >
                            &laquo;
                        </a>
                        <a
                            href="{{ $documentos->previousPageUrl() }}"
                            class="px-2 py-1 rounded hover:bg-gray-100 @if($documentos->onFirstPage()) text-gray-300 pointer-events-none @endif"
                        >
                            &lsaquo;
                        </a>

                        @for ($page = 1; $page <= min(5, $documentos->lastPage()); $page++)
                            <a
                                href="{{ $documentos->url($page) }}"
                                class="px-2.5 py-1 rounded text-xs transition-colors @if($documentos->currentPage() === $page) bg-[#8B1D2D] text-white font-bold @else hover:bg-gray-100 text-gray-600 @endif"
                            >
                                {{ $page }}
                            </a>
                        @endfor

                        <a
                            href="{{ $documentos->nextPageUrl() }}"
                            class="px-2 py-1 rounded hover:bg-gray-100 @if(!$documentos->hasMorePages()) text-gray-300 pointer-events-none @endif"
                        >
                            &rsaquo;
                        </a>
                        <a
                            href="{{ $documentos->url($documentos->lastPage()) }}"
                            class="px-2 py-1 rounded hover:bg-gray-100 @if(!$documentos->hasMorePages()) text-gray-300 pointer-events-none @endif"
                        >
                            &raquo;
                        </a>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- MODAL NUEVO CERTIFICADO -->
    <div
        id="nuevoCertificadoModal"
        class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 transition-opacity duration-200 hidden"
        role="dialog"
        aria-modal="true"
    >
        <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-gray-100 overflow-hidden transform transition-all p-6 sm:p-8">
            <button
                type="button"
                id="closeModalBtn"
                class="absolute top-5 right-5 text-gray-400 hover:text-gray-600 p-1.5 rounded-full hover:bg-gray-100 transition-colors cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-xl bg-red-50 text-[#8B1D2D] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-900 tracking-tight">
                        Registrar Nuevo Certificado o Documento
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Almacena el registro en PostgreSQL y vincula al proyecto correspondiente.
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('certificados.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="nombre_documento" class="block text-xs font-semibold text-gray-700 mb-1">
                        Nombre del Documento / Certificado <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="nombre_documento"
                        name="nombre_documento"
                        value="{{ old('nombre_documento') }}"
                        placeholder="Ej. Constancia de Finalización - Proyección Social"
                        required
                        class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8B1D2D]/20 focus:border-[#8B1D2D] transition-all"
                    />
                </div>

                <div>
                    <label for="tipo_select" class="block text-xs font-semibold text-gray-700 mb-1">
                        Tipo de Documento <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="tipo_select"
                        name="tipo"
                        required
                        class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8B1D2D]/20 focus:border-[#8B1D2D] transition-all"
                    >
                        @foreach ($tipos as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('tipo') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="id_proyecto_modal" class="block text-xs font-semibold text-gray-700 mb-1">
                        Vincular a Proyecto (Opcional)
                    </label>
                    <select
                        id="id_proyecto_modal"
                        name="id_proyecto"
                        class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8B1D2D]/20 focus:border-[#8B1D2D] transition-all"
                    >
                        <option value="">-- Sin vincular por ahora --</option>
                        @foreach ($proyectos as $p)
                            <option value="{{ $p->id_proyecto }}" @selected(old('id_proyecto') == $p->id_proyecto)>
                                [{{ $p->codigo_proyecto }}] {{ $p->nombre_proyecto }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="url_documento" class="block text-xs font-semibold text-gray-700 mb-1">
                        URL o Ubicación del Archivo <span class="text-gray-400 font-normal">(Opcional, se genera automáticamente si se omite)</span>
                    </label>
                    <input
                        type="text"
                        id="url_documento"
                        name="url_documento"
                        value="{{ old('url_documento') }}"
                        placeholder="https://sigps.ues.edu.sv/storage/certificados/archivo.pdf"
                        class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-900 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8B1D2D]/20 focus:border-[#8B1D2D] transition-all"
                    />
                </div>

                <div class="flex items-center justify-end gap-3 pt-5 border-t border-gray-100">
                    <button
                        type="button"
                        id="cancelBtn"
                        class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs sm:text-sm font-semibold rounded-xl transition-colors cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2.5 bg-[#8B1D2D] hover:bg-[#721523] active:bg-[#5E101D] text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-[#8B1D2D]/20 transition-all cursor-pointer flex items-center gap-2"
                    >
                        <span>Guardar Certificado</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- PANEL PEQUEÑO FLOTANTE DE ACCIONES (VER, EDITAR, BORRAR)          -->
    <!-- ================================================================= -->
    <div
        id="actionDropdownMenu"
        class="fixed z-50 hidden w-44 bg-white rounded-2xl shadow-xl border border-gray-200/90 py-1.5 text-xs transition-all duration-150"
        role="menu"
    >
        <!-- Opción Ver -->
        <a
            id="dropdownVerLink"
            href="#"
            class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 hover:bg-gray-50 hover:text-gray-900 transition-colors font-medium"
        >
            <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <span>Ver</span>
        </a>

        <!-- Opción Editar -->
        <a
            id="dropdownEditarLink"
            href="#"
            class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 hover:bg-gray-50 hover:text-gray-900 transition-colors font-medium"
        >
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
            <span>Editar</span>
        </a>

        <!-- Opción Enviar por Correo (Gmail) -->
        <button
            type="button"
            id="dropdownEnviarCorreoBtn"
            class="flex w-full items-center gap-2.5 px-3.5 py-2 text-indigo-700 hover:bg-indigo-50 hover:text-indigo-900 transition-colors text-left font-medium cursor-pointer"
        >
            <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            <span>Enviar por correo</span>
        </button>

        <div class="border-t border-gray-100 my-1"></div>

        <!-- Opción Borrar -->
        <button
            type="button"
            id="dropdownBorrarBtn"
            class="flex w-full items-center gap-2.5 px-3.5 py-2 text-red-600 hover:bg-red-50 transition-colors text-left font-medium cursor-pointer"
        >
            <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            <span>Borrar</span>
        </button>
    </div>

    <!-- ================================================================= -->
    <!-- MODAL CONFIRMACIÓN: BORRAR CERTIFICADO / DOCUMENTO                -->
    <!-- ================================================================= -->
    <div
        id="confirmDeleteModal"
        class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 transition-opacity duration-200 hidden"
        role="dialog"
        aria-modal="true"
    >
        <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-gray-100 p-6 sm:p-7">
            <div class="flex items-center gap-3.5 mb-4">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                        ¿Está seguro que quieres eliminar?
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Esta acción removerá el certificado y desvinculará los proyectos asociados.
                    </p>
                </div>
            </div>

            <div class="bg-gray-50 border border-gray-200/80 rounded-2xl p-3.5 mb-6">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Certificado:</p>
                <p id="deleteModalCertName" class="text-xs sm:text-sm font-bold text-gray-800 break-words"></p>
            </div>

            <form id="deleteCertForm" method="POST" action="">
                @csrf
                @method('DELETE')

                <div class="flex items-center justify-end gap-3">
                    <button
                        type="button"
                        id="cancelDeleteBtn"
                        class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2.5 bg-red-600 hover:bg-red-700 active:bg-red-800 text-white rounded-xl text-xs font-semibold transition-all shadow-sm hover:shadow-md cursor-pointer flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Sí, eliminar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- MODAL: ENVIAR CERTIFICADO / DOCUMENTO POR CORREO (GMAIL)          -->
    <!-- ================================================================= -->
    <div
        id="enviarCorreoModal"
        class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 transition-opacity duration-200 hidden"
        role="dialog"
        aria-modal="true"
    >
        <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-gray-100 p-6 sm:p-8">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                            Enviar Documento por Correo
                        </h3>
                        <p class="text-xs text-gray-500">
                            Despacho seguro vía Gmail con autenticación cifrada AES-256.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    id="closeEnviarCorreoModalBtn"
                    class="p-2 text-gray-400 hover:text-gray-600 rounded-xl hover:bg-gray-100 transition-colors cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Ficha informativa del documento a enviar -->
            <div class="bg-gray-50 border border-gray-200/80 rounded-2xl p-4 mb-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span id="modalEmailDocCodigo" class="text-[11px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-full"></span>
                        <h4 id="modalEmailDocTitulo" class="text-xs sm:text-sm font-bold text-gray-900 mt-1"></h4>
                    </div>
                    <div>
                        <span id="modalEmailDocTipo" class="text-[11px] font-semibold text-gray-600 bg-white border border-gray-200 px-2.5 py-0.5 rounded-full"></span>
                    </div>
                </div>
                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <p id="modalEmailDocProyecto" class="text-gray-500 truncate max-w-xs"></p>
                    <span id="modalFileStatusBadge" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1"></span>
                </div>
            </div>

            @if(!$configCorreo || empty($configCorreo->password))
                <div class="p-4 bg-amber-50 border border-amber-300 rounded-2xl mb-4 text-xs text-amber-900 flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <strong class="font-bold">Aviso:</strong> Aún no has configurado tu cuenta de Gmail. Debes ingresar tus credenciales antes de poder despachar correos.
                        <button type="button" onclick="closeEnviarCorreoModal(); openConfigGmailModal();" class="text-[#8B1D2D] font-bold underline ml-1 cursor-pointer">
                            Configurar Gmail ahora
                        </button>
                    </div>
                </div>
            @endif

            <form id="enviarCorreoForm" method="POST" action="" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <!-- Campo Destinatarios con Tags interactivos (Agregar con Enter) -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="destEmailInput" class="block text-xs font-semibold text-gray-700">
                            Destinatarios (Para) <span class="text-red-500">*</span>
                        </label>
                        <span id="destinatariosCount" class="text-[11px] text-gray-400 font-medium">0 destinatario(s)</span>
                    </div>

                    <!-- Contenedor Interactivo de Chips / Tags -->
                    <div
                        id="destTagsContainer"
                        class="flex flex-wrap items-center gap-1.5 p-2 bg-[#F9FAFB] border border-gray-200 rounded-xl focus-within:bg-white focus-within:border-indigo-600 focus-within:ring-2 focus-within:ring-indigo-600/20 transition-all min-h-[46px] cursor-text"
                    >
                        <!-- Los tags de correo se insertan aquí con JavaScript -->
                        <input
                            type="text"
                            id="destEmailInput"
                            placeholder="Escribe un correo y presiona Enter..."
                            autocomplete="off"
                            class="flex-1 min-w-[210px] border-none bg-transparent p-1 text-xs sm:text-sm text-gray-800 focus:outline-none placeholder:text-gray-400"
                        />
                    </div>

                    <!-- Input oculto para enviar los correos separados por comas -->
                    <input type="hidden" name="destinatarios" id="emailDestinatariosHidden" required />

                    <div class="mt-1 text-[11px]">
                        <span id="destErrorNotice" class="text-red-600 font-semibold hidden">Por favor ingresa un correo válido</span>
                    </div>
                </div>

                <!-- Campo Asunto -->
                <div>
                    <label for="emailAsunto" class="block text-xs font-semibold text-gray-700 mb-1">
                        Asunto del Correo <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="asunto"
                        id="emailAsunto"
                        required
                        class="w-full px-3.5 py-2.5 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600/30 transition-all"
                    />
                </div>

                <!-- Campo Mensaje Extra -->
                <div>
                    <label for="emailMensaje" class="block text-xs font-semibold text-gray-700 mb-1">
                        Mensaje extra / Indicaciones
                    </label>
                    <textarea
                        name="mensaje"
                        id="emailMensaje"
                        rows="3"
                        placeholder="Escribe notas, observaciones o instrucciones para el estudiante o tutor..."
                        class="w-full px-3.5 py-2 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600/30 transition-all"
                    ></textarea>
                </div>

                <!-- Campo Archivos Adjuntos -->
                <div>
                    <label for="emailAdjuntos" class="block text-xs font-semibold text-gray-700 mb-1">
                        Archivos o documentos adjuntos (Opcional)
                    </label>
                    <div class="relative border-2 border-dashed border-gray-200 hover:border-indigo-400 rounded-xl p-3 transition-colors bg-gray-50/50 hover:bg-indigo-50/20 text-center cursor-pointer">
                        <input
                            type="file"
                            name="adjuntos[]"
                            id="emailAdjuntos"
                            multiple
                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        />
                        <div class="flex flex-col items-center pointer-events-none py-0.5">
                            <span class="text-xs font-semibold text-gray-700">📎 Haz clic para adjuntar archivos o documentos</span>
                            <span class="text-[11px] text-gray-400">PDF, Word, Excel, imágenes o ZIP (Máx. 10MB c/u)</span>
                        </div>
                    </div>
                    <div id="selectedFilesList" class="mt-2 space-y-1 text-xs text-gray-600 hidden"></div>
                </div>

                <!-- Pie del modal: Remitente activo y botones -->
                <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="text-[11px] text-gray-400 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full @if($configCorreo && $configCorreo->password) bg-emerald-500 @else bg-amber-500 @endif"></span>
                        <span>Remitente: <strong>{{ $configCorreo ? $configCorreo->remitente_email : 'No configurado' }}</strong></span>
                    </div>

                    <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                        <button
                            type="button"
                            id="cancelEnviarCorreoBtn"
                            class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            id="submitEnviarCorreoBtn"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white rounded-xl text-xs font-semibold transition-all shadow-sm hover:shadow-md cursor-pointer flex items-center gap-1.5"
                            @if(!$configCorreo || empty($configCorreo->password)) disabled title="Configura tu cuenta de Gmail primero" @endif
                        >
                            <svg id="sendIcon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                            <span id="sendBtnText">Enviar Correo</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- MODAL: CONFIGURACIÓN DE GMAIL (CIFRADO AES-256)                   -->
    <!-- ================================================================= -->
    <div
        id="configGmailModal"
        class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 transition-opacity duration-200 hidden"
        role="dialog"
        aria-modal="true"
    >
        <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-gray-100 p-6 sm:p-8">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-[#8B1D2D]/10 text-[#8B1D2D] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                            Configuración Personal de Gmail
                        </h3>
                        <p class="text-xs text-gray-500">
                            Usuario: <strong class="text-gray-700 font-semibold">{{ $currentUser->nombre_completo ?? $currentUser->nombre_usuario }}</strong> · Credenciales privadas de tu cuenta.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    id="closeConfigGmailModalBtn"
                    class="p-2 text-gray-400 hover:text-gray-600 rounded-xl hover:bg-gray-100 transition-colors cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Formulario de Guardado de Credenciales -->
            <form method="POST" action="{{ route('configuracion.correo.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="cfg_remitente_email" class="block text-xs font-semibold text-gray-700 mb-1">
                        Tu correo de Google / Gmail <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="email"
                        name="remitente_email"
                        id="cfg_remitente_email"
                        value="{{ old('remitente_email', $configCorreo->remitente_email ?? '') }}"
                        placeholder="ej. usuario@gmail.com o usuario@ues.edu.sv"
                        required
                        class="w-full px-3.5 py-2.5 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:border-[#8B1D2D] focus:ring-1 focus:ring-[#8B1D2D]/30 transition-all"
                    />
                </div>

                <div>
                    <label for="cfg_remitente_nombre" class="block text-xs font-semibold text-gray-700 mb-1">
                        Nombre que aparecerá como remitente <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="remitente_nombre"
                        id="cfg_remitente_nombre"
                        value="{{ old('remitente_nombre', $configCorreo->remitente_nombre ?? 'SIGPS - Sistema de Proyección Social UES') }}"
                        required
                        class="w-full px-3.5 py-2.5 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:border-[#8B1D2D] focus:ring-1 focus:ring-[#8B1D2D]/30 transition-all"
                    />
                </div>

                <div>
                    <label for="cfg_password" class="block text-xs font-semibold text-gray-700 mb-1">
                        Contraseña de Aplicación de Google (16 caracteres) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            name="password"
                            id="cfg_password"
                            placeholder="{{ $configCorreo && $configCorreo->password ? '•••••••••••••••• (Guardada y encriptada con AES-256)' : 'ej. abcd efgh ijkl mnop' }}"
                            {{ $configCorreo && $configCorreo->password ? '' : 'required' }}
                            class="w-full px-3.5 py-2.5 pr-10 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:border-[#8B1D2D] focus:ring-1 focus:ring-[#8B1D2D]/30 transition-all"
                        />
                        <button
                            type="button"
                            onclick="togglePasswordVisibility('cfg_password', 'cfgEyeIcon')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer"
                        >
                            <svg id="cfgEyeIcon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                    <div class="mt-2 p-3 bg-blue-50 border border-blue-200/80 rounded-xl text-[11px] text-blue-900 leading-relaxed">
                        <strong>¿Cómo obtener tu clave en 3 pasos?</strong><br>
                        1. Abre tu cuenta de Google en <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer" class="font-bold underline text-blue-800 hover:text-blue-950">myaccount.google.com/apppasswords</a>.<br>
                        2. Pon de nombre <em>SIGPS</em> y presiona <strong>Crear</strong>.<br>
                        3. Copia el código de 16 letras generado y pégalo aquí.
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <span class="text-[11px] text-gray-400 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Cifrado militar AES-256-CBC
                    </span>
                    <button
                        type="submit"
                        class="px-5 py-2.5 bg-[#8B1D2D] hover:bg-[#721523] active:bg-[#5E101D] text-white rounded-xl text-xs font-semibold transition-all shadow-sm hover:shadow-md cursor-pointer"
                    >
                        Guardar Configuración
                    </button>
                </div>
            </form>

            <!-- Sección de Prueba de Conexión -->
            @if($configCorreo && $configCorreo->password)
                <div class="mt-6 pt-5 border-t border-gray-100">
                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                        Probar Conexión con Google
                    </h4>
                    <form method="POST" action="{{ route('configuracion.correo.test') }}" class="flex items-center gap-2">
                        @csrf
                        <input
                            type="email"
                            name="email_prueba"
                            value="{{ $currentUser->correo ?? $configCorreo->remitente_email }}"
                            placeholder="correo_donde_recibir_prueba@ues.edu.sv"
                            required
                            class="flex-1 px-3 py-2 bg-[#F9FAFB] border border-gray-200 rounded-xl text-xs text-gray-800 placeholder:text-gray-400 focus:bg-white focus:outline-none focus:border-indigo-600 transition-all"
                        />
                        <button
                            type="submit"
                            class="px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold rounded-xl text-xs border border-indigo-200 transition-colors whitespace-nowrap cursor-pointer flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <span>Probar Envío</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Script de control del Modal y Panel de Acciones -->
    <script>
        const modal = document.getElementById('nuevoCertificadoModal');
        const openBtn = document.getElementById('openModalBtn');
        const closeBtn = document.getElementById('closeModalBtn');
        const cancelBtn = document.getElementById('cancelBtn');

        function openModal() {
            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                setTimeout(() => {
                    const input = document.getElementById('nombre_documento');
                    if (input) input.focus();
                }, 100);
            }
        }

        function closeModal() {
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }

        if (openBtn) openBtn.addEventListener('click', openModal);
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

        // Panel Flotante Desplegable de Acciones
        const actionMenu = document.getElementById('actionDropdownMenu');
        const verLink = document.getElementById('dropdownVerLink');
        const editarLink = document.getElementById('dropdownEditarLink');
        const enviarCorreoBtn = document.getElementById('dropdownEnviarCorreoBtn');
        const borrarBtn = document.getElementById('dropdownBorrarBtn');

        let currentSelectedCert = null;

        document.querySelectorAll('.action-menu-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();

                const rect = btn.getBoundingClientRect();
                currentSelectedCert = {
                    id: btn.getAttribute('data-id'),
                    codigo: btn.getAttribute('data-codigo') || 'DOC-' + btn.getAttribute('data-id'),
                    titulo: btn.getAttribute('data-titulo') || '',
                    tipo: btn.getAttribute('data-tipo-badge') || '',
                    proyecto: btn.getAttribute('data-proyecto') || 'Sin proyecto',
                    hasFile: btn.getAttribute('data-has-file') === '1',
                    fileName: btn.getAttribute('data-file-name') || '',
                    nombre: btn.getAttribute('data-nombre'),
                    showUrl: btn.getAttribute('data-show-url'),
                    editUrl: btn.getAttribute('data-edit-url'),
                    deleteUrl: btn.getAttribute('data-delete-url'),
                    emailUrl: btn.getAttribute('data-email-url')
                };

                verLink.href = currentSelectedCert.showUrl;
                editarLink.href = currentSelectedCert.editUrl;

                // Posicionar panel cerca del botón
                actionMenu.style.top = `${rect.bottom + 6}px`;
                actionMenu.style.left = `${Math.max(12, rect.right - 176)}px`;
                actionMenu.classList.remove('hidden');
            });
        });

        // Ocultar panel al hacer clic afuera o scroll
        window.addEventListener('click', () => {
            if (actionMenu) actionMenu.classList.add('hidden');
        });

        window.addEventListener('scroll', () => {
            if (actionMenu && !actionMenu.classList.contains('hidden')) {
                actionMenu.classList.add('hidden');
            }
        }, true);

        // Modal de Enviar Correo
        const emailModal = document.getElementById('enviarCorreoModal');
        const closeEmailModalBtn = document.getElementById('closeEnviarCorreoModalBtn');
        const cancelEmailBtn = document.getElementById('cancelEnviarCorreoBtn');
        const emailForm = document.getElementById('enviarCorreoForm');
        const emailAsuntoInput = document.getElementById('emailAsunto');
        const emailAdjuntosInput = document.getElementById('emailAdjuntos');
        const selectedFilesList = document.getElementById('selectedFilesList');
        const submitEmailBtn = document.getElementById('submitEnviarCorreoBtn');
        const sendBtnText = document.getElementById('sendBtnText');
        const modalFileStatusBadge = document.getElementById('modalFileStatusBadge');

        // Controles de Tags de Destinatarios (Agregar con Enter)
        const destTagsContainer = document.getElementById('destTagsContainer');
        const destEmailInput = document.getElementById('destEmailInput');
        const emailDestinatariosHidden = document.getElementById('emailDestinatariosHidden');
        const destinatariosCount = document.getElementById('destinatariosCount');
        const destErrorNotice = document.getElementById('destErrorNotice');

        let destinatariosList = [];

        function isValidEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }

        function renderDestinatariosTags() {
            const existingChips = destTagsContainer.querySelectorAll('.dest-chip');
            existingChips.forEach(chip => chip.remove());

            destinatariosList.forEach((email, index) => {
                const chip = document.createElement('span');
                chip.className = 'dest-chip inline-flex items-center gap-1.5 px-2.5 py-1 bg-indigo-50 border border-indigo-200 text-indigo-700 rounded-lg text-xs font-semibold shadow-2xs';
                chip.innerHTML = `
                    <span>${email}</span>
                    <button type="button" class="text-indigo-400 hover:text-indigo-800 hover:bg-indigo-100 rounded p-0.5 transition-colors cursor-pointer">&times;</button>
                `;
                chip.querySelector('button').addEventListener('click', (e) => {
                    e.stopPropagation();
                    destinatariosList.splice(index, 1);
                    renderDestinatariosTags();
                });
                destTagsContainer.insertBefore(chip, destEmailInput);
            });

            emailDestinatariosHidden.value = destinatariosList.join(', ');
            destinatariosCount.textContent = destinatariosList.length + ' destinatario(s)';
        }

        function addDestinatario(rawText) {
            if (!rawText) return;
            const emails = rawText.split(/[\r\n,; ]+/);
            let addedAny = false;
            let hasError = false;

            emails.forEach(item => {
                const email = item.trim().toLowerCase();
                if (!email) return;

                if (isValidEmail(email)) {
                    if (!destinatariosList.includes(email)) {
                        destinatariosList.push(email);
                        addedAny = true;
                    }
                } else {
                    hasError = true;
                }
            });

            if (hasError) {
                destErrorNotice.classList.remove('hidden');
                destTagsContainer.classList.add('border-red-400');
                setTimeout(() => {
                    destErrorNotice.classList.add('hidden');
                    destTagsContainer.classList.remove('border-red-400');
                }, 3500);
            } else {
                destErrorNotice.classList.add('hidden');
            }

            if (addedAny) {
                renderDestinatariosTags();
            }
        }

        if (destEmailInput) {
            destEmailInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ',' || e.key === ';') {
                    e.preventDefault();
                    if (destEmailInput.value.trim()) {
                        addDestinatario(destEmailInput.value);
                        destEmailInput.value = '';
                    }
                } else if (e.key === 'Backspace' && destEmailInput.value === '' && destinatariosList.length > 0) {
                    destinatariosList.pop();
                    renderDestinatariosTags();
                }
            });

            destEmailInput.addEventListener('blur', () => {
                if (destEmailInput.value.trim()) {
                    addDestinatario(destEmailInput.value);
                    destEmailInput.value = '';
                }
            });

            destEmailInput.addEventListener('paste', () => {
                setTimeout(() => {
                    if (destEmailInput.value.trim()) {
                        addDestinatario(destEmailInput.value);
                        destEmailInput.value = '';
                    }
                }, 50);
            });
        }

        function openEnviarCorreoModal() {
            if (!emailModal || !currentSelectedCert) return;

            document.getElementById('modalEmailDocCodigo').textContent = currentSelectedCert.codigo;
            document.getElementById('modalEmailDocTitulo').textContent = currentSelectedCert.titulo;
            document.getElementById('modalEmailDocTipo').textContent = currentSelectedCert.tipo;
            document.getElementById('modalEmailDocProyecto').textContent = 'Proyecto: ' + currentSelectedCert.proyecto;

            // Estado del archivo en el servidor
            if (currentSelectedCert.hasFile) {
                modalFileStatusBadge.className = 'text-[11px] font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1';
                modalFileStatusBadge.innerHTML = '✓ Archivo en servidor: <span class="font-bold max-w-[150px] truncate">' + currentSelectedCert.fileName + '</span>';
            } else {
                modalFileStatusBadge.className = 'text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-300 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1';
                modalFileStatusBadge.innerHTML = '⚠️ Sin archivo previo (Puedes adjuntarlo abajo)';
            }

            emailForm.action = currentSelectedCert.emailUrl;
            emailAsuntoInput.value = 'Entrega de Documento: ' + currentSelectedCert.codigo + ' - ' + currentSelectedCert.titulo + ' (SIGPS - UES)';

            // Resetear adjuntos y destinatarios
            if (emailAdjuntosInput) emailAdjuntosInput.value = '';
            if (selectedFilesList) {
                selectedFilesList.innerHTML = '';
                selectedFilesList.classList.add('hidden');
            }
            destinatariosList = [];
            renderDestinatariosTags();
            if (destEmailInput) destEmailInput.value = '';

            emailModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';

            setTimeout(() => {
                if (destEmailInput) destEmailInput.focus();
            }, 100);
        }

        function closeEnviarCorreoModal() {
            if (emailModal) {
                emailModal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }

        if (enviarCorreoBtn) {
            enviarCorreoBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (actionMenu) actionMenu.classList.add('hidden');
                openEnviarCorreoModal();
            });
        }

        if (closeEmailModalBtn) closeEmailModalBtn.addEventListener('click', closeEnviarCorreoModal);
        if (cancelEmailBtn) cancelEmailBtn.addEventListener('click', closeEnviarCorreoModal);

        if (emailModal) {
            emailModal.addEventListener('click', (e) => {
                if (e.target === emailModal) closeEnviarCorreoModal();
            });
        }

        // Mostrar archivos seleccionados
        if (emailAdjuntosInput && selectedFilesList) {
            emailAdjuntosInput.addEventListener('change', function() {
                selectedFilesList.innerHTML = '';
                if (this.files && this.files.length > 0) {
                    selectedFilesList.classList.remove('hidden');
                    const title = document.createElement('p');
                    title.className = 'font-bold text-gray-700 mb-1';
                    title.textContent = 'Archivos adicionales seleccionados (' + this.files.length + '):';
                    selectedFilesList.appendChild(title);

                    for (let i = 0; i < this.files.length; i++) {
                        const file = this.files[i];
                        const item = document.createElement('div');
                        item.className = 'flex items-center gap-1.5 text-gray-600 bg-gray-50 border border-gray-200 px-2.5 py-1 rounded-lg';
                        item.innerHTML = '<span>📎</span> <span class="font-medium truncate flex-1">' + file.name + '</span> <span class="text-[10px] text-gray-400">(' + (file.size / 1024).toFixed(1) + ' KB)</span>';
                        selectedFilesList.appendChild(item);
                    }
                } else {
                    selectedFilesList.classList.add('hidden');
                }
            });
        }

        // Validación y animación de envío en el botón
        if (emailForm && submitEmailBtn) {
            emailForm.addEventListener('submit', function(e) {
                // Si el usuario dejó un correo escrito en el input sin presionar Enter, agregarlo automáticamente
                if (destEmailInput && destEmailInput.value.trim()) {
                    addDestinatario(destEmailInput.value);
                    destEmailInput.value = '';
                }

                if (destinatariosList.length === 0) {
                    e.preventDefault();
                    destErrorNotice.textContent = 'Debes agregar al menos un correo destinatario (presiona Enter tras escribirlo)';
                    destErrorNotice.classList.remove('hidden');
                    destTagsContainer.classList.add('border-red-400');
                    if (destEmailInput) destEmailInput.focus();
                    return false;
                }

                submitEmailBtn.disabled = true;
                submitEmailBtn.classList.add('opacity-75', 'cursor-not-allowed');
                sendBtnText.textContent = 'Enviando con Gmail...';
            });
        }

        // Modal de Configuración de Gmail
        const configGmailModal = document.getElementById('configGmailModal');
        const openConfigGmailBtn = document.getElementById('openConfigGmailBtn');
        const closeConfigGmailModalBtn = document.getElementById('closeConfigGmailModalBtn');

        function openConfigGmailModal() {
            if (configGmailModal) {
                configGmailModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeConfigGmailModal() {
            if (configGmailModal) {
                configGmailModal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }

        if (openConfigGmailBtn) openConfigGmailBtn.addEventListener('click', openConfigGmailModal);
        if (closeConfigGmailModalBtn) closeConfigGmailModalBtn.addEventListener('click', closeConfigGmailModal);

        if (configGmailModal) {
            configGmailModal.addEventListener('click', (e) => {
                if (e.target === configGmailModal) closeConfigGmailModal();
            });
        }

        function togglePasswordVisibility(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input) {
                const isPass = input.type === 'password';
                input.type = isPass ? 'text' : 'password';
                if (icon) icon.setAttribute('opacity', isPass ? '0.5' : '1');
            }
        }

        // Modal de Confirmación de Borrado
        const deleteModal = document.getElementById('confirmDeleteModal');
        const deleteForm = document.getElementById('deleteCertForm');
        const deleteModalCertName = document.getElementById('deleteModalCertName');
        const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');

        if (borrarBtn) {
            borrarBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (!currentSelectedCert) return;

                if (actionMenu) actionMenu.classList.add('hidden');

                deleteModalCertName.textContent = currentSelectedCert.nombre;
                deleteForm.action = currentSelectedCert.deleteUrl;

                deleteModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            });
        }

        function closeDeleteModal() {
            if (deleteModal) {
                deleteModal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }

        if (cancelDeleteBtn) cancelDeleteBtn.addEventListener('click', closeDeleteModal);

        if (deleteModal) {
            deleteModal.addEventListener('click', (e) => {
                if (e.target === deleteModal) closeDeleteModal();
            });
        }

        // Cerrar con Escape
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (actionMenu) actionMenu.classList.add('hidden');
                closeModal();
                closeDeleteModal();
                closeEnviarCorreoModal();
                closeConfigGmailModal();
            }
        });

        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
        }

        @if ($errors->has('config_correo'))
            openConfigGmailModal();
        @elseif ($errors->has('destinatarios') || $errors->has('asunto') || $errors->has('correo_error'))
            // Mantiene modal abierto si hubo error de envío
        @elseif ($errors->any())
            openModal();
        @endif
    </script>

</body>
</html>
