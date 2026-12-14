@props(['nome', 'rotulo', 'marcado' => false, 'ajuda' => null, 'valor' => '1'])
{{-- Caixa de seleção (checkbox) com rótulo grande e clicável. --}}
@php($id = 'campo-'.str_replace(['[', ']', '.'], '-', $nome).'-'.$valor)
<label for="{{ $id }}" class="flex cursor-pointer items-start gap-3 rounded-lg py-1">
    <input id="{{ $id }}" type="checkbox" name="{{ $nome }}" value="{{ $valor }}" @checked($marcado)
           {{ $attributes->class('mt-1 h-5 w-5 shrink-0 rounded border-gray-400 accent-[var(--marca-primaria)]') }}>
    <span>
        <span class="font-medium">{{ $rotulo }}</span>
        @if ($ajuda)<span class="block text-sm text-texto/75">{{ $ajuda }}</span>@endif
    </span>
</label>
