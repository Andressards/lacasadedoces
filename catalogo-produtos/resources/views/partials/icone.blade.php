{{-- Ícones de traço (decorativos). Uso: @include('partials.icone', ['nome' => 'sacola']) --}}
@php $tamanho = $tamanho ?? 20; @endphp
<svg aria-hidden="true" width="{{ $tamanho }}" height="{{ $tamanho }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
@switch($nome)
    @case('sacola')<path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/>@break
    @case('whatsapp')<path d="M4 20l1.3-3.9A8 8 0 1 1 8 19.1L4 20z"/>@break
    @case('relogio')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
    @case('caminhao')<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.5"/><circle cx="17" cy="18" r="1.5"/>@break
    @case('calendario')<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>@break
    @case('busca')<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>@break
    @case('foto')<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="M21 16l-5-5-8 8"/>@break
    @case('pedidos')<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/>@break
    @case('produtos')<path d="M4 11h16v9H4zM6 11V8a6 6 0 0 1 12 0v3"/>@break
    @case('categorias')<path d="M4 6h7v5H4zM13 6h7v5h-7zM4 13h7v5H4zM13 13h7v5h-7z"/>@break
    @case('opcoes')<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>@break
    @case('historico')<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>@break
    @case('usuarios')<circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/>@break
    @case('mais')<path d="M12 5v14M5 12h14"/>@break
    @case('imprimir')<path d="M7 9V4h10v5M7 17H5v-6h14v6h-2M7 14h10v6H7z"/>@break
    @case('editar')<path d="M4 20h4L19 9l-4-4L4 16v4z"/>@break
    @case('instagram')<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.5"/><path d="M17 7h.01"/>@break
    @case('local')<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>@break
    @case('email')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>@break
@endswitch
</svg>
