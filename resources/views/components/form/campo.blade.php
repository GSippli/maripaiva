@props(['nome', 'rotulo', 'tipo' => 'text', 'valor' => null, 'ajuda' => null])
{{-- Campo de formulário acessível: rótulo, ajuda e erro ligados ao input. --}}
@php($id = 'campo-'.str_replace(['[', ']', '.'], '-', $nome))
<div class="space-y-1">
    <label for="{{ $id }}" class="block font-medium">{{ $rotulo }}</label>
    <input id="{{ $id }}" name="{{ $nome }}" type="{{ $tipo }}"
           value="{{ $tipo === 'password' ? '' : old($nome, $valor) }}"
           @if ($ajuda) aria-describedby="{{ $id }}-ajuda" @endif
           @error($nome) aria-invalid="true" aria-errormessage="{{ $id }}-erro" @enderror
           {{ $attributes->class([
               'block w-full rounded-lg border bg-white px-3 py-3 text-base focus:outline-none focus:ring-4 focus:ring-primaria/30',
               'border-red-600' => $errors->has($nome),
               'border-gray-300' => ! $errors->has($nome),
           ]) }}>
    @if ($ajuda)
        <p id="{{ $id }}-ajuda" class="text-sm text-texto/75">{{ $ajuda }}</p>
    @endif
    @error($nome)
        <p id="{{ $id }}-erro" class="text-sm font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
