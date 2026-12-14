<x-layouts.publico titulo="Termo de privacidade">
    <x-publico.passo titulo="Termo de privacidade" :voltar="route('inicio')" />
    <div class="prose-termo space-y-3 rounded-2xl bg-white p-5">{!! $termo->html() !!}</div>
    <p class="mt-4 text-base text-texto/75">Versão {{ $termo->versao }}, vigente desde {{ \App\Support\DataLocal::local($termo->vigente_desde)->format('d/m/Y') }}.</p>
</x-layouts.publico>
