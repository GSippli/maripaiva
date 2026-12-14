{{-- Faixa exibida só na versão de demonstração (APP_ENV=demo). --}}
@if (app()->environment('demo'))
    <div role="note" class="bg-texto px-4 py-2 text-center text-base text-white">
        Versão de demonstração: dados fictícios, apagados periodicamente. Nenhuma mensagem é enviada de verdade.
    </div>
@endif
