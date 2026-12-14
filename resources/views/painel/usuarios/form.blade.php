<x-layouts.painel :titulo="$usuario ? 'Editar usuário' : 'Novo usuário'">
    <x-painel.cabecalho :titulo="$usuario ? 'Editar usuário' : 'Novo usuário'" :voltar="route('painel.usuarios.index')" />

    <form method="POST" action="{{ $usuario ? route('painel.usuarios.update', $usuario) : route('painel.usuarios.store') }}"
          class="max-w-xl space-y-4 rounded-2xl border border-destaque/60 bg-white p-5">
        @csrf
        @if ($usuario) @method('PUT') @endif

        <x-form.campo nome="name" rotulo="Nome" :valor="$usuario?->name" required />
        @if ($usuario)
            <p><span class="font-medium">E-mail:</span> {{ $usuario->email }}</p>
        @else
            <x-form.campo nome="email" rotulo="E-mail (login)" tipo="email" required />
        @endif

        <fieldset class="space-y-2">
            <legend class="font-medium">Perfil</legend>
            @foreach (\App\Enums\Perfil::cases() as $p)
                <label class="flex min-h-12 items-center gap-3 rounded-lg border border-gray-300 px-3">
                    <input type="radio" name="perfil" value="{{ $p->value }}" class="h-5 w-5"
                           @checked(old('perfil', $usuario?->perfil->value ?? 'secretaria') === $p->value)>
                    <span>{{ $p->rotulo() }} <span class="text-sm text-texto/75">— {{ $p === \App\Enums\Perfil::Medico ? 'acesso total' : 'apenas a agenda' }}</span></span>
                </label>
            @endforeach
            @error('perfil')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
        </fieldset>

        @if ($usuario)
            <input type="hidden" name="ativo" value="0">
            <label class="flex items-center gap-3">
                <input type="checkbox" name="ativo" value="1" class="h-5 w-5" @checked(old('ativo', $usuario->ativo))>
                <span>Acesso ativo</span>
            </label>
        @else
            <p class="text-sm text-texto/80">Uma senha provisória será gerada e mostrada uma única vez.</p>
        @endif

        <x-form.botao>{{ $usuario ? 'Salvar' : 'Criar usuário' }}</x-form.botao>
    </form>
</x-layouts.painel>
