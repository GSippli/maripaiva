<x-layouts.acesso titulo="Entrar">
    <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
        @csrf
        <x-form.campo nome="email" rotulo="E-mail" tipo="email" autocomplete="username" required autofocus />
        <x-form.campo nome="password" rotulo="Senha" tipo="password" autocomplete="current-password" required />
        <x-form.botao class="w-full">Entrar</x-form.botao>
        <p class="text-center">
            <a href="{{ route('password.request') }}" class="text-primaria-escura underline">Esqueci minha senha</a>
        </p>
    </form>

    @if (app()->environment('demo'))
        <div class="mt-8 rounded-lg border border-destaque bg-white p-4 text-base">
            <p class="font-semibold">Usuários de teste</p>
            <p class="mt-1">Médica (acesso total): <strong>medico@exemplo.test</strong></p>
            <p>Secretária (apenas agenda): <strong>secretaria@exemplo.test</strong></p>
            @if (config('tenancy.demo.mostrar_senha') && config('tenancy.demo.senha'))
                <p class="mt-1">Senha: <strong>{{ config('tenancy.demo.senha') }}</strong></p>
            @else
                <p class="mt-1 text-texto/80">A senha foi definida ao publicar a demonstração.</p>
            @endif
        </div>
    @endif
</x-layouts.acesso>
