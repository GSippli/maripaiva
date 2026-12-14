<x-layouts.acesso titulo="Esqueci minha senha">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" novalidate>
        @csrf
        <p class="text-texto/85">Informe seu e-mail. Se ele estiver cadastrado, você receberá um link para criar uma nova senha.</p>
        <x-form.campo nome="email" rotulo="E-mail" tipo="email" autocomplete="username" required autofocus />
        <x-form.botao class="w-full">Enviar link</x-form.botao>
        <p class="text-center"><a href="{{ route('login') }}" class="text-primaria-escura underline">Voltar para entrar</a></p>
    </form>
</x-layouts.acesso>
