<?php

/*
| Agenda pessoal da médica (plantões e compromissos).
*/
return [
    // Até quantos meses à frente as repetições aparecem na agenda (a tarefa diária completa o resto).
    'meses_gerados' => (int) env('AGENDA_PESSOAL_MESES', 6),
];
