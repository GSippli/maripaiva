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
</x-layouts.acesso>
