{{-- Mensagens de retorno e erros de validação usadas em todas as telas do painel --}}
@foreach (['success' => 'success', 'msg' => 'success', 'error' => 'danger'] as $chave => $tipo)
    @if (session($chave))
        <div class="alert alert-{{ $tipo }} mt-3">{{ session($chave) }}</div>
    @endif
@endforeach

@if ($errors->any())
    <div class="alert alert-danger mt-3">
        <ul class="mb-0">
            @foreach ($errors->all() as $erro)
                <li>{{ $erro }}</li>
            @endforeach
        </ul>
    </div>
@endif
