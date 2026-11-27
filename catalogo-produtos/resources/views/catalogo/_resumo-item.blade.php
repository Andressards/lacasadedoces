{{-- Texto curto com as escolhas de um item do carrinho: "Massa: Chocolate · Doces: Brigadeiro, Beijinho" --}}
@if(!empty($item['resumo']))
    {{ collect($item['resumo'])->map(fn ($r) => $r['opcao'].': '.$r['valores'])->implode(' · ') }}
@endif
