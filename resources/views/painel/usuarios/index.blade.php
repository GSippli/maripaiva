<x-layouts.painel titulo="Usuários">
    <x-painel.cabecalho titulo="Usuários do painel">
        <x-painel.link-botao :href="route('painel.usuarios.create')">+ Novo usuário</x-painel.link-botao>
    </x-painel.cabecalho>

    @if ($s = session('senha_provisoria'))
        <div class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-950" role="status">
            <p class="font-semibold">Senha provisória de {{ $s['email'] }}:</p>
            <p class="my-2 select-all font-mono text-xl">{{ $s['senha'] }}</p>
            <p class="text-sm">Ela aparece só agora. Entregue pessoalmente e peça para trocar em “Esqueci minha senha”.</p>
        </div>
    @endif

    <p class="mb-4 text-texto/80"><strong>Médico(a)</strong>: acesso total. <strong>Secretária</strong>: apenas a agenda.</p>

    <div class="overflow-hidden rounded-2xl border border-destaque/60 bg-white">
        @foreach ($usuarios as $u)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-destaque/40 px-4 py-3 last:border-0">
                <div>
                    <p class="font-semibold">{{ $u->name }} @unless ($u->ativo)<span class="ml-1 rounded-full bg-gray-200 px-2 text-sm font-medium">inativo</span>@endunless</p>
                    <p class="text-sm text-texto/80">{{ $u->email }} · {{ $u->perfil->rotulo() }}
                        · último acesso: {{ $u->ultimo_acesso_em ? \App\Support\DataLocal::local($u->ultimo_acesso_em)->format('d/m/Y H:i') : 'nunca' }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-painel.link-botao variante="secundario" :href="route('painel.usuarios.edit', $u)">Editar</x-painel.link-botao>
                    @unless ($u->is(auth()->user()))
                        <form method="POST" action="{{ route('painel.usuarios.nova-senha', $u) }}" onsubmit="return confirm('Gerar uma nova senha provisória? A senha atual deixa de funcionar.')">
                            @csrf
                            <button class="min-h-11 rounded-xl border border-gray-300 bg-white px-4 font-semibold hover:bg-gray-50">Nova senha</button>
                        </form>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.painel>
