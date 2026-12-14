<x-layouts.acesso titulo="Criar nova senha">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.campo nome="email" rotulo="E-mail" tipo="email" :valor="$email" autocomplete="username" required />
        <x-form.campo nome="password" rotulo="Nova senha" tipo="password" autocomplete="new-password"
                      ajuda="Mínimo de 10 caracteres, com letras e números." required />
        <x-form.campo nome="password_confirmation" rotulo="Repita a nova senha" tipo="password" autocomplete="new-password" required />
        <x-form.botao class="w-full">Salvar nova senha</x-form.botao>
    </form>
</x-layouts.acesso>
