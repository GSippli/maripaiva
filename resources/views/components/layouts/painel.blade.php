@props(['titulo'])
{{-- Layout do painel (médico e secretária). --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <x-layouts.cabeca :titulo="$titulo" />
</head>
<body class="min-h-screen bg-fundo font-sans text-texto antialiased">
    <x-aviso-demonstracao />
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:p-3">
        Ir para o conteúdo
    </a>
    <header class="border-b border-destaque/60 bg-white" x-data="{ aberto: false }">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('painel.inicio') }}" class="font-titulo text-lg font-semibold text-primaria-escura">
                {{ $tenant->nome }}
            </a>

            <button type="button" class="rounded-lg p-2 md:hidden" @click="aberto = !aberto" :aria-expanded="aberto" aria-controls="menu-painel">
                <span class="sr-only">Abrir menu</span>
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <nav id="menu-painel" class="absolute inset-x-0 top-14 z-20 border-b border-destaque/60 bg-white p-4 md:static md:flex md:border-0 md:p-0"
                 :class="aberto ? 'block' : 'hidden md:flex'" x-cloak>
                <ul class="flex flex-col gap-1 md:flex-row md:items-center md:gap-2">
                    @php
                        $itens = [
                            ['rota' => 'painel.inicio', 'ativo' => ['painel.inicio', 'painel.agendamentos.*'], 'rotulo' => 'Agenda', 'pode' => 'usar-agenda'],
                            ['rota' => 'painel.agenda-pessoal.index', 'ativo' => 'painel.agenda-pessoal.*', 'rotulo' => 'Plantões', 'pode' => 'agenda-pessoal'],
                            ['rota' => 'painel.pacientes.index', 'ativo' => 'painel.pacientes.*', 'rotulo' => 'Pacientes', 'pode' => 'gerenciar-pacientes'],
                            ['rota' => 'painel.configuracoes.index', 'ativo' => 'painel.configuracoes.*', 'rotulo' => 'Configurações', 'pode' => 'configurar'],
                            ['rota' => 'painel.usuarios.index', 'ativo' => 'painel.usuarios.*', 'rotulo' => 'Usuários', 'pode' => 'gerenciar-usuarios'],
                            ['rota' => 'painel.auditoria.index', 'ativo' => 'painel.auditoria.*', 'rotulo' => 'Auditoria', 'pode' => 'ver-auditoria'],
                        ];
                    @endphp
                    @foreach ($itens as $item)
                        @can($item['pode'])
                            <li>
                                <a href="{{ route($item['rota']) }}"
                                   @class(['block rounded-lg px-3 py-2 font-medium hover:bg-destaque/30',
                                           'bg-destaque/40 text-primaria-escura' => request()->routeIs(...(array) $item['ativo'])])>
                                    {{ $item['rotulo'] }}
                                </a>
                            </li>
                        @endcan
                    @endforeach
                    <li class="mt-2 border-t border-destaque/60 pt-2 md:ml-2 md:mt-0 md:border-0 md:pt-0">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left hover:bg-destaque/30">
                                Sair <span class="text-sm text-texto/70">({{ auth()->user()->name }})</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="conteudo" class="mx-auto max-w-6xl px-4 py-6">
        @if (session('status'))
            <div class="mb-5 rounded-lg bg-green-50 p-3 text-green-900" role="status">{{ session('status') }}</div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
